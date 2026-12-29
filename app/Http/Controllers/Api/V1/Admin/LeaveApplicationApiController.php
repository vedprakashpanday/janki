<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeaveApplication;
use App\Models\Employee;
use App\Models\Member;
use App\Models\AttendanceTimeWindow; // NAYA NAYA
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Notifications\SystemAlertNotification;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\Notification;

class LeaveApplicationApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = LeaveApplication::with(['company', 'branch', 'department', 'designation', 'employee', 'member', 'approver', 'rejecter']);

        if ($context && ($context->is_god || $context->is_director)) {
            $query->withTrashed();
        }

        if ($request->has('req_user_type') && in_array($request->req_user_type, ['employee', 'member'])) {
            $query->where('user_type', $request->req_user_type);
        }

        // ==========================================
        // 🔥 ADVANCED FILTERS LOGIC 🔥
        // ==========================================
        if ($request->filled('filter_company')) {
            $query->where('company_id', $request->filter_company);
        }
        if ($request->filled('filter_branch')) {
            if ($request->filter_branch === 'HO') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->filter_branch);
            }
        }
        if ($request->filled('filter_department')) {
            $query->where('department_id', $request->filter_department);
        }
        if ($request->filled('filter_designation')) {
            $query->where('designation_id', $request->filter_designation);
        }
        if ($request->filled('filter_employee')) {
            $query->where('user_id', $request->filter_employee);
        }

        // Date Filters
        // 🔥 NAYA FIX: Agar filter_month aur start_date kuch nahi aaya hai (By default)
        if (!$request->filled('filter_month') && !$request->filled('filter_start_date') && !$request->filled('filter_end_date')) {
            // Default Current Month filter for EVERYONE
            $now = Carbon::now();
            $query->whereMonth('created_at', $now->month)->whereYear('created_at', $now->year);
        } elseif ($request->filled('filter_start_date') && $request->filled('filter_end_date')) {
            $start = Carbon::parse($request->filter_start_date)->startOfDay();
            $end = Carbon::parse($request->filter_end_date)->endOfDay();
            $query->whereBetween('created_at', [$start, $end]);
        } elseif ($request->filled('filter_month')) {
            $month = Carbon::parse($request->filter_month . '-01');
            $query->whereMonth('created_at', $month->month)
                ->whereYear('created_at', $month->year);
        }
        // ==========================================

        if ($request->attributes->get('is_secondary_device') === true) {
            $query->where('user_id', auth()->id())
                ->where('user_type', $context->is_member ? 'member' : 'employee');
        } else


        if (!$context->is_god && $context->role_level !== 'ceo') {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } else {
                $userPerms = method_exists(auth()->user(), 'getAllPermissions') ? auth()->user()->getAllPermissions()->pluck('name')->toArray() : [];

                if (in_array('leave_appr', $userPerms) || in_array('leave_rej', $userPerms) || in_array('mem_app_appr', $userPerms) || in_array('mem_app_rej', $userPerms)) {
                    $query->where('company_id', $context->company_id);
                    if (!empty($context->branch_id)) {
                        $query->where('branch_id', $context->branch_id);
                    } else {
                        $query->whereNull('branch_id');
                    }
                } else {
                    $query->where('user_id', auth()->id())
                        ->where('user_type', $context->is_member ? 'member' : 'employee');
                }
            }
        }

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($subQ) use ($search) {
                        $subQ->where('full_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('member', function ($subQ) use ($search) {
                        $subQ->where('member_name', 'like', "%{$search}%");
                    });
            });
        }

        $applications = $query->latest()->paginate(10);
        return response()->json(['success' => true, 'data' => $applications]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'application_type' => 'required|in:Leave,Short Leave,Other',
            'reason' => 'required|string|min:300',
            'is_custom_date' => 'nullable',
            'custom_dates' => 'required_if:is_custom_date,1|array',
            'start_datetime' => 'exclude_if:is_custom_date,1|exclude_if:application_type,Other|required|date',
            'end_datetime' => 'exclude_if:is_custom_date,1|exclude_if:application_type,Other|required|date|after_or_equal:start_datetime',
            'user_type' => 'required|in:employee,member',
            'resume_datetime' => 'exclude_if:application_type,Other|required|date',
            'emergency_contact' => 'required|string|max:50',
            'applied_to' => 'required|string',
            'proof_attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $context = $this->getGlobalContext();
        $data = $request->all();
        $data['status'] = 'pending';
        $data['is_paid_leave'] = $request->has('is_paid_leave') ? 1 : 0;

        if (!$context->is_god && $context->role_level !== 'ceo' && !$context->is_director) {
            $data['company_id'] = $context->company_id;
            $data['branch_id'] = $context->branch_id ?? null;
            $data['department_id'] = $context->department_id;
            $data['designation_id'] = auth()->user()->designation_id ?? null;
            $data['user_type'] = isset($context->is_member) && $context->is_member ? 'member' : 'employee';
            $data['user_id'] = auth()->id();
        }

        $data['is_custom_date'] = $request->has('is_custom_date') && $request->is_custom_date ? 1 : 0;

        if ($data['application_type'] === 'Short Leave') {
            $compId = $data['company_id'] ?? ($context->company_id ?? 1);
            $isShortLeaveDisabled = \Illuminate\Support\Facades\Cache::get('company_short_leave_off_' . $compId, false);
            if ($isShortLeaveDisabled) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin has temporarily disabled short leave applications for a few days. Please apply for a full-day leave instead.'
                ], 422);
            }
        }

        // 🔥 NAYA FIX: 60% Work / 40% Short Leave validation rule
        if ($data['application_type'] === 'Short Leave' && $data['user_type'] === 'employee') {
            $start = Carbon::parse($data['start_datetime']);
            $end = Carbon::parse($data['end_datetime']);
            $askedHours = $start->diffInMinutes($end) / 60; // Kitne ghante ki chhutti maangi hai

            // Fetch Time Window setting based on employee's company and branch
            $timeWindow = AttendanceTimeWindow::where('company_id', $data['company_id'])
                ->where(function ($q) use ($data) {
                    if ($data['branch_id']) $q->where('branch_id', $data['branch_id'])->orWhereNull('branch_id');
                    else $q->whereNull('branch_id');
                })
                ->where('status', 'active')
                ->whereNull('end_date') // Current active window
                ->orderBy('branch_id', 'desc')
                ->first();

            if ($timeWindow) {
                // Time format (jaise 8:30) ko float me convert karo
                $minHoursRaw = $timeWindow->min_working_hours;
                $minHours = (strpos((string)$minHoursRaw, ':') !== false) ? (int)explode(':', $minHoursRaw)[0] + ((int)explode(':', $minHoursRaw)[1] / 60) : (float)$minHoursRaw;

                // Maximum leave allowed is 40% of total shift (taaki minimum 60% duty poori ho sake)
                $maxAllowedLeave = $minHours * 0.40;

                // Agar apply kiye gaye ghante 40% se zyada hain
                if ($askedHours > $maxAllowedLeave) {
                    return response()->json(['success' => false, 'message' => 'Short leave not applicable! You must work at least 60% of your shift. Please apply for a Full Leave instead.'], 422);
                }
            }
        }

        if ($data['application_type'] !== 'Other') {
            if ($data['is_custom_date']) {
                $data['custom_dates'] = $request->custom_dates;
                $data['start_datetime'] = null;
                $data['end_datetime'] = null;
                $data['duration'] = count($request->custom_dates);
            } else {
                $data['custom_dates'] = null;
                $start = Carbon::parse($data['start_datetime']);
                $end = Carbon::parse($data['end_datetime']);
                if ($data['application_type'] === 'Leave') {
                    $data['duration'] = $start->diffInDays($end) + 1;
                } else {
                    $data['duration'] = $start->diffInHours($end);
                }
            }
        } else {
            $data['duration'] = null;
            $data['is_custom_date'] = 0;
            $data['custom_dates'] = null;
        }

        if ($request->hasFile('proof_attachments')) {
            $attachments = [];
            foreach ($request->file('proof_attachments') as $file) {
                $filename = time() . '_' . rand(1000, 9999) . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/leave_proofs'), $filename);
                $attachments[] = 'uploads/leave_proofs/' . $filename;
            }
            $data['proof_attachments'] = $attachments;
        }

        $leave = LeaveApplication::create($data);

        $applicantName = auth()->user()->member_name ?? auth()->user()->full_name ?? auth()->user()->name ?? 'An Applicant';
        $targets = NotificationHelper::getTargets($leave->company_id, $leave->branch_id, 'leave_appr');
        $targets = $targets->reject(function ($target) {
            return $target->id === auth()->id();
        });

        if ($targets->count() > 0) {
            $redirectUrl = $leave->user_type === 'member' ? '/admin/member-leave-applications' : '/admin/leave-applications';

            // 🔥 NAYA FIX: 'Other' ke liye normal message
            $msgTitle = $leave->application_type === 'Other' ? 'New Application Received' : 'New Leave Request';
            $msgBody = $leave->application_type === 'Other' ? "{$applicantName} has submitted an application for review." : "{$applicantName} has applied for a {$leave->application_type}.";

            Notification::send($targets, new SystemAlertNotification(
                $msgTitle,
                $msgBody,
                $redirectUrl,
                'fa-calendar-plus',
                'text-warning'
            ));
        }

        return response()->json(['success' => true, 'message' => 'Application submitted successfully']);
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();
        $query = LeaveApplication::with(['company', 'branch', 'department', 'designation', 'employee', 'member', 'approver', 'rejecter']);

        if ($context->is_god || $context->is_director) {
            $query->withTrashed();
        }

        $application = $query->findOrFail($id);

        if (!$context->is_god && $context->role_level !== 'ceo') {
            if ($context->is_director) {
                if ($application->company_id != $context->company_id) {
                    return response()->json(['success' => false, 'message' => 'Unauthorized scope.'], 403);
                }
            } else {
                $userPerms = method_exists(auth()->user(), 'getAllPermissions') ? auth()->user()->getAllPermissions()->pluck('name')->toArray() : [];

                if (in_array('leave_appr', $userPerms) || in_array('leave_rej', $userPerms) || in_array('leave_edit', $userPerms)) {
                    if ($application->company_id != $context->company_id) {
                        return response()->json(['success' => false, 'message' => 'Unauthorized scope.'], 403);
                    }
                    if (!empty($context->branch_id) && $application->branch_id != $context->branch_id) {
                        return response()->json(['success' => false, 'message' => 'Unauthorized scope.'], 403);
                    }
                } else {
                    if ($application->user_id != auth()->id()) {
                        return response()->json(['success' => false, 'message' => 'You can only view your own applications.'], 403);
                    }
                }
            }
        }

        return response()->json(['success' => true, 'data' => $application]);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'application_type' => 'required|in:Leave,Short Leave,Other',
            'reason' => 'required|string|min:300',
            'is_custom_date' => 'nullable',
            'custom_dates' => 'required_if:is_custom_date,1|array',
            'start_datetime' => 'exclude_if:is_custom_date,1|exclude_if:application_type,Other|required|date',
            'end_datetime' => 'exclude_if:is_custom_date,1|exclude_if:application_type,Other|required|date|after_or_equal:start_datetime',
            'user_type' => 'required|in:employee,member',
            'resume_datetime' => 'exclude_if:application_type,Other|required|date',
            'emergency_contact' => 'required|string|max:50',
            'applied_to' => 'required|string',
            'proof_attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $context = $this->getGlobalContext();
        $leave = LeaveApplication::findOrFail($id);

        $userPerms = method_exists(auth()->user(), 'getAllPermissions') ? auth()->user()->getAllPermissions()->pluck('name')->toArray() : [];
        $isOwner = ($leave->user_id == auth()->id());
        $canEdit = $context->is_god || $context->role_level === 'ceo' || in_array('leave_edit', $userPerms) || $isOwner;

        if (!$canEdit) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to edit this application.'], 403);
        }

        if ($leave->status !== 'pending' && !$context->is_god) {
            return response()->json(['success' => false, 'message' => 'Cannot edit an application that has already been processed.'], 400);
        }

        $data = $request->all();
        $data['is_paid_leave'] = $request->has('is_paid_leave') ? 1 : 0;

        if ($request->hasFile('proof_attachments')) {
            $attachments = [];
            foreach ($request->file('proof_attachments') as $file) {
                $filename = time() . '_' . rand(1000, 9999) . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/leave_proofs'), $filename);
                $attachments[] = 'uploads/leave_proofs/' . $filename;
            }
            $data['proof_attachments'] = $attachments;
        }

        if (!$context->is_god && $context->role_level !== 'ceo' && !$context->is_director && !in_array('leave_edit', $userPerms)) {
            $data['company_id'] = $context->company_id;
            $data['branch_id'] = $context->branch_id ?? null;
            $data['department_id'] = $context->department_id;
            $data['designation_id'] = auth()->user()->designation_id ?? null;
            $data['user_type'] = isset($context->is_member) && $context->is_member ? 'member' : 'employee';
            $data['user_id'] = auth()->id();
        }

        $data['is_custom_date'] = $request->has('is_custom_date') && $request->is_custom_date ? 1 : 0;

        if ($data['application_type'] !== 'Other') {
            if ($data['is_custom_date']) {
                $data['custom_dates'] = $request->custom_dates;
                $data['start_datetime'] = null;
                $data['end_datetime'] = null;
                $data['duration'] = count($request->custom_dates);
            } else {
                $data['custom_dates'] = null;
                $start = Carbon::parse($data['start_datetime']);
                $end = Carbon::parse($data['end_datetime']);
                if ($data['application_type'] === 'Leave') {
                    $data['duration'] = $start->diffInDays($end) + 1;
                } else {
                    $data['duration'] = $start->diffInHours($end);
                }
            }
        } else {
            $data['duration'] = null;
            $data['is_custom_date'] = 0;
            $data['custom_dates'] = null;
        }

        $leave->update($data);

        return response()->json(['success' => true, 'message' => 'Application updated successfully', 'data' => $leave]);
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $leave = LeaveApplication::withTrashed()->findOrFail($id);

        $userPerms = method_exists(auth()->user(), 'getAllPermissions') ? auth()->user()->getAllPermissions()->pluck('name')->toArray() : [];
        $hasDeletePerm = in_array('leave_delete', $userPerms) || in_array('mem_app_delete', $userPerms) || $context->is_god;

        $userType = isset($context->is_member) && $context->is_member ? 'member' : 'employee';
        $isExactOwner = ($leave->user_id == auth()->id() && $leave->user_type === $userType);

        if ($isExactOwner && !$hasDeletePerm) {
            if ($leave->status !== 'pending' && !$leave->trashed()) {
                return response()->json(['success' => false, 'message' => 'You cannot delete this application because it has already been processed.'], 403);
            }
        } elseif (!$hasDeletePerm) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to delete!'], 403);
        }

        if ($leave->trashed()) {
            $leave->forceDelete();
            return response()->json(['success' => true, 'message' => 'Application permanently deleted from database.']);
        } else {
            $leave->delete();
            return response()->json(['success' => true, 'message' => 'Application moved to trash (Soft Deleted).']);
        }
    }

    public function approve(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'approved_duration' => 'required|numeric|min:0.5',
            'approved_start_datetime' => 'nullable|date',
            'approved_end_datetime' => 'nullable|date|after_or_equal:approved_start_datetime',
            'approved_resume_datetime' => 'required|date',
            'remarks' => 'nullable|string',
            'approved_custom_dates' => 'nullable|array'
        ]);

        if ($validator->fails()) return response()->json(['success' => false, 'errors' => $validator->errors()], 422);

        $leave = LeaveApplication::findOrFail($id);

        if ($leave->user_id == auth()->id() && $leave->user_type == 'employee') {
            $context = $this->getGlobalContext();
            if (!$context->is_god) {
                return response()->json(['success' => false, 'message' => 'You cannot approve your own application.'], 403);
            }
        }

        $updateData = [
            'status' => 'approved',
            'remarks' => $request->remarks,
            'approved_resume_datetime' => $request->approved_resume_datetime,
            'approved_by' => auth()->id()
        ];

        if ($leave->is_custom_date) {
            $updateData['approved_custom_dates'] = $request->approved_custom_dates ?? [];
            $updateData['approved_duration'] = count($request->approved_custom_dates ?? []);
            $updateData['approved_start_datetime'] = null;
            $updateData['approved_end_datetime'] = null;
        } else {
            $updateData['approved_duration'] = $request->approved_duration;
            $updateData['approved_start_datetime'] = $request->approved_start_datetime;
            $updateData['approved_end_datetime'] = $request->approved_end_datetime;
            $updateData['approved_custom_dates'] = null;
        }

        $leave->update($updateData);

        $modelClass = $leave->user_type === 'member' ? \App\Models\Member::class : \App\Models\Employee::class;
        $applicant = $modelClass::find($leave->user_id);

        if ($applicant) {
            $portalRoute = $leave->user_type === 'member' ? 'customer' : 'employee';

            // 🔥 FIX: "Other" ke liye notification title aur body badalna
            $msgTitle = $leave->application_type === 'Other' ? 'Application Approved! 🎉' : 'Leave Approved! 🎉';
            $msgBody = $leave->application_type === 'Other' ? "Your application has been approved." : "Your {$leave->application_type} application has been approved.";

            $applicant->notify(new SystemAlertNotification(
                $msgTitle,
                $msgBody,
                "/{$portalRoute}/leave-applications",
                'fa-check-circle',
                'text-success'
            ));
        }

        return response()->json(['success' => true, 'message' => 'Application approved successfully']);
    }

    public function reject(Request $request, $id)
    {
        $validator = Validator::make($request->all(), ['remarks' => 'required|string|min:4']);
        if ($validator->fails()) return response()->json(['success' => false, 'errors' => $validator->errors()], 422);

        $leave = LeaveApplication::findOrFail($id);

        if ($leave->user_id == auth()->id() && $leave->user_type == 'employee') {
            $context = $this->getGlobalContext();
            if (!$context->is_god) {
                return response()->json(['success' => false, 'message' => 'You cannot reject your own application.'], 403);
            }
        }

        $leave->update([
            'status' => 'rejected',
            'remarks' => $request->remarks,
            'rejected_by' => auth()->id(),
            'approved_by' => null,
            'approved_duration' => null,
            'approved_start_datetime' => null,
            'approved_end_datetime' => null,
            'approved_resume_datetime' => null
        ]);

        $modelClass = $leave->user_type === 'member' ? \App\Models\Member::class : \App\Models\Employee::class;
        $applicant = $modelClass::find($leave->user_id);

        if ($applicant) {
            $portalRoute = $leave->user_type === 'member' ? 'customer' : 'employee';

            // 🔥 FIX: "Other" ke liye notification title aur body badalna
            $msgTitle = $leave->application_type === 'Other' ? 'Application Approved! 🎉' : 'Leave Approved! 🎉';
            $msgBody = $leave->application_type === 'Other' ? "Your application has been approved." : "Your {$leave->application_type} application has been approved.";

            $applicant->notify(new SystemAlertNotification(
                $msgTitle,
                $msgBody,
                "/{$portalRoute}/leave-applications",
                'fa-check-circle',
                'text-success'
            ));
        }

        return response()->json(['success' => true, 'message' => 'Application approved successfully']);
    }

    public function getUsersByDesignation(Request $request)
    {
        $context = $this->getGlobalContext();
        $type = $request->user_type;
        $designationId = $request->designation_id;
        $companyId = $context->is_god ? $request->company_id : $context->company_id;
        $branchId = $request->branch_id;

        if ($type === 'employee') {
            $users = Employee::where('emp_status', 'active')
                ->when($designationId, function ($q) use ($designationId) {
                    return $q->where('designation_id', $designationId);
                })
                ->when($companyId, function ($q) use ($companyId) {
                    return $q->where('company_id', $companyId);
                })
                ->where(function ($q) use ($branchId) {
                    if (!empty($branchId)) $q->where('branch_id', $branchId);
                    else $q->whereNull('branch_id');
                })
                ->get(['id', 'full_name']);
        } else {
            $users = Member::where('status', 'active')
                ->when($designationId, function ($q) use ($designationId) {
                    return $q->where('designation_id', $designationId);
                })
                ->when($companyId, function ($q) use ($companyId) {
                    return $q->where('company_id', $companyId);
                })
                ->where(function ($q) use ($branchId) {
                    if (!empty($branchId)) $q->where('branch_id', $branchId);
                    else $q->whereNull('branch_id');
                })
                ->select('id', 'member_name as full_name', 'member_id')
                ->get();
        }

        return response()->json(['success' => true, 'data' => $users]);
    }

    public function printPreview($id)
    {
        $context = $this->getGlobalContext();
        $query = LeaveApplication::with(['company', 'branch', 'department', 'designation', 'employee', 'member', 'approver', 'rejecter']);

        if ($context && ($context->is_god || $context->is_director)) {
            $query->withTrashed();
        }

        $application = $query->findOrFail($id);

        if ($context) {
            if (!$context->is_god && isset($context->is_director) && $context->is_director) {
                if ($application->company_id != $context->company_id) {
                    abort(403, 'Unauthorized Access');
                }
            }
        }

        return view('admin.leave_applications.print', compact('application'));
    }

    public function viewHtml($id)
    {
        $context = $this->getGlobalContext();
        $query = LeaveApplication::with(['company', 'branch', 'department', 'designation', 'employee', 'member', 'approver']);

        if ($context && ($context->is_god || $context->is_director)) {
            $query->withTrashed();
        }

        $app = $query->findOrFail($id);

        return view('admin.leave_applications.view_partial', [
            'app' => $app,
            'company' => $app->company,
            'branch' => $app->branch
        ]);
    }

    public function getApplyToOptions(Request $request)
    {
        $companyId = $request->company_id;
        $branchId = $request->branch_id;
        $appType = $request->application_type;

        $options[] = [
            'id' => 'Management (admin@jankivilla.com)',
            'name' => 'Management (admin@jankivilla.com) - Master Admin'
        ];

        if ($appType === 'Other') {
            $ceos = \Illuminate\Support\Facades\DB::table('super_admins')->where('status', 'active')->get();
            foreach ($ceos as $ceo) {
                $options[] = ['id' => $ceo->full_name . ' (' . $ceo->ceo_id . ')', 'name' => $ceo->full_name . ' (' . $ceo->ceo_id . ') - CEO'];
            }

            if ($companyId) {
                $directors = \Illuminate\Support\Facades\DB::table('directors')
                    ->join('company_director', 'directors.id', '=', 'company_director.director_id')
                    ->where('company_director.company_id', $companyId)
                    ->where('directors.status', 'active')
                    ->select('directors.*')
                    ->get();

                foreach ($directors as $dir) {
                    $options[] = [
                        'id' => $dir->full_name . ' (' . $dir->director_id . ')',
                        'name' => $dir->full_name . ' (' . $dir->director_id . ') - Director'
                    ];
                }
            }
        }

        if ($companyId && $branchId) {
            $employees = Employee::permission(['leave_appr', 'leave_rej'])
                ->where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->where('emp_status', 'active')
                ->get();
            foreach ($employees as $emp) {
                $options[] = ['id' => $emp->full_name . ' (' . $emp->member_id . ')', 'name' => $emp->full_name . ' (' . $emp->member_id . ') - Auth Signatory'];
            }
        }

        return response()->json(['success' => true, 'data' => $options]);
    }

    public function addRemark(Request $request, $id)
    {
        $validator = Validator::make($request->all(), ['remarks' => 'required|string']);
        if ($validator->fails()) return response()->json(['success' => false, 'errors' => $validator->errors()], 422);

        $leave = LeaveApplication::findOrFail($id);

        $leave->update([
            'status' => 'approved',
            'remarks' => $request->remarks,
            'approved_by' => auth()->id()
        ]);

        $modelClass = $leave->user_type === 'member' ? \App\Models\Member::class : \App\Models\Employee::class;
        $applicant = $modelClass::find($leave->user_id);

        if ($applicant) {
            $portalRoute = $leave->user_type === 'member' ? 'member' : 'employee';
            $urlPath = $leave->user_type === 'member' ? '/member-leave-applications' : '/leave-applications';
            $applicant->notify(new SystemAlertNotification(
                'Application Reviewed',
                "Management has replied to your {$leave->application_type} application.",
                "/{$portalRoute}{$urlPath}",
                'fa-comment-dots',
                'text-info'
            ));
        }

        return response()->json(['success' => true, 'message' => 'Remark added successfully.']);
    }

    // ==========================================
    // 🔥 CASCADING DROPDOWN FILTER APIs 🔥
    // ==========================================

    public function getFilterCompanies(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = \App\Models\Company::select('id', 'company_name')->where('status', 'active');

        if (!$context || !$context->can_select_all_companies) {
            $query->where('id', $context->company_id ?? auth()->user()->company_id ?? 0);
        }

        $companies = $query->get();
        return response()->json(['success' => true, 'data' => $companies]);
    }


    public function getFilterBranches(Request $request)
    {
        $query = \App\Models\Branch::select('id', 'branch_name')->where('branch_status', 'active');
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        $branches = $query->get();
        return response()->json(['success' => true, 'data' => $branches]);
    }

    public function getFilterDepartments(Request $request)
    {
        $companyId = $request->company_id;
        $branchId = $request->branch_id;

        $query = \App\Models\Department::select('id', 'department_name')->where('status', 'active');

        if ($companyId) {
            $query->where(function ($q) use ($companyId) {
                $q->whereJsonContains('company_ids', "all")
                    ->orWhereJsonContains('company_ids', (string)$companyId);
            });
        }

        if ($branchId && $branchId !== 'HO') {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_ids')
                    ->orWhereJsonContains('branch_ids', "all")
                    ->orWhereJsonContains('branch_ids', (string)$branchId);
            });
        } else {
            $query->where(function ($q) {
                $q->whereNull('branch_ids')
                    ->orWhereJsonContains('branch_ids', "all");
            });
        }

        $departments = $query->get();
        return response()->json(['success' => true, 'data' => $departments]);
    }

    public function getFilterDesignations(Request $request)
    {
        $query = \App\Models\Designation::select('id', 'designation_name')->where('status', 'active');
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        $designations = $query->get();
        return response()->json(['success' => true, 'data' => $designations]);
    }

    public function getFilterEmployees(Request $request)
    {
        $query = Employee::select('id', 'full_name', 'member_id')->where('emp_status', 'active');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('designation_id')) {
            $query->where('designation_id', $request->designation_id);
        }

        $employees = $query->get();
        return response()->json(['success' => true, 'data' => $employees]);
    }


    // ==========================================
    // 🔥 VIEW REPORT API (Admin & Approvers Only) 🔥
    // ==========================================
    public function generateReport(Request $request)
    {
        $context = $this->getGlobalContext();

        $query = LeaveApplication::with(['company', 'branch', 'employee', 'member'])
            ->whereIn('status', ['approved', 'active']);

        if (!$context->is_god && $context->role_level !== 'ceo') {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } else {
                $userPerms = method_exists(auth()->user(), 'getAllPermissions') ? auth()->user()->getAllPermissions()->pluck('name')->toArray() : [];
                if (in_array('leave_appr', $userPerms) || in_array('leave_rej', $userPerms) || in_array('mem_app_appr', $userPerms) || in_array('mem_app_rej', $userPerms)) {
                    $query->where('company_id', $context->company_id);
                    if (!empty($context->branch_id)) $query->where('branch_id', $context->branch_id);
                    else $query->whereNull('branch_id');
                } else {
                    return response()->json(['success' => false, 'message' => 'Unauthorized!'], 403);
                }
            }
        }

        // 🔥 FIX: Saare Filters Apply Kar Diye Hain
        if ($request->filled('filter_company')) {
            $query->where('company_id', $request->filter_company);
        }
        if ($request->filled('filter_branch')) {
            if ($request->filter_branch === 'HO') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->filter_branch);
            }
        }
        if ($request->filled('filter_department')) {
            $query->where('department_id', $request->filter_department);
        }
        if ($request->filled('filter_designation')) {
            $query->where('designation_id', $request->filter_designation);
        }
        if ($request->filled('filter_employee')) {
            $query->where('user_id', $request->filter_employee);
        }

        $month = $request->filled('filter_month') ? Carbon::parse($request->filter_month . '-01') : Carbon::now();
        $query->whereMonth('created_at', $month->month)->whereYear('created_at', $month->year);

        $leaves = $query->get();

        if ($leaves->isEmpty()) {
            return response()->json(['success' => true, 'html' => '<div class="text-center py-4 text-muted"><i class="fas fa-file-excel fa-2x mb-2 text-secondary"></i><br>No approved leaves found for this period.</div>']);
        }

        $grouped = [];
        foreach ($leaves as $leave) {
            $compName = $leave->company->company_name ?? 'Unknown Company';
            $branchName = $leave->branch->branch_name ?? 'Head Office';

            $empName = $leave->user_type === 'employee' ? ($leave->employee->full_name ?? 'Unknown') : ($leave->member->full_name ?? 'Unknown');
            $empCode = $leave->user_type === 'employee' ? ($leave->employee->member_id ?? '') : ($leave->member->member_id ?? '');
            $empKey = $empName . ' (' . $empCode . ')';

            $dateStr = '';
            if ($leave->is_custom_date && !empty($leave->approved_custom_dates)) {
                $dateStr = implode(', ', array_map(function ($d) {
                    return Carbon::parse($d)->format('d/m/Y');
                }, $leave->approved_custom_dates));
            } else {
                $start = $leave->approved_start_datetime ? Carbon::parse($leave->approved_start_datetime)->format('d/m/Y') : '';
                $end = $leave->approved_end_datetime ? Carbon::parse($leave->approved_end_datetime)->format('d/m/Y') : '';
                $dateStr = ($start === $end) ? $start : "$start to $end";
            }

            if (!isset($grouped[$compName])) $grouped[$compName] = [];
            if (!isset($grouped[$compName][$branchName])) $grouped[$compName][$branchName] = [];
            if (!isset($grouped[$compName][$branchName][$empKey])) {
                $grouped[$compName][$branchName][$empKey] = ['total_duration' => 0, 'dates' => []];
            }

            $durationToAdd = ($leave->application_type === 'Short Leave') ? 0.5 : (float)($leave->approved_duration ?? 0);
            $grouped[$compName][$branchName][$empKey]['total_duration'] += $durationToAdd;

            $grouped[$compName][$branchName][$empKey]['dates'][] = $dateStr . ' <strong>(' . (float)($leave->approved_duration ?? 0) . ' ' . ($leave->application_type === 'Short Leave' ? 'Hrs' : 'Days') . ')</strong>';
        }

        $html = '';
        foreach ($grouped as $compName => $branches) {
            $html .= '<div class="mb-4"><h5 class="fw-bold text-light bg-primary p-2 rounded"><i class="fas fa-building me-2"></i>' . htmlspecialchars($compName) . '</h5>';
            foreach ($branches as $branchName => $employees) {
                $html .= '<div class="ms-2 mb-3 mt-3"><h6 class="fw-bold text-primary border-bottom pb-1"><i class="fas fa-code-branch me-2"></i>' . htmlspecialchars($branchName) . '</h6>';
                $html .= '<div class="table-responsive"><table class="table table-sm table-bordered table-hover mt-2 align-middle">';
                $html .= '<thead class="bg-light"><tr><th width="45%">Employee Name</th><th width="15%" class="text-center">Total Leave</th><th width="40%">Leave Dates</th></tr></thead><tbody>';
                foreach ($employees as $empKey => $data) {
                    $datesHtml = implode('<br>', $data['dates']);
                    $html .= '<tr>';
                    $html .= '<td class="fw-bold text-dark">' . htmlspecialchars($empKey) . '</td>';
                    $html .= '<td class="text-center"><span class="badge bg-success fs-6">' . $data['total_duration'] . ' Days</span></td>';
                    $html .= '<td style="font-size:13px;">' . $datesHtml . '</td>';
                    $html .= '</tr>';
                }
                $html .= '</tbody></table></div></div>';
            }
            $html .= '</div>';
        }

        return response()->json(['success' => true, 'html' => $html]);
    }

    public function getShortLeaveStatus(Request $request)
    {
        $context = $this->getGlobalContext();
        $companyId = $request->company_id ?? $context->company_id ?? 1;
        $status = \Illuminate\Support\Facades\Cache::get('company_short_leave_off_' . $companyId, false);
        return response()->json(['success' => true, 'short_leave_off' => $status]);
    }

    public function toggleShortLeaveStatus(Request $request)
    {
        $context = $this->getGlobalContext();
        $companyId = $request->company_id ?? $context->company_id ?? 1;
        $status = $request->input('short_leave_off', false);

        \Illuminate\Support\Facades\Cache::put('company_short_leave_off_' . $companyId, $status);
        return response()->json(['success' => true, 'message' => 'Short Leave status updated successfully!']);
    }
}
