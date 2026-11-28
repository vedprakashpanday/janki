<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notice;
use App\Models\NoticeReply;
use Carbon\Carbon;
use App\Notifications\SystemAlertNotification;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB; // 🔥 FIX: DB Facade added for Transaction & Locking

class NoticeAdminController extends Controller
{
    // 1. Fetch All Notices for Datatable
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $query = Notice::with(['targetCompany', 'targetBranch', 'targetDepartment']);

        $startDate = $request->start_date ?? Carbon::now()->startOfMonth()->toDateString();
        $endDate   = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $query->whereBetween('notice_date', [$startDate, $endDate]);

        $isGodAdmin = ($context && $context->is_god) ||
            (in_array(strtolower($user->email ?? ''), ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in']));

        if (!$isGodAdmin && $context) {

            if ($context->is_director) {
                $query->where(function ($q) use ($context, $user) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('created_by', $user->id)
                        ->orWhere('target_company_id', $context->company_id)
                        ->orWhere('company_id', $context->company_id);
                });
            } else if ($context->is_employee) {
                $query->where(function ($q) use ($context, $user) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('created_by', $user->id)
                        ->orWhere(function ($targetQ) use ($context) {
                            $targetQ->where('target_company_id', $context->company_id);

                            if (!empty($context->branch_id)) {
                                $targetQ->where(function ($bq) use ($context) {
                                    $bq->whereNull('target_branch_id')
                                        ->orWhere('target_branch_id', $context->branch_id);
                                });
                            }

                            if (!empty($context->department_id)) {
                                $targetQ->where(function ($dq) use ($context) {
                                    $dq->whereNull('target_department_id')
                                        ->orWhere('target_department_id', $context->department_id);
                                });
                            }

                            $targetQ->where(function ($aq) use ($context) {
                                $aq->whereNotIn('target_audience', ['other', 'director'])
                                    ->orWhere(function ($sq) use ($context) {
                                        $sq->where('target_audience', 'other')
                                            ->where('entity_type', 'employee')
                                            ->where('entity_id', $context->profile_id);
                                    });
                            });
                        });
                });
            }
        }

        if ($request->company_id && $request->company_id !== 'all') $query->where('target_company_id', $request->company_id);
        if ($request->branch_id && $request->branch_id !== 'all' && $request->branch_id !== 'HO') $query->where('target_branch_id', $request->branch_id);
        if ($request->department_id && $request->department_id !== 'all') $query->where('target_department_id', $request->department_id);

        $notices = $query->orderBy('id', 'desc')->get();

        // 🔥 FIX: Specific Audience ke liye Entity Name nikalna (Model specific queries) 🔥
        foreach ($notices as $notice) {
            $notice->entity_name = null;
            
            if (in_array($notice->target_audience, ['other', 'individual']) && $notice->entity_id) {
                $eType = $notice->entity_type;
                $eId = $notice->entity_id;
                $entity = null;

                // Har model ke table structure ke hisaab se sahi column search karega
                if ($eType === 'employee') {
                    $entity = \App\Models\Employee::where('member_id', $eId)
                               
                                ->orWhere('id', $eId)->first();
                } elseif ($eType === 'member') {
                    $entity = \App\Models\Member::where('member_id', $eId)
                                ->orWhere('id', $eId)->first();
                } elseif ($eType === 'customer') {
                    $entity = \App\Models\Customer::where('customer_id', $eId)
                                ->orWhere('id', $eId)->first();
                } elseif ($eType === 'ceo') {
                    $entity = \App\Models\SuperAdmin::find($eId);
                } elseif ($eType === 'director') {
                    $entity = \App\Models\Director::find($eId);
                }
                    
                if ($entity) {
                    $notice->entity_name = $entity->full_name ?? $entity->employee_name ?? $entity->member_name ?? $entity->customer_name ?? $entity->name ?? 'N/A';
                }
            }
        }

