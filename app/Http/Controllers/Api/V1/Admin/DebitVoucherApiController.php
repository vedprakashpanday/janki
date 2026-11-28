<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DebitVoucher;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use App\Models\Company; 
use App\Models\Branch;

class DebitVoucherApiController extends Controller
{
    private function isExecutiveAccess($user)
    {
        if (!$user) return false;

        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (in_array($user->email ?? '', $developerEmails)) return true;

        if (method_exists($user, 'hasRole')) {
            try {
                if ($user->hasRole(['CEO', 'Director', 'Super Admin'])) return true;
            } catch (\Exception $e) {
                return false;
            }
        }
        return false;
    }

    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            
            $query = DebitVoucher::query();

            $permissions = [];
            if (method_exists($user, 'getAllPermissions')) {
                $permissions = $user->getAllPermissions()->pluck('name')->toArray();
            }

            $isExecutive = $this->isExecutiveAccess($user);
            
            $canRestore = in_array('dv_restore', $permissions) || in_array('dv_dir_restore', $permissions);

            if ($isExecutive || $canRestore) {
                $query->withTrashed();
            }

            if (!$isExecutive) {
                $memberId = $user->member_id ?? (string)$user->id;
                $query->where(function ($q) use ($memberId) {
                    $q->where('approved_by', $memberId)
                      ->orWhere('emp_id', $memberId);
                });
            }

