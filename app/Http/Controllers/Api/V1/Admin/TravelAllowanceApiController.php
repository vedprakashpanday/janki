<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TravelAllowance;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use App\Notifications\SystemAlertNotification;
use App\Helpers\NotificationHelper;
use App\Services\MediaConverterService;

class TravelAllowanceApiController extends Controller
{
    protected $mediaConverter;

    public function __construct(MediaConverterService $mediaConverter)
    {
        $this->mediaConverter = $mediaConverter;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = TravelAllowance::with(['company', 'branch', 'employee', 'approver'])->orderBy('id', 'desc');

        // 1. Search Filter
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('purpose', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('destination', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('vehicle_no', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('person_name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('person_number', 'LIKE', "%{$searchTerm}%")
                    ->orWhereHas('employee', function ($q2) use ($searchTerm) {
                        $q2->where('full_name', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('member_id', 'LIKE', "%{$searchTerm}%");
                    });
            });
        }

        // 2. Hierarchical Dropdown Filters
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
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        
        // 3. Month Filter
        if ($request->filled('month')) {
            $month = $request->input('month');
            $parts = explode('-', $month);
            if (count($parts) == 2) {
                $query->whereYear('ta_date', $parts[0])->whereMonth('ta_date', $parts[1]);
            }
        }

        // 4. Role & Permissions Logic
        $context = $this->getGlobalContext();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $emailStr = strtolower($user->email ?? '');
        $isGodMode = in_array($emailStr, $developerEmails) || ($context->is_god ?? false);

        $isExecutive = !empty($user->designation_name) && (str_contains(strtolower($user->designation_name), 'ceo') || str_contains(strtolower($user->designation_name), 'director'));
        
        $hasPerms = false;
        if ($context && !empty($context->permissions)) {
            $reqPerms = ['ta_appr', 'ta_rej', 'ta_print', 'ta_export'];
            $hasPerms = count(array_intersect($reqPerms, $context->permissions)) > 0;
        } else {
            $hasPerms = method_exists($user, 'hasPermissionTo') && ($user->hasPermissionTo('ta_appr') || $user->hasPermissionTo('ta_rej') || $user->hasPermissionTo('ta_print') || $user->hasPermissionTo('ta_export'));
        }

        $showFilters = $isGodMode || $isExecutive || $hasPerms;

        if (!$showFilters) {
            // 🔥 YAHAN FIX KIYA HAI: Direct login user ki ID lenge taaki koi empty value ka chakkar na pade.
            $query->where('employee_id', $user->id);
        }

        // 5. Summary & Employee-wise Grouping
        $summaryQuery = clone $query;
        $totalApplied = $summaryQuery->sum('amount');
        $totalApproved = $summaryQuery->where('status', 'active')->sum('approved_amount');

        $employeeBreakdown = [];
        if ($request->filled('month') || $request->filled('company_id') || $request->filled('employee_id') || $showFilters) {
            $breakdownQuery = clone $query;
            $breakdownQuery->reorder(); 
            
            $rawBreakdown = $breakdownQuery->select(
                'company_id', 'branch_id', 'employee_id',
                \Illuminate\Support\Facades\DB::raw('SUM(amount) as total_applied'),
                \Illuminate\Support\Facades\DB::raw("SUM(CASE WHEN status = 'active' THEN approved_amount ELSE 0 END) as total_approved")
            )->groupBy('company_id', 'branch_id', 'employee_id')->with(['company', 'branch', 'employee'])->get();

            foreach ($rawBreakdown as $row) {
                $employeeBreakdown[] = [
                    'company_name' => $row->company->company_name ?? 'N/A',
                    'branch_name' => $row->branch->branch_location ?? ($row->branch->branch_name ?? 'Head Office'),
                    'employee_name' => $row->employee ? $row->employee->full_name . ' (' . $row->employee->member_id . ')' : 'N/A',
                    'total_applied' => $row->total_applied,
                    'total_approved' => $row->total_approved,
                ];
            }
        }

        // 6. Pagination & Response
        $paginated = $query->paginate($request->input('per_page', 20))->toArray();
        
        $paginated['summary'] = [
            'total_applied' => $totalApplied,
            'total_approved' => $totalApproved,
            'employee_breakdown' => $employeeBreakdown
        ];

        $paginated['show_filters'] = $showFilters;

        return response()->json($paginated);
    }

    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        $query = TravelAllowance::with(['company', 'branch', 'employee']);

        // Permissions Check to secure Export route
        $context = $this->getGlobalContext();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $emailStr = strtolower($user->email ?? '');
        $isGodMode = in_array($emailStr, $developerEmails) || ($context->is_god ?? false);
        $isExecutive = !empty($user->designation_name) && (str_contains(strtolower($user->designation_name), 'ceo') || str_contains(strtolower($user->designation_name), 'director'));
        
        $hasPerms = false;
        if ($context && !empty($context->permissions)) {
            $hasPerms = count(array_intersect(['ta_export', 'ta_appr', 'ta_print'], $context->permissions)) > 0;
        } else {
            $hasPerms = method_exists($user, 'hasPermissionTo') && ($user->hasPermissionTo('ta_export') || $user->hasPermissionTo('ta_appr'));
        }
        
        if (!($isGodMode || $isExecutive || $hasPerms)) {
            $query->where('employee_id', $user->id); // Normal employee exports only own data
        }

        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO') $query->whereNull('branch_id');
            else $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('designation_id')) $query->where('designation_id', $request->designation_id);
        if ($request->filled('employee_id')) $query->where('employee_id', $request->employee_id);
        
        if ($request->filled('month')) {
            $month = $request->input('month');
            $parts = explode('-', $month);
            if (count($parts) == 2) {
                $query->whereYear('ta_date', $parts[0])->whereMonth('ta_date', $parts[1]);
            }
        }

        $records = $query->orderBy('id', 'desc')->get();

        $filename = "travel_allowances_" . date('Y-m-d') . ".csv";
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function() use ($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Date', 'Company', 'Branch', 'Employee Name', 'Purpose', 'Destination', 'Amount (₹)', 'Approved Amount (₹)', 'Status']);

            foreach ($records as $item) {
                fputcsv($file, [
                    $item->id,
                    $item->ta_date,
                    $item->company->company_name ?? 'N/A',
                    $item->branch->branch_name ?? 'Head Office',
                    $item->employee->full_name ?? 'N/A',
                    $item->purpose,
                    $item->destination,
                    $item->amount,
                    $item->approved_amount ?? 0,
                    strtoupper($item->status)
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function printReport(Request $request)
    {
        $user = Auth::user();
        $query = TravelAllowance::with(['company', 'branch', 'employee', 'approver']);

        // Permissions Check to secure Print route
        $context = $this->getGlobalContext();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $emailStr = strtolower($user->email ?? '');
        $isGodMode = in_array($emailStr, $developerEmails) || ($context->is_god ?? false);
        $isExecutive = !empty($user->designation_name) && (str_contains(strtolower($user->designation_name), 'ceo') || str_contains(strtolower($user->designation_name), 'director'));
        
        $hasPerms = false;
        if ($context && !empty($context->permissions)) {
            $hasPerms = count(array_intersect(['ta_export', 'ta_appr', 'ta_print'], $context->permissions)) > 0;
        } else {
            $hasPerms = method_exists($user, 'hasPermissionTo') && ($user->hasPermissionTo('ta_print') || $user->hasPermissionTo('ta_appr'));
        }
        
        if (!($isGodMode || $isExecutive || $hasPerms)) {
            $query->where('employee_id', $user->id); // Normal employee prints only own data
        }

        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO') $query->whereNull('branch_id');
            else $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('designation_id')) $query->where('designation_id', $request->designation_id);
        if ($request->filled('employee_id')) $query->where('employee_id', $request->employee_id);
        
        if ($request->filled('month')) {
            $month = $request->input('month');
            $parts = explode('-', $month);
            if (count($parts) == 2) {
                $query->whereYear('ta_date', $parts[0])->whereMonth('ta_date', $parts[1]);
            }
        } else {
            $month = 'All Time / Selected Filters';
        }

        $records = $query->orderBy('id', 'desc')->get();
        $totalApplied = $records->sum('amount');
        $totalApproved = $records->where('status', 'active')->sum('approved_amount');

        $companyId = $request->input('company_id', $user->company_id ?? 1);
        $branchId = $request->input('branch_id');
        $company = \App\Models\Company::find($companyId);
        $branch = ($branchId && $branchId !== 'HO') ? \App\Models\Branch::find($branchId) : null;

        return view('admin.travel_allowances.print_report', compact('records', 'company', 'branch', 'totalApplied', 'totalApproved', 'month'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'ta_date' => 'required|date',
            'employee_id' => 'required|exists:adm_regist,id',
            'company_id' => 'required|exists:companies,id',
            'amount' => 'required|numeric',
            'number_of_persons' => 'required|integer|min:1',
            'purpose' => 'required|string|min:200',
        ]);

        $proofFilesPaths = [];
        if ($request->hasFile('proof_files')) {
            foreach ($request->file('proof_files') as $file) {
                $mediaRecord = $this->mediaConverter->uploadAndConvert($file);
                if ($mediaRecord) {
                    $proofFilesPaths[] = $mediaRecord->file_path;
                } else {
                    $ext = strtolower($file->getClientOriginalExtension());
                    $filename = time() . '_' . uniqid() . '.' . $ext;
                    $file->move(public_path('uploads/ta_proofs'), $filename);
                    $proofFilesPaths[] = 'uploads/ta_proofs/' . $filename;
                }
            }
        }
        
        $employee = Employee::find($request->employee_id);
        $branchId = ($request->branch_id === 'HO') ? null : $request->branch_id;

        $ta = TravelAllowance::create([
            'company_id' => $request->company_id ?: $employee->company_id,
            'branch_id' => $branchId,
            'department_id' => $request->department_id ?: $employee->department_id,
            'designation_id' => $request->designation_id ?: $employee->designation_id,
            'employee_id' => $request->employee_id,
            'ta_date' => $request->ta_date,
            'vehicle_no' => $request->vehicle_no,
            'purpose' => $request->purpose,
            'destination' => $request->destination,
            'distance_km' => $request->distance_km,
            'in_time' => $request->in_time,
            'out_time' => $request->out_time,
            'fuel_litre' => $request->fuel_litre,
            'amount' => $request->amount,
            'person_name' => $request->person_name,
            'person_number' => $request->person_number,
            'number_of_persons' => $request->number_of_persons ?? 1,            
            'proof_file' => count($proofFilesPaths) > 0 ? json_encode($proofFilesPaths) : null,
            'status' => 'pending'
        ]);

        $targets = NotificationHelper::getTargets($request->company_id, $branchId, 'ta_appr');
        $targets = $targets->reject(function ($target) use ($user) {
            return $target->id === $user->id;
        });

        if ($targets->count() > 0) {
            Notification::send($targets, new SystemAlertNotification(
                "New TA Request",
                "TA Request of ₹{$ta->amount} submitted by " . ($user->full_name ?? 'Employee'),
                "/admin/travel-allowances",
                "fa-car-side",
                "text-primary"
            ));
        }

        return response()->json(['message' => 'TA request submitted successfully.', 'data' => $ta], 201);
    }

    public function update(Request $request, $id)
    {
        $ta = TravelAllowance::findOrFail($id);
        if ($ta->status !== 'pending') return response()->json(['message' => 'Cannot edit processed request.'], 403);

        $request->validate([
            'purpose' => 'required|string|min:200',
        ]);

       $data = $request->except(['proof_files', 'existing_proofs']);

        $employee = Employee::find($ta->employee_id);
        $data['company_id'] = $request->company_id ?: $employee->company_id;
        $data['branch_id'] = ($request->branch_id === 'HO') ? null : ($request->branch_id ?: $employee->branch_id);
        $data['department_id'] = $request->department_id ?: $employee->department_id;
        $data['designation_id'] = $request->designation_id ?: $employee->designation_id;

        $proofFilesPaths = [];
        if ($request->filled('existing_proofs')) {
            $existing = json_decode($request->existing_proofs, true);
            if (is_array($existing)) {
                $proofFilesPaths = $existing; 
            }
        }

        if ($request->hasFile('proof_files')) {
            foreach ($request->file('proof_files') as $file) {
                $mediaRecord = $this->mediaConverter->uploadAndConvert($file);
                if ($mediaRecord) {
                    $proofFilesPaths[] = $mediaRecord->file_path;
                } else {
                    $ext = strtolower($file->getClientOriginalExtension());
                    $filename = time() . '_' . uniqid() . '.' . $ext;
                    $file->move(public_path('uploads/ta_proofs'), $filename);
                    $proofFilesPaths[] = 'uploads/ta_proofs/' . $filename;
                }
            }
        }

        $data['proof_file'] = count($proofFilesPaths) > 0 ? json_encode($proofFilesPaths) : null;
        $data['branch_id'] = ($request->branch_id === 'HO') ? null : $request->branch_id;

        $ta->update($data);
        return response()->json(['message' => 'TA request updated.']);
    }

    public function approve(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $user = Auth::user();

        if (!$context->is_god && !$context->is_director && !$user->hasPermissionTo('ta_appr')) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $ta = TravelAllowance::findOrFail($id);
        $approvedAmount = $request->input('approved_amount', $ta->amount);
        $remarks = $request->input('remarks', $ta->remarks);

        $roleName = 'HR Management';
        if ($context->role_level === 'ceo') {
            $roleName = 'Super Admin';
        } elseif ($context->is_director) {
            $roleName = 'Director Management';
        } elseif ($context->is_god) {
            $roleName = 'HR Management'; 
        }

        $ta->update([
            'status' => 'active',
            'approver_id' => $context->is_god ? null : $user->id,
            'approver_role' => $roleName,
            'approved_amount' => $approvedAmount,
            'remarks' => $remarks
        ]);

        if ($ta->employee) {
            $ta->employee->notify(new SystemAlertNotification(
                "TA Request Approved / Updated",
                "Your TA was approved/updated for ₹{$approvedAmount}.",
                "/employee/travel-allowances",
                "fa-check-circle",
                "text-success"
            ));
        }

        return response()->json(['message' => 'TA request approved/updated successfully.']);
    }

    public function reject(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $user = Auth::user();

        if (!$context->is_god && !$context->is_director && !$user->hasPermissionTo('ta_rej')) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $ta = TravelAllowance::findOrFail($id);
        $remarks = $request->input('remarks', $ta->remarks);

        $roleName = 'HR Management';
        if ($context->role_level === 'ceo') {
            $roleName = 'Super Admin';
        } elseif ($context->is_director) {
            $roleName = 'Director Management';
        } elseif ($context->is_god) {
            $roleName = 'HR Management'; 
        }

        $ta->update([
            'status' => 'rejected',
            'approver_id' => $context->is_god ? null : $user->id,
            'approver_role' => $roleName,
            'remarks' => $remarks
        ]);

        if ($ta->employee) {
            $ta->employee->notify(new SystemAlertNotification(
                "TA Request Rejected",
                "Your TA request was rejected.",
                "/employee/travel-allowances",
                "fa-times-circle",
                "text-danger"
            ));
        }

        return response()->json(['message' => 'TA request rejected successfully.']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        TravelAllowance::whereIn('id', $request->ids)->delete();
        return response()->json(['message' => 'Records deleted.']);
    }

    public function destroy($id)
    {
        TravelAllowance::findOrFail($id)->delete();
        return response()->json(['message' => 'Record deleted.']);
    }

    public function updateRemarks(Request $request, $id)
    {
        $ta = TravelAllowance::findOrFail($id);
        $ta->update(['remarks' => $request->remarks]);
        return response()->json(['message' => 'Remarks saved.', 'remarks' => $ta->remarks]);
    }

    public function printPreview($id)
    {
        $ta = TravelAllowance::with(['company', 'branch', 'employee', 'approver'])->findOrFail($id);
        return view('admin.travel_allowances.print', ['ta' => $ta, 'company' => $ta->company, 'branch' => $ta->branch]);
    }

    public function show($id)
    {
        $ta = TravelAllowance::with(['company', 'branch', 'employee', 'approver'])->findOrFail($id);
        $html = view('admin.travel_allowances.view_partial', ['ta' => $ta, 'company' => $ta->company, 'branch' => $ta->branch])->render();
        return response()->json(['html' => $html]);
    }


    public function searchFilters(Request $request)
    {
        $type = $request->type;
        $q = $request->q;
        
        if (strlen($q) < 3) return response()->json([]);

        $data = [];

        if ($type === 'company') {
            $data = \App\Models\Company::where('company_name', 'LIKE', "%{$q}%")
                ->select('id', 'company_name as text')->limit(15)->get();
                
        } elseif ($type === 'branch') {
            $query = \App\Models\Branch::where('branch_name', 'LIKE', "%{$q}%");
            if ($request->company_id) $query->where('company_id', $request->company_id);
            
            $branches = $query->select('id', 'branch_name as text')->limit(15)->get()->toArray();
            
            if (stripos('head office', $q) !== false || stripos('ho', $q) !== false) {
                array_unshift($branches, ['id' => 'HO', 'text' => 'Head Office']);
            }
            $data = $branches;
            
        } elseif ($type === 'department') {
            $query = \App\Models\Department::where('department_name', 'LIKE', "%{$q}%");
            
            if ($request->company_id) {
                $query->where(function ($q2) use ($request) {
                    $q2->whereJsonContains('company_ids', (string)$request->company_id)
                       ->orWhereJsonContains('company_ids', 'all');
                });
            }
            
            if ($request->branch_id) {
                $query->where(function ($q2) use ($request) {
                    $branchVal = (string)$request->branch_id;
                    $q2->whereJsonContains('branch_ids', $branchVal)
                       ->orWhereJsonContains('branch_ids', 'all')
                       ->orWhereNull('branch_ids'); 
                });
            } else {
                $query->where(function ($q2) {
                    $q2->whereJsonContains('branch_ids', 'all')
                       ->orWhereNull('branch_ids');
                });
            }
            
            $data = $query->select('id', 'department_name as text')->limit(15)->get();
            
        } elseif ($type === 'designation') {
            $query = \App\Models\Designation::where('designation_name', 'LIKE', "%{$q}%");
            if ($request->department_id) $query->where('department_id', $request->department_id);
            $data = $query->select('id', 'designation_name as text')->limit(15)->get();
            
        } elseif ($type === 'employee') {
            $query = \App\Models\Employee::where(function($sq) use ($q) {
                $sq->where('full_name', 'LIKE', "%{$q}%")->orWhere('member_id', 'LIKE', "%{$q}%");
            });
            if ($request->company_id) $query->where('company_id', $request->company_id);
            
            if ($request->filled('branch_id')) {
                if ($request->branch_id === 'HO') {
                    $query->whereNull('branch_id');
                } else {
                    $query->where('branch_id', $request->branch_id);
                }
            }
            
            if ($request->department_id) $query->where('department_id', $request->department_id);
            if ($request->designation_id) $query->where('designation_id', $request->designation_id);
            
            $data = $query->select('id', \Illuminate\Support\Facades\DB::raw("CONCAT(full_name, ' (', member_id, ')') as text"))
                ->limit(15)->get();
        }

        return response()->json($data);
    }

     public function generateReport(Request $request)
    {
        $user = Auth::user();
        
        $query = TravelAllowance::with(['company', 'branch', 'employee.designation'])
                    ->orderBy('company_id', 'asc')
                    ->orderBy('branch_id', 'asc');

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

        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('designation_id')) $query->where('designation_id', $request->designation_id);
        if ($request->filled('employee_id')) $query->where('employee_id', $request->employee_id);

        if ($request->filled('month')) {
            $month = $request->input('month');
            $parts = explode('-', $month);
            if (count($parts) == 2) {
                $query->whereYear('ta_date', $parts[0])->whereMonth('ta_date', $parts[1]);
            }
        }

        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $emailStr = strtolower($user->email ?? '');
        $isGodMode = in_array($emailStr, $developerEmails);

        $isExecutive = !empty($user->designation_name) && (str_contains(strtolower($user->designation_name), 'ceo') || str_contains(strtolower($user->designation_name), 'director'));
        $canApproveReject = method_exists($user, 'hasPermissionTo') && ($user->hasPermissionTo('ta_appr') || $user->hasPermissionTo('ta_rej'));

        if (!$isGodMode) {
            if ($isExecutive || $canApproveReject) {
                if ($user->company_id && !$request->filled('company_id')) {
                    $query->where('company_id', $user->company_id);
                }
            } else {
                return response()->json(['message' => 'Unauthorized to view this report.'], 403);
            }
        }

        $records = $query->get();
        $reportData = [];

        foreach ($records as $ta) {
            $compName = $ta->company->company_name ?? 'N/A';
            $branchName = $ta->branch->branch_location ?? ($ta->branch->branch_name ?? 'Head Office');
            $empId = $ta->employee_id;
            
            if (!isset($reportData[$compName])) {
                $reportData[$compName] = [];
            }
            if (!isset($reportData[$compName][$branchName])) {
                $reportData[$compName][$branchName] = [];
            }
            if (!isset($reportData[$compName][$branchName][$empId])) {
                $reportData[$compName][$branchName][$empId] = [
                    'employee_name' => $ta->employee->full_name ?? 'N/A',
                    'designation' => $ta->employee->designation->designation_name ?? 'N/A',
                    'member_id' => $ta->employee->member_id ?? 'N/A',
                    'requests' => []
                ];
            }

            $reportData[$compName][$branchName][$empId]['requests'][] = [
                'id' => $ta->id,
                'amount' => $ta->amount,
                'approved_amount' => $ta->status === 'active' ? $ta->approved_amount : 0,
                'status' => $ta->status
            ];
        }

        return response()->json(['data' => $reportData]);
    }
}