        return response()->json(['success' => true, 'data' => $notices]);
    }

    // 2. Save New Notice (WITH AUTO-GENERATED REF NO & FIFO LOCK)
    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $perms = static::getLiveActivePermissions($user);
        $status = 'pending';

        if ($context->is_god || $context->is_director || in_array('notices_add_direct', $perms)) {
            $status = 'active';
        } elseif (!in_array('notices_add_request', $perms)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission to add notices.'], 403);
        }

        $request->validate([
            'title'           => 'required|string|max:255',
            'content'         => 'required',
            'notice_date'     => 'required|date',
            'target_audience' => 'required|in:all,all_except_customers,all_except_management,director,employee,member,customer,other',
        ]);

        // 🔥 FIX: Setup Correct Branch ID for HO vs All 🔥
        $target_company_id = in_array($request->target_company_id, ['all', '', null]) ? null : $request->target_company_id;
        
        $target_branch_id = null;
        if ($request->target_branch_id === 'HO') {
            $target_branch_id = 0; // DB me Head Office ko '0' maangenge taaki All Branches(null) se mix na ho
        } elseif (!in_array($request->target_branch_id, ['all', '', null])) {
            $target_branch_id = $request->target_branch_id;
        }

        $target_department_id = in_array($request->target_department_id, ['all', '', null]) ? null : $request->target_department_id;

        if (!$context->is_god) {
            $target_company_id = $context->company_id;
            if ($context->is_employee && !empty($context->branch_id)) {
                $target_branch_id = $context->branch_id;
            }
        }

       // 🔥 NAYA: DB Transaction For FIFO Locking & Exact Series Generation 🔥
        $notice = DB::transaction(function () use ($request, $context, $status, $target_company_id, $target_branch_id, $target_department_id) {
            
            // Default Master Company Code
            $companyCode = 'ABDPL'; 
            
            if (!empty($target_company_id) && $target_company_id !== 'all') {
                $company = \App\Models\Company::find($target_company_id);
                if ($company) {
                    $companyCode = $company->company_code ?? strtoupper(substr($company->company_name, 0, 3));
                }
            }

            // 🔥 PREFIX GENERATION RULES 🔥
            if (empty($target_company_id) || $target_company_id === 'all') {
                // Rule 3: All Company, All Branch
                $prefix = "ABDPL-ALL-Notice";
            } else {
                if (empty($target_branch_id) || $target_branch_id === 'all' || $target_branch_id == 0 || $target_branch_id === 'HO') {
                    // Rule 1: Company selected, Branch is null/HO
                    $prefix = "{$companyCode}-HO-Notice";
                } else {
                    // Rule 2: Company selected, Specific Branch selected
                    $branch = \App\Models\Branch::find($target_branch_id);
                    $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name ?? 'BRN', 0, 3));
                    $prefix = "{$companyCode}-{$branchCode}-Notice";
                }
            }

            // Lock Table & Find Highest Number in this exact Series (using /%)
            $lastNotice = Notice::where('notice_ref_no', 'like', "{$prefix}/%")
                ->lockForUpdate() // FIFO Lock
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = 1;
            // Match pattern like /01, /02 etc. at the end
            if ($lastNotice && preg_match('/\/(\d+)$/', $lastNotice->notice_ref_no, $matches)) {
                $nextNumber = intval($matches[1]) + 1;
            }
            
            // Final Format e.g., ABDPL-HO-Notice/01
            $noticeRefNo = $prefix . '/' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);

            // D. Create Notice
            return Notice::create([
                'notice_ref_no'        => $noticeRefNo, 
                'title'                => $request->title,
                'content'              => $request->content,
                'notice_date'          => $request->notice_date,
                'target_audience'      => $request->target_audience,
                'entity_type'          => $request->target_audience === 'other' ? $request->entity_type : null,
                'entity_id'            => $request->target_audience === 'other' ? $request->entity_id : null,
                'requires_reply'       => $request->requires_reply === 'true' || $request->requires_reply == 1 ? 1 : 0,
                'company_id'           => $context->company_id ?? null,
                'created_by'           => $context->profile_id ?? null,
                'status'               => $status,
                'target_company_id'    => $target_company_id,
                'target_branch_id'     => $target_branch_id,
                'target_department_id' => $target_department_id,
            ]);
        });

       // ==========================================
        // 🔥 HOLIDAY SAVE LOGIC 🔥
        // ==========================================
        if ($request->is_holiday == 1) {
            \App\Models\Holiday::updateOrCreate(
                ['notice_id' => $notice->id],
                [
                    'is_custom_date' => $request->is_holiday_custom ?? 0,
                    'custom_dates'   => ($request->is_holiday_custom == 1 && $request->holiday_custom_dates) ? json_encode(explode(',', $request->holiday_custom_dates)) : null,
                    'total_days'     => ($request->is_holiday_custom == 1 && $request->holiday_custom_dates) ? count(explode(',', $request->holiday_custom_dates)) : ($request->holiday_total_days ?? 1),
                    'start_date'     => ($request->is_holiday_custom == 1) ? null : $request->holiday_start_date,
                    'end_date'       => ($request->is_holiday_custom != 1 && $request->holiday_total_days > 1) ? $request->holiday_end_date : null,
                ]
            );
        } else {
            \App\Models\Holiday::where('notice_id', $notice->id)->delete();
        }

        // ==========================================
        // 🔥 SPECIAL WORKING DAY SAVE LOGIC 🔥
        // ==========================================
        if ($request->is_working_day == 1) {
            \App\Models\NoticeWorkingDay::updateOrCreate(
                ['notice_id' => $notice->id],
                [
                    'is_custom_date' => $request->is_working_custom ?? 0,
                    'custom_dates'   => ($request->is_working_custom == 1 && $request->working_custom_dates) ? json_encode(explode(',', $request->working_custom_dates)) : null,
                    'total_days'     => ($request->is_working_custom == 1 && $request->working_custom_dates) ? count(explode(',', $request->working_custom_dates)) : ($request->working_total_days ?? 1),
                    'start_date'     => ($request->is_working_custom == 1) ? null : $request->working_start_date,
                    'end_date'       => ($request->is_working_custom != 1 && $request->working_total_days > 1) ? $request->working_end_date : null,
                ]
            );
        } else {
            \App\Models\NoticeWorkingDay::where('notice_id', $notice->id)->delete();
        }

        if ($status === 'active') {
            $this->fireNoticeEvent($notice);
        }

        return response()->json([
            'success' => true,
            'message' => $status === 'active' ? 'Notice successfully published!' : 'Notice request submitted for approval.'
        ]);
    }

   public function show($id)
    {
        // 🔥 FIX: 'workingDay' relation add kiya 🔥
        $notice = Notice::with(['holiday', 'workingDay', 'replies'])->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $notice
        ]);
    }

    // 4. Update Notice
    public function update(Request $request, $id)
    {
        $notice = Notice::findOrFail($id);
        $context = $this->getGlobalContext();

        $request->validate([
            'title'           => 'required|string|max:255',
            'content'         => 'required',
            'notice_date'     => 'required|date',
            'target_audience' => 'required|in:all,all_except_customers,all_except_management,director,employee,member,customer,other',
        ]);

        $target_company_id = in_array($request->target_company_id, ['all', '', null]) ? null : $request->target_company_id;
        
        $target_branch_id = null;
        if ($request->target_branch_id === 'HO') {
            $target_branch_id = 0;
        } elseif (!in_array($request->target_branch_id, ['all', '', null])) {
            $target_branch_id = $request->target_branch_id;
        }

        $target_department_id = in_array($request->target_department_id, ['all', '', null]) ? null : $request->target_department_id;

        if (!$context->is_god) {
            $target_company_id = $context->company_id;
            if ($context->is_employee && !empty($context->branch_id)) {
                $target_branch_id = $context->branch_id;
            }
        }

        // Note: Reference number is NOT updated on edit to preserve document integrity[cite: 33].
        $notice->update([
            'title'                => $request->title,
            'content'              => $request->content,
            'notice_date'          => $request->notice_date,
            'target_audience'      => $request->target_audience,
            'entity_type'          => $request->target_audience === 'other' ? $request->entity_type : null,
            'entity_id'            => $request->target_audience === 'other' ? $request->entity_id : null,
            'requires_reply'       => $request->requires_reply === 'true' || $request->requires_reply == 1 ? 1 : 0,
            'target_company_id'    => $target_company_id,
            'target_branch_id'     => $target_branch_id,
            'target_department_id' => $target_department_id,
            'status'               => $request->status ?? $notice->status,
        ]);

       // ==========================================
        // 🔥 HOLIDAY SAVE LOGIC 🔥
        // ==========================================
        if ($request->is_holiday == 1) {
            \App\Models\Holiday::updateOrCreate(
                ['notice_id' => $notice->id],
                [
                    'is_custom_date' => $request->is_holiday_custom ?? 0,
                    'custom_dates'   => ($request->is_holiday_custom == 1 && $request->holiday_custom_dates) ? json_encode(explode(',', $request->holiday_custom_dates)) : null,
                    'total_days'     => ($request->is_holiday_custom == 1 && $request->holiday_custom_dates) ? count(explode(',', $request->holiday_custom_dates)) : ($request->holiday_total_days ?? 1),
                    'start_date'     => ($request->is_holiday_custom == 1) ? null : $request->holiday_start_date,
                    'end_date'       => ($request->is_holiday_custom != 1 && $request->holiday_total_days > 1) ? $request->holiday_end_date : null,
                ]
            );
        } else {
            \App\Models\Holiday::where('notice_id', $notice->id)->delete();
        }

        // ==========================================
        // 🔥 SPECIAL WORKING DAY SAVE LOGIC 🔥
        // ==========================================
        if ($request->is_working_day == 1) {
            \App\Models\NoticeWorkingDay::updateOrCreate(
                ['notice_id' => $notice->id],
                [
                    'is_custom_date' => $request->is_working_custom ?? 0,
                    'custom_dates'   => ($request->is_working_custom == 1 && $request->working_custom_dates) ? json_encode(explode(',', $request->working_custom_dates)) : null,
                    'total_days'     => ($request->is_working_custom == 1 && $request->working_custom_dates) ? count(explode(',', $request->working_custom_dates)) : ($request->working_total_days ?? 1),
                    'start_date'     => ($request->is_working_custom == 1) ? null : $request->working_start_date,
                    'end_date'       => ($request->is_working_custom != 1 && $request->working_total_days > 1) ? $request->working_end_date : null,
                ]
            );
        } else {
            \App\Models\NoticeWorkingDay::where('notice_id', $notice->id)->delete();
        }

        return response()->json(['success' => true, 'message' => 'Notice successfully updated!']);
    }

    // 5. Approve Notice
    public function approve($id)
    {
        $notice = Notice::findOrFail($id);
        $context = $this->getGlobalContext();

        if (!$context->is_god && $context->company_id != $notice->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to approve this notice.'], 403);
        }

        $notice->update([
            'status' => 'active',
            'action_taken_by' => $context->profile_id
        ]);

        $this->fireNoticeEvent($notice);
        return response()->json(['success' => true, 'message' => 'Notice approved and published!']);
    }

    // 6. Reject Notice
    public function reject($id)
    {
        $notice = Notice::findOrFail($id);
        $context = $this->getGlobalContext();

        if (!$context->is_god && $context->company_id != $notice->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to reject this notice.'], 403);
        }

        $notice->update([
            'status' => 'inactive',
            'action_taken_by' => $context->profile_id
        ]);

        return response()->json(['success' => true, 'message' => 'Notice request rejected.']);
    }

    // 7. Delete Notice
    public function destroy($id)
    {
        $notice = Notice::findOrFail($id);
        $notice->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notice deleted successfully!'
        ]);
    }

    // 8. Get Replies for a Notice
    public function getReplies($id)
    {
        $replies = NoticeReply::where('notice_id', $id)->orderBy('created_at', 'asc')->get();
        return response()->json([
            'success' => true,
            'data' => $replies
        ]);
    }

   // 🔥 FIRE NOTIFICATION DISPATCHER (With Duplicate Fix) 🔥
    protected function fireNoticeEvent($notice)
    {
        $title = 'Notice: ' . $notice->title;
        $message = 'A new official notice requires your attention.';
        $icon = 'fa-bullhorn';
        $color = 'text-warning';

        $sentTo = []; // Duplicate track karne ke liye

        // 1. Employees
        if (in_array($notice->target_audience, ['all', 'all_except_customers', 'all_except_management', 'employee'])) {
            $query = \App\Models\Employee::where('emp_status', 'active');
            if ($notice->target_company_id) $query->where('company_id', $notice->target_company_id);
            if ($notice->target_branch_id) $query->where('branch_id', $notice->target_branch_id);
            if ($notice->target_department_id) $query->where('department_id', $notice->target_department_id);

            $employees = $query->get();
            foreach ($employees as $emp) {
                $key = 'emp_' . $emp->id;
                if (!in_array($key, $sentTo)) {
                    $emp->notify(new SystemAlertNotification($title, $message, '/employee/my-notices', $icon, $color));
                    $sentTo[] = $key;
                }
            }
        }

        // 2. Members
        if (in_array($notice->target_audience, ['all', 'all_except_customers', 'all_except_management', 'member'])) {
            $query = \App\Models\Member::where('status', 'active');
            if ($notice->target_company_id) $query->where('company_id', $notice->target_company_id);
            if ($notice->target_branch_id) $query->where('branch_id', $notice->target_branch_id);

            $members = $query->get();
            foreach ($members as $mem) {
                $key = 'mem_' . $mem->id;
                if (!in_array($key, $sentTo)) {
                    $mem->notify(new SystemAlertNotification($title, $message, '/member/my-notices', $icon, $color));
                    $sentTo[] = $key;
                }
            }
        }

        // 3. Customers
        if (in_array($notice->target_audience, ['all', 'customer'])) {
            $query = \App\Models\Customer::where('status', 'active');
            if ($notice->target_company_id) $query->where('company_id', $notice->target_company_id);
            if ($notice->target_branch_id) $query->where('branch_id', $notice->target_branch_id);

            $customers = $query->get();
            foreach ($customers as $cust) {
                $key = 'cust_' . $cust->id;
                if (!in_array($key, $sentTo)) {
                    $cust->notify(new SystemAlertNotification($title, $message, '/customer/my-notices', $icon, $color));
                    $sentTo[] = $key;
                }
            }
        }

        // 4. Specific Entity
        if ($notice->target_audience === 'other' && $notice->entity_id) {
            $modelClass = '\\App\\Models\\' . ucfirst(strtolower($notice->entity_type));
            if ($notice->entity_type === 'ceo') $modelClass = '\\App\\Models\\SuperAdmin';

            if (class_exists($modelClass)) {
                $entity = $modelClass::find($notice->entity_id);
                if ($entity) {
                    $key = $notice->entity_type . '_' . $entity->id;
                    if (!in_array($key, $sentTo)) {
                        $url = '/employee/my-notices';
                        if (in_array($notice->entity_type, ['customer', 'member'])) $url = '/' . $notice->entity_type . '/my-notices';
                        if (in_array($notice->entity_type, ['ceo', 'director'])) $url = '/admin/notices';

                        $entity->notify(new SystemAlertNotification($title, $message, $url, $icon, $color));
                        $sentTo[] = $key;
                    }
                }
            }
        }

        // 5. Management Alert (Agar Notification pehle se nahi gayi hai toh)
        if ($notice->target_audience !== 'all_except_management') {
            $managementTargets = NotificationHelper::getTargets($notice->target_company_id, $notice->target_branch_id, 'notices_view');
            if ($managementTargets && $managementTargets->isNotEmpty()) {
                foreach ($managementTargets as $mgr) {
                    // Unique key banana dynamically
                    $classType = (new \ReflectionClass($mgr))->getShortName();
                    $key = strtolower($classType) . '_' . $mgr->id;
                    
                    if (!in_array($key, $sentTo)) {
                        $mgr->notify(new SystemAlertNotification(
                            'Notice System Alert',
                            'Notice "' . $notice->title . '" has been published.',
                            '/admin/notices',
                            'fa-info-circle',
                            'text-info'
                        ));
                        $sentTo[] = $key;
                    }
                }
            }
        }
    }

   // Dedicated Lightweight API for Notice Target Dropdown
    public function getAudienceEntities(Request $request)
    {
        $type = $request->entity_type;
        $companyId = $request->company_id;
        $departmentId = $request->department_id;
        
        $results = [];

        if ($type === 'ceo') {
            $data = \App\Models\SuperAdmin::where('status', 'active')->get();
            foreach($data as $item) {
                $results[] = ['id' => $item->id, 'name' => $item->name ?? 'CEO'];
            }
        } 
        elseif ($type === 'director') {
            $query = \App\Models\Director::where('status', 'active');
            if ($companyId) $query->where('company_id', $companyId);
            
            $data = $query->get();
            foreach($data as $item) {
                $results[] = ['id' => $item->id, 'name' => $item->name];
            }
        } 
        elseif ($type === 'employee') {
            $query = \App\Models\Employee::where(function($q) {
                $q->where('emp_status', 'active')->orWhere('emp_status', 'Active')->orWhere('emp_status', 1);
            });
            
            if ($companyId) $query->where('company_id', $companyId);
            if ($departmentId) $query->where('department_id', $departmentId);
            
            if ($request->has('branch_id') && $request->branch_id !== '') {
                if ($request->branch_id === 'HO') {
                    $query->where(function($q) {
                        $q->whereNull('branch_id')
                          ->orWhere('branch_id', 0)
                          ->orWhere('branch_id', '');
                    });
                } else {
                    $query->where('branch_id', $request->branch_id);
                }
            }
            
            $data = $query->get();
            foreach($data as $item) {
                $displayId = $item->member_id ?? $item->employee_smart_id ?? $item->id;
                $name = $item->full_name ?? $item->employee_name ?? 'N/A';
                $results[] = ['id' => $displayId, 'name' => $name];
            }
        } 
        elseif ($type === 'member') {
            $query = \App\Models\Member::where(function($q) {
                $q->where('status', 'active')->orWhere('status', 'Active')->orWhere('status', 1);
            });

            if ($companyId) $query->where('company_id', $companyId);
            if ($departmentId) $query->where('department_id', $departmentId);
            
            if ($request->has('branch_id') && $request->branch_id !== '') {
                if ($request->branch_id === 'HO') {
                    $query->where(function($q) {
                        $q->whereNull('branch_id')
                          ->orWhere('branch_id', 0)
                          ->orWhere('branch_id', '');
                    });
                } else {
                    $query->where('branch_id', $request->branch_id);
                }
            }
            
            $data = $query->get();
            foreach($data as $item) {
                $displayId = $item->member_id ?? $item->id;
                $name = $item->member_name ?? 'N/A';
                $results[] = ['id' => $displayId, 'name' => $name];
            }
        } 
        elseif ($type === 'customer') {
            $query = \App\Models\Customer::where('status', 'active');
            if ($companyId) $query->where('company_id', $companyId);
            
            if ($request->has('branch_id') && $request->branch_id !== '') {
                if ($request->branch_id === 'HO') {
                    $query->where(function($q) {
                        $q->whereNull('branch_id')
                          ->orWhere('branch_id', 0)
                          ->orWhere('branch_id', '');
                    });
                } else {
                    $query->where('branch_id', $request->branch_id);
                }
            }
            
            $data = $query->get();
            foreach($data as $item) {
                $displayId = $item->customer_id ?? $item->id;
                $name = $item->customer_name ?? 'N/A';
                $results[] = ['id' => $displayId, 'name' => $name];
            }
        }

        return response()->json([
            'success' => true, 
            'data' => $results
        ]);
    }


   // 🔥 TEMPORARY API SCRIPT: Re-generate exact Reference Numbers for ALL notices 🔥
    public function generateOldRefNumbers()
    {
        // Sabhi notices ko uthayenge taaki galat format wale bhi theek ho jayein
        $notices = Notice::orderBy('id', 'asc')->get();
        $counters = []; // Har series ka alag counter maintain karne ke liye
        $count = 0;

        foreach ($notices as $notice) {
            $target_company_id = $notice->target_company_id;
            $target_branch_id = $notice->target_branch_id;

            $companyCode = 'ABDPL'; 
            if (!empty($target_company_id) && $target_company_id !== 'all') {
                $company = \App\Models\Company::find($target_company_id);
                if ($company) {
                    $companyCode = $company->company_code ?? strtoupper(substr($company->company_name, 0, 3));
                }
            }

            if (empty($target_company_id) || $target_company_id === 'all') {
                $prefix = "ABDPL-ALL-Notice";
            } else {
                if (empty($target_branch_id) || $target_branch_id === 'all' || $target_branch_id == 0 || $target_branch_id === 'HO') {
                    $prefix = "{$companyCode}-HO-Notice";
                } else {
                    $branch = \App\Models\Branch::find($target_branch_id);
                    $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name ?? 'BRN', 0, 3));
                    $prefix = "{$companyCode}-{$branchCode}-Notice";
                }
            }

            // Series ka counter increment karna
            if (!isset($counters[$prefix])) {
                $counters[$prefix] = 1;
            } else {
                $counters[$prefix]++;
            }

            // Final string format
            $noticeRefNo = $prefix . '/' . str_pad($counters[$prefix], 2, '0', STR_PAD_LEFT);
            
            // Save to DB
            $notice->update(['notice_ref_no' => $noticeRefNo]);
            $count++;
        }
        
        return response()->json([
            'success' => true, 
            'message' => "Successfully re-generated exact Reference Numbers for {$count} notices according to new rules."
        ]);
    }


}