            if ($request->input('source') === 'index') {
                $query->whereDate('created_at', date('Y-m-d'));
            }

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('voucher_date', [$request->start_date, $request->end_date]);
            }

            if ($request->has('search') && $request->input('search.value')) {
                $search = $request->input('search.value');
                $query->where(function ($q) use ($search) {
                    $q->where('dv_no', 'LIKE', "%{$search}%")
                      ->orWhere('head_of_account', 'LIKE', "%{$search}%");
                });
            }

            $totalData = DebitVoucher::count(); 
            $totalFiltered = $query->count();

            $vouchers = $query->offset($request->input('start', 0))
                ->limit($request->input('length', 10))
                ->orderBy('id', 'desc')
                ->get();

            $data = $vouchers->map(function ($v) {
                $ledgerName = DB::table('ledgers')->where('ledger_code', $v->head_of_account)->value('ledger_name');
                $displayLedger = $ledgerName ? $ledgerName : $v->head_of_account;

                return [
                    'id' => $v->id,
                    'dv_no' => $v->dv_no,
                    'voucher_date' => date('d-M-Y', strtotime($v->voucher_date)),
                    'head_of_account' => strtoupper($displayLedger),
                    'amount' => $v->amount,
                    'payment_mode' => strtoupper($v->payment_mode ?? 'CASH'),
                    'status' => ucfirst($v->status ?? 'pending'),
                    'deleted_at' => $v->deleted_at 
                ];
            });

            return response()->json([
                "draw" => intval($request->input('draw')),
                "recordsTotal" => $totalData,
                "recordsFiltered" => $totalFiltered,
                "data" => $data
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'dv_no' => 'required',
            'voucher_date' => 'required|date',
            'head_of_account' => 'required',
            'company_id' => 'required',
            'authorized_signatory' => 'required'
        ]);

        DB::beginTransaction();

        try {
            $user = auth()->user();
            $data = $request->all();

            $salaryMonth = $data['salary_month'] ?? null;
            $salaryId = $data['salary_id'] ?? null;
            $salaryPaymentType = $data['salary_payment_type'] ?? 'full';
            
            $salaryMonth = $data['salary_month'] ?? null;
            $salaryId = $data['salary_id'] ?? null;
            $salaryPaymentType = $data['salary_payment_type'] ?? 'full';

            // Checkboxes ko properly 1/0 mein convert karein
            $data['is_employee_loan'] = !empty($data['is_employee_loan']) ? 1 : 0;
            $data['is_old_salary_entry'] = !empty($data['is_old_salary_entry']) ? 1 : 0;
            $data['is_member_loan'] = !empty($data['is_member_loan']) ? 1 : 0;
            $data['is_old_commission_entry'] = !empty($data['is_old_commission_entry']) ? 1 : 0;

            // Extra non-DB fields unset karein (salary_month ko rehne dein taaki DB mein save ho)
            unset($data['salary_id'], $data['salary_payment_type'], $data['account_type'], $data['salary_month_default']);

            if (isset($data['paid_to']) && preg_match('/-\s*(.*?)\s*\[/', $data['paid_to'], $match)) {
                $data['paid_to'] = trim($match[1]); 
            }

            if (isset($data['head_of_account']) && preg_match('/\((.*?)\)$/', $data['head_of_account'], $match)) {
                $data['head_of_account'] = trim($match[1]); 
            }

            if (isset($data['branch_id']) && in_array($data['branch_id'], ['HO', 'null', ''])) {
                $data['branch_id'] = null; 
                $data['branch_name'] = 'Head Office';
            } else if(isset($data['branch_id'])) {
                $branch = \App\Models\Branch::find($data['branch_id']);
                $data['branch_name'] = $branch ? $branch->branch_name : 'Unknown Branch';
            }

            $exists = DebitVoucher::where('dv_no', $data['dv_no'])
                ->where('company_id', $data['company_id'])
                ->where('branch_id', $data['branch_id'])
                ->exists();
                
            if ($exists) {
                return response()->json(['status' => 'error', 'message' => 'This DV No is already taken for this Branch!'], 422);
            }

            $data['emp_id'] = $user->member_id ?? (string)$user->id; 

            $status = 'pending';
            $approved_by = $request->approved_by ?? null; 
            
            $permissions = method_exists($user, 'getAllPermissions') ? $user->getAllPermissions()->pluck('name')->toArray() : [];

            if ($this->isExecutiveAccess($user) || in_array('dv_add_direct', $permissions) || in_array('dv_dir_add_direct', $permissions)) {
                $status = 'approved';
                if (!$approved_by) {
                    $approved_by = $user->member_id ?? (string)$user->id;
                }
            }

            $data['status'] = $status;
            $data['approved_by'] = $approved_by;

            if(empty($data['project_name'])) {
                $data['project_name'] = 'Janki Villa';
            }

            $voucher = DebitVoucher::create($data);

            // ==========================================================
            // 🔥 1. EMPLOYEE LOAN ISSUANCE (Har naye loan ki alag row - FIFO ke liye)
            // ==========================================================
            if ($voucher->is_employee_loan == 1 && $voucher->amount > 0) {
                $memberId = $voucher->paid_to;

                $lastLoan = \App\Models\EmployeeLoan::orderBy('id', 'desc')->first();
                $nextLoanNum = 1;
                if ($lastLoan && preg_match('/ABDPL-Adv\/(\d+)/', $lastLoan->loan_code, $matches)) {
                    $nextLoanNum = intval($matches[1]) + 1;
                }
                $loanCode = 'ABDPL-Adv/' . str_pad($nextLoanNum, 3, '0', STR_PAD_LEFT);

                \App\Models\EmployeeLoan::create([
                    'company_id'       => $voucher->company_id,
                    'branch_id'        => $voucher->branch_id,
                    'loan_code'        => $loanCode,
                    'employee_id'      => $memberId,
                    'debit_voucher_id' => $voucher->id,
                    'total_amount'     => $voucher->amount,
                    'paid_amount'      => 0,
                    'remaining_amount' => $voucher->amount,
                    'status'           => 'active',
                ]);
            }

            // ==========================================================
            // 🔥 2. EMPLOYEE SALARY DEDUCTION - OLD ENTRY (FIFO LOGIC)
            // ==========================================================
            if ($voucher->is_old_salary_entry == 1 && !empty($voucher->salary_cut_amount) && $voucher->salary_cut_amount > 0) {
                $memberId = $voucher->paid_to;
                $amountToDeduct = (float) $voucher->salary_cut_amount;

                // Sabse purane active loans pehle uthao (FIFO)
                $activeLoans = \App\Models\EmployeeLoan::where('employee_id', $memberId)
                    ->where('status', 'active')
                    ->where('remaining_amount', '>', 0)
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                foreach ($activeLoans as $loan) {
                    if ($amountToDeduct <= 0) break;

                    $deductNow = min($amountToDeduct, (float) $loan->remaining_amount);

                    $loan->paid_amount += $deductNow;
                    $loan->remaining_amount -= $deductNow;

                    if ($loan->remaining_amount <= 0) {
                        $loan->remaining_amount = 0;
                        $loan->status = 'settled';
                    }
                    $loan->save();

                    \App\Models\EmployeeLoanRepayment::create([
                        'employee_loan_id' => $loan->id,
                        'salary_id'        => null,
                        'salary_month'     => $salaryMonth ?? date('Y-m', strtotime($voucher->voucher_date)),
                        'deduction_date'   => $voucher->voucher_date,
                        'amount_deducted'  => $deductNow,
                    ]);

                    $amountToDeduct -= $deductNow;
                }
            }

            // ==========================================================
            // 3. DEFAULT SALARY SYSTEM (Jab Old Entry OFF ho)
            // ==========================================================
            if ($voucher->is_old_salary_entry == 0 && !empty($salaryId) && !empty($salaryMonth)) {
                $memberId = $voucher->paid_to; 
                $employee = \App\Models\Employee::where('member_id', $memberId)->first();

                if ($employee) {
                    $salary = \App\Models\Salary::find($salaryId);
                    if ($salary) {
                        $newPaidAmount = ($salary->paid_amount ?? 0) + $voucher->amount;
                        $newLeftAmount = $salary->net_payable_salary - $newPaidAmount;
                        
                        $salaryStatus = ($newLeftAmount > 0) ? 'pending' : 'paid';

                        $newSalary = $salary->replicate();
                        $newSalary->dv_no = $voucher->dv_no;
                        $newSalary->salary_payment_type = $salaryPaymentType;
                        $newSalary->paid_amount = $newPaidAmount;
                        $newSalary->left_amount = $newLeftAmount;
                        $newSalary->status = $salaryStatus;
                        
                        $newSalary->save();
                        $salary->update(['status' => 'archived']); 
                    }
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Voucher Created & Synced Successfully!']);
            
        } catch (\Exception $e) {
            DB::rollBack(); 
            return response()->json(['status' => 'error', 'message' => 'System Error: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $voucher = DebitVoucher::with(['company', 'branch'])->find($id);
        if (!$voucher) return response()->json(['status' => 'error', 'message' => 'Not found'], 404);

        $user = auth()->user();
        if (!$this->isExecutiveAccess($user)) {
            if ($voucher->branch_id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Access.'], 403);
            }
        }
        return response()->json(['status' => 'success', 'data' => $voucher]);
    }

    public function update(Request $request, $id)
    {
        $voucher = DebitVoucher::find($id);
        $user = auth()->user();
        $data = $request->all();

        $salaryMonth = $data['salary_month'] ?? null;
        $salaryId = $data['salary_id'] ?? null;
        $salaryPaymentType = $data['salary_payment_type'] ?? 'full';
        
        // 🔥 BUG FIX: Removed account_type from payload so DB doesn't crash
      unset($data['salary_month'], $data['salary_id'], $data['salary_payment_type'], $data['account_type'], $data['salary_month_default']);

        if (isset($data['paid_to']) && preg_match('/-\s*(.*?)\s*\[/', $data['paid_to'], $match)) {
            $data['paid_to'] = trim($match[1]);
        }

        if (isset($data['head_of_account']) && preg_match('/\((.*?)\)$/', $data['head_of_account'], $match)) {
            $data['head_of_account'] = trim($match[1]); 
        }

        if (!$this->isExecutiveAccess($user)) {
            if ($voucher->branch_id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Access.'], 403);
            }
            
            $memberId = $user->member_id ?? (string)$user->id;
            if ($voucher->status === 'approved' && $voucher->approved_by !== $memberId && $voucher->authorized_signatory !== $memberId) {
                return response()->json(['status' => 'error', 'message' => 'Cannot edit an Approved Voucher. Only the Approver or Authorized Signatory can modify it.'], 403);
            }
        }

        $request->validate([
            'dv_no' => 'required',
            'voucher_date' => 'required|date',
            'head_of_account' => 'required'
        ]);

        $exists = DebitVoucher::where('dv_no', $data['dv_no'])
            ->where('company_id', $data['company_id'] ?? $voucher->company_id)
            ->where('branch_id', $data['branch_id'] ?? $voucher->branch_id)
            ->where('id', '!=', $id) 
            ->exists();
            
        if ($exists) {
            return response()->json(['status' => 'error', 'message' => 'This DV No is already taken for this Branch!'], 422);
        }

        if (isset($data['branch_id']) && in_array($data['branch_id'], ['HO', 'null', ''])) {
            $data['branch_id'] = null; 
            $data['branch_name'] = 'Head Office';
        } else if (isset($data['branch_id'])) {
            $branch = DB::table('branches')->where('id', $data['branch_id'])->first();
            $data['branch_name'] = $branch ? $branch->branch_name : 'Unknown Branch';
        }
        
        $voucher->update($data);
        return response()->json(['status' => 'success', 'message' => 'Voucher Updated Successfully!']);
    }
  
    public function approve(Request $request, $id)
    {
        $voucher = DebitVoucher::findOrFail($id);
        $user = auth()->user();
        
        $voucher->update([
            'status' => 'approved',
            'approved_by' => $user->member_id ?? (string)$user->id,
            'checker_remarks' => $request->checker_remarks 
        ]);
        
        return response()->json(['status' => 'success', 'message' => 'Voucher Approved Successfully!']);
    }

    public function reject(Request $request, $id)
    {
        $voucher = DebitVoucher::findOrFail($id);
        
        $voucher->update([
            'status' => 'rejected',
            'checker_remarks' => $request->checker_remarks 
        ]);
        
        return response()->json(['status' => 'success', 'message' => 'Voucher Rejected!']);
    }

    public function cancel($id)
    {
        $voucher = DebitVoucher::findOrFail($id);
        $voucher->update(['status' => 'cancelled']);
        return response()->json(['status' => 'success', 'message' => 'Voucher Cancelled!']);
    }

    public function restore($id)
    {
        $voucher = DebitVoucher::withTrashed()->findOrFail($id);
        $voucher->restore(); 
        return response()->json(['status' => 'success', 'message' => 'Voucher Restored Successfully!']);
    }

    public function destroy($id)
    {
        $voucher = DebitVoucher::findOrFail($id);
        $voucher->delete(); 
        return response()->json(['status' => 'success', 'message' => 'Voucher Moved to Trash (Soft Deleted)']);
    }
   
    public function getAuthorizedSignatories(Request $request)
    {
        try {
            $signatories = \App\Models\SuperAdmin::all();
            $data = $signatories->map(function ($admin) {
                return [
                    'id' => $admin->ceo_id, 
                    'name' => ($admin->full_name ?? $admin->name) . ' (' . $admin->ceo_id . ')'
                ];
            });
            return response()->json(['status' => 'success', 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function getMemberBankDetails(Request $request)
    {
        $bank = DB::table('tbl_bank_details')->where('member_id', $request->member_id)->first();
        if ($bank) return response()->json(['status' => 'success', 'data' => (array)$bank]);
        return response()->json(['status' => 'error', 'message' => 'Bank details not found']);
    }

    public function searchCompanies(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json(['data' => []]);
        $companies = \App\Models\Company::where('company_name', 'LIKE', "%{$request->q}%")->limit(15)->get(['id', 'company_name']);
        return response()->json(['data' => $companies]);
    }

    // 🔥 BUG FIX: Branch dropdown search length restriction removed for auto-fetching
    public function searchBranches(Request $request)
    {
        if (!$request->company_id) return response()->json(['data' => []]);
        
        $query = \App\Models\Branch::where('company_id', $request->company_id)
            ->where('branch_status', 'active');
            
        if ($request->filled('q')) {
            $query->where('branch_name', 'LIKE', "%{$request->q}%");
        }
        
        $branches = $query->limit(15)->get(['id', 'branch_name', 'branch_id']);
        return response()->json(['data' => $branches]);
    }

    public function searchLedgers(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json(['data' => []]);

        $user = auth()->user();
        
        $query = \Illuminate\Support\Facades\DB::table('ledgers')->where('status', 'Active')
            ->where(function($q) use ($request) {
                $q->where('ledger_name', 'LIKE', "%{$request->q}%")
                  ->orWhere('ledger_code', 'LIKE', "%{$request->q}%");
            });
            
        $companyId = $request->filled('company_id') ? $request->company_id : ($user->company_id ?? 1);

        $query->where(function($q) use ($companyId) {
            $q->whereNull('company_id')
              ->orWhere('company_id', $companyId);
        });
            
        return response()->json(['data' => $query->limit(15)->get()]);
    }

    // 🔥 NAYA API: Parent Ledger Code se uske saare child ledgers fetch karega
    public function getChildLedgers(Request $request)
    {
        $parentCode = $request->parent_code;
        if (!$parentCode) {
            return response()->json(['status' => 'error', 'data' => []]);
        }

        // Parent Ledger find karein
        $parent = DB::table('ledgers')->where('ledger_code', $parentCode)->first();
        if (!$parent) {
            return response()->json(['status' => 'error', 'data' => []]);
        }

        // Uske under ke active child ledgers fetch karein
        $children = DB::table('tbl_ledgers')
            ->where('head_of_account_id', $parent->id)
            ->where('status', 'active')
            ->orderBy('ledger_name', 'asc')
            ->get(['id', 'ledger_name', 'ledger_code']);

        return response()->json(['status' => 'success', 'data' => $children]);
    }



    public function searchPaidTo(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json(['data' => []]);
        $q = $request->q;
        
        $members = \Illuminate\Support\Facades\DB::table('members')
        ->select('member_id as id', 'member_name as name',
         \Illuminate\Support\Facades\DB::raw("'member' as type"))
         ->where('member_name', 'LIKE', "%{$q}%");

        $vendors = \Illuminate\Support\Facades\DB::table('vendors')->select('vendor_id as id', 'full_name as name', \Illuminate\Support\Facades\DB::raw("'vendor' as type"))->where('full_name', 'LIKE', "%{$q}%");

        $employees = \Illuminate\Support\Facades\DB::table('adm_regist')
        ->select('member_id as id', 'full_name as name',
         \Illuminate\Support\Facades\DB::raw("'employee' as type"))
         ->where('full_name', 'LIKE', "%{$q}%");

        $landowners = \Illuminate\Support\Facades\DB::table('landowners')
        ->select('land_owner_id as id', 'land_owner_name as name',
         \Illuminate\Support\Facades\DB::raw("'landowner' as type"))
         ->where('land_owner_name', 'LIKE', "%{$q}%");
        
        $results = $members->union($vendors)->union($employees)->union($landowners)->limit(20)->get();
        return response()->json(['data' => $results]);
    }

    public function checkDvNo(Request $request)
    {
        $query = DebitVoucher::where('dv_no', $request->dv_no)
                             ->where('company_id', $request->company_id);

        if (in_array($request->branch_id, ['HO', 'null', '', null], true)) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('exclude_id')) {
            $query->where('id', '!=', $request->exclude_id);
        }

        return response()->json(['exists' => $query->exists()]);
    }

    public function getNextDvNo(Request $request)
    {
        $query = DB::table('debit_vouchers');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if (in_array($request->branch_id, ['HO', 'null', '', null], true)) {
            $query->whereNull('branch_id');
        } else if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $maxDv = $query->select(DB::raw('MAX(CAST(dv_no AS UNSIGNED)) as max_dv'))->first();
        
        return response()->json([
            'next_dv' => ($maxDv && $maxDv->max_dv) ? $maxDv->max_dv + 1 : 1
        ]);
    }
  
    public function getSenderBankDetails(Request $request)
    {
        $q = $request->q;
        
        $query = DB::table('tbl_bank_details')
                   ->where('member_id', 'LIKE', 'CEO-%');

        if (!empty($q)) {
            $query->where(function($subQuery) use ($q) {
                $subQuery->where('member_id', 'LIKE', "%{$q}%")
                         ->orWhere('bank_name', 'LIKE', "%{$q}%");
            });
        }

        $banks = $query->limit(10)->get();

        if ($banks->count() > 0) {
            return response()->json(['status' => 'success', 'data' => $banks->map(function ($b) {
                return [
                    'display_name' => $b->bank_name . " (" . $b->member_id . ")", 
                    'bank_name' => $b->bank_name
                ];
            })]);
        }
        
        return response()->json(['status' => 'error', 'message' => 'No accounts found']);
    }

    public function getLandownerKhesra(Request $request)
    {
        try {
            $paidToRaw = $request->paid_to;
            $memberId = null;

            if (preg_match('/-\s*(.*?)\s*\[/', $paidToRaw, $match)) {
                $memberId = trim($match[1]);
            } else {
                $memberId = trim($paidToRaw);
            }

            $landowner = \App\Models\Landowner::where('land_owner_id', $memberId)->first();
            
            if ($landowner && $landowner->khesra_no) {
                $khesraData = is_array($landowner->khesra_no) ? $landowner->khesra_no : json_decode($landowner->khesra_no, true);
                return response()->json(['status' => 'success', 'data' => $khesraData]);
            }
            return response()->json(['status' => 'error', 'data' => []]);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // ==========================================
    // 🔥 GET EMPLOYEE LOAN STATS (For Loan Issuance / Salary Deduction)
    // ==========================================
    public function getEmployeeLoanStats(Request $request)
    {
        try {
            $paidToRaw = $request->q;
            $memberId = null;

            if (preg_match('/-\s*(.*?)\s*\[/', $paidToRaw, $match)) {
                $memberId = trim($match[1]);
            } else {
                $memberId = trim($paidToRaw);
            }

            if (!$memberId) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Employee Format']);
            }

            // Saare active loans ka total sum (FIFO ke liye accurate stats)
            $activeLoans = \App\Models\EmployeeLoan::where('employee_id', $memberId)
                            ->where('status', 'active')
                            ->get();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'has_active'       => $activeLoans->count() > 0,
                    'total_amount'     => (float) $activeLoans->sum('total_amount'),
                    'paid_amount'      => (float) $activeLoans->sum('paid_amount'),
                    'remaining_amount' => (float) $activeLoans->sum('remaining_amount'),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

}