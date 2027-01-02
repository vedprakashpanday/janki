<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DebitVoucher;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use App\Models\Company;
use App\Models\Branch;
use App\Services\MediaConverterService;
use Illuminate\Support\Facades\File;

class DebitVoucherApiController extends Controller
{
    private function isExecutiveAccess($user)
    {
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if (!$context) return false;

        // Admin / CEO / Developer / Privileged Employee (with DV admin power) -> Full Bypass
        if (
            $context->is_god ||
            $this->hasModuleAdminPower($context, 'dv') ||
            $this->hasModuleAdminPower($context, 'dv_dir')
        ) {
            return true;
        }

        return false;
    }


    /**
     * Strict Summary Visibility Guard:
     * Sirf Admin, CEO, Director, Full Admin access wale employee,
     * ya fir sirf Debit Voucher ('dv' / 'dv_dir') module ke privileged employee ko hi summary dikhegi.
     */
    private function canViewDvSummaries($user): bool
    {
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if (!$context) return false;

        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        if (
            !empty($context->is_god) ||
            !empty($context->is_director) ||
            in_array($roleLvl, ['admin', 'ceo', 'director', 'developer', 'super_admin'], true)
        ) {
            return true;
        }

        if (
            $this->hasModuleAdminPower($context, 'dv') ||
            $this->hasModuleAdminPower($context, 'dv_dir')
        ) {
            return true;
        }

        return false;
    }

    public function getSummaryPermission()
    {
        return response()->json([
            'status'           => 'success',
            'can_view_summary' => $this->canViewDvSummaries(auth()->user()),
        ]);
    }

    /**
     * Select2 AJAX Member Search for Vendor TDS Distribution (excludes already selected members)
     */
    public function searchTdsMembers(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $companyId = $request->input('company_id');
        $excludeRaw = $request->input('exclude_ids', []);

        if (is_string($excludeRaw)) {
            $excludeIds = array_values(array_filter(array_map('trim', explode(',', $excludeRaw))));
        } else {
            $excludeIds = array_values(array_filter(array_map('trim', (array) $excludeRaw)));
        }

        $query = DB::table('members')
            ->whereNull('deleted_at')
            ->select('member_id', 'member_name');

        if (!empty($companyId)) {
            $query->where('company_id', $companyId);
        }

        if (!empty($excludeIds)) {
            $query->whereNotIn('member_id', $excludeIds);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('member_name', 'LIKE', "%{$q}%")
                    ->orWhere('member_id', 'LIKE', "%{$q}%");
            });
        }

        $rows = $query->orderBy('member_name', 'asc')->limit(25)->get();

        $results = $rows->map(fn($m) => [
            'id'   => $m->member_id,
            'text' => strtoupper(trim((string) $m->member_name)) . ' (' . $m->member_id . ')',
        ])->values();

        return response()->json([
            'status'  => 'success',
            'results' => $results,
        ]);
    }

    /**
     * Build paid_tds_member JSON map:
     * { "MEMBER_ID": { "dv_no": "...", "tds_amount": 120.50 } }
     * Jab treated_as === 'member' ho to hamesha null return karega.
     */
    private function buildPaidTdsMemberJson(Request $request, string $treatedAs, string $dvNo): ?array
    {
        if (strtolower(trim($treatedAs)) === 'member') {
            return null;
        }

        $memberIds  = (array) $request->input('tds_member_ids', []);
        $tdsAmounts = (array) $request->input('tds_member_amounts', []);

        $result = [];
        foreach ($memberIds as $idx => $mId) {
            $cleanId = trim((string) $mId);
            $amt     = round((float) ($tdsAmounts[$idx] ?? 0), 2);
            if ($cleanId === '' || $amt <= 0) {
                continue;
            }
            if (!isset($result[$cleanId])) {
                $result[$cleanId] = [
                    'dv_no'      => (string) $dvNo,
                    'tds_amount' => $amt,
                ];
            }
        }

        return !empty($result) ? $result : null;
    }


    /**
     * 🔥 HISTORY MODALS ACCESS & SCOPING (HOA, Ledger, Paid To)
     * Returns false if unauthorized, otherwise applies company/branch scope on $query.
     */
    private function applyHistoryModalScope($query, $user): bool
    {
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if (!$context) return false;

        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        // 1. Admin / God / CEO / Developer -> All Companies
        if ($context->is_god || in_array($roleLvl, ['admin', 'ceo', 'developer'], true)) {
            return true;
        }

        // 2. Director -> Only Own Company
        if (!empty($context->is_director)) {
            if (!empty($context->company_id)) {
                $query->where('company_id', $context->company_id);
            }
            return true;
        }

        // 3. Privileged Employee
        $isPrivileged = !empty($context->is_privileged)
            || $this->hasModuleAdminPower($context, 'dv')
            || $this->hasModuleAdminPower($context, 'dv_dir');

        if ($isPrivileged) {
            $compId   = $context->company_id ?? ($user->company_id ?? null);
            $branchId = $context->branch_id ?? ($user->branch_id ?? null);
            $compCode = $compId
                ? strtoupper(trim((string) DB::table('companies')->where('id', $compId)->value('company_code')))
                : '';

            // ABDPL Head Office (no branch_id) -> Admin jaisa All Companies access
            if ($compCode === 'ABDPL' && empty($branchId)) {
                return true;
            }

            // Kisi aur company ya kisi branch ka privileged employee -> apni company + branch
            if (!empty($compId)) {
                $query->where('company_id', $compId);
            }
            if (!empty($branchId)) {
                $query->where('branch_id', $branchId);
            }
            return true;
        }

        // 4. Normal Employee -> Blocked
        return false;
    }

    /**
     * Multiple Proof Files ko temp path par move karke MediaConverterService se compress karega
     */
    private function uploadProofFiles(Request $request): array
    {
        if (!$request->hasFile('proofs')) {
            return [];
        }

        $converter = app(MediaConverterService::class);
        $tempDir = storage_path('app/temp_dv_proofs');

        if (!File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0775, true);
        }

        $savedPaths = [];
        $files = $request->file('proofs');
        if (!is_array($files)) {
            $files = [$files];
        }

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) continue;

            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $tempName = time() . '_' . uniqid() . '.' . $ext;

            $compressibleExts = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif', 'pdf'];

            if (in_array($ext, $compressibleExts, true)) {
                $file->move($tempDir, $tempName);
                $tempFullPath = $tempDir . DIRECTORY_SEPARATOR . $tempName;

                $compressedPath = $converter->convertFromPath(
                    $tempFullPath,
                    'uploads/debit_vouchers',
                    $originalName
                );

                if ($compressedPath) {
                    $savedPaths[] = $compressedPath;
                }
            } else {
                // DOCX, XLSX, CSV etc. direct save
                $destDir = public_path('uploads/debit_vouchers');
                if (!File::exists($destDir)) {
                    File::makeDirectory($destDir, 0775, true);
                }
                $file->move($destDir, $tempName);
                $savedPaths[] = 'uploads/debit_vouchers/' . $tempName;
            }
        }

        return $savedPaths;
    }


    private function applyVoucherScopeAndFilters($query, Request $request, $user, $context, bool $isExecutive): void
    {
        // 1. Role-based Read Scoping
        if (!$isExecutive) {
            if ($context && $context->is_director && !empty($context->company_id)) {
                $query->where('company_id', $context->company_id);
            } else {
                // Normal employee: sirf apna create kiya hua Debit Voucher dikhega
                $memberId = $user->member_id ?? (string) ($user->id ?? '');
                $query->where('emp_id', $memberId);
            }
        }

        // 2. Daily vs Directory Filter
        if ($request->input('source') === 'index' || $request->input('type') === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        // 3. Company Filter (Admin/Privileged ke liye; Director/CEO ka already locked hai)
        if ($isExecutive && $request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        // 4. Branch Filter (Admin, Privileged, Director, CEO sabke liye)
        if ($request->filled('branch_id')) {
            $bVal = (string) $request->branch_id;
            if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $bVal);
            }
        }

        // 5. Date Range Filter
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('voucher_date', [$request->start_date, $request->end_date]);
        }
    }

    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $context = $this->getGlobalContext();
            $isExecutive = $this->isExecutiveAccess($user);

            $permissions = method_exists($user, 'getAllPermissions')
                ? $user->getAllPermissions()->pluck('name')->toArray()
                : [];
            $canRestore = in_array('dv_restore', $permissions) || in_array('dv_dir_restore', $permissions);

            $query = DebitVoucher::query();
            if ($isExecutive || $canRestore) {
                $query->withTrashed();
            }

            $this->applyVoucherScopeAndFilters($query, $request, $user, $context, $isExecutive);

            // Scoped total before search
            $totalData = (clone $query)->count();

            if ($request->has('search') && $request->input('search.value')) {
                $search = $request->input('search.value');
                $query->where(function ($q) use ($search) {
                    $q->where('dv_no', 'LIKE', "%{$search}%")
                        ->orWhere('head_of_account', 'LIKE', "%{$search}%")
                        ->orWhere('paid_to', 'LIKE', "%{$search}%");
                });
            }

            $totalFiltered = $query->count();

            $start  = $request->input('start', 0);
            $length = $request->input('length', 10);
            if ($length != -1) {
                $query->offset($start)->limit($length);
            }

            $vouchers = $query->orderByRaw('CAST(dv_no AS UNSIGNED) DESC')->orderBy('id', 'desc')->get();

            $ledgerMap = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');

            // Child Ledgers (tbl_ledgers) batch fetch
            $childIds = $vouchers->pluck('tbl_ledger_id')->filter()->unique()->values()->toArray();
            $childLedgerMap = !empty($childIds)
                ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->get(['id', 'ledger_name', 'ledger_code'])->keyBy('id')
                : collect();

            // Paid To Names batch resolve -> "FULL NAME (ID)"
            $paidToIds = $vouchers->pluck('paid_to')->filter()->unique()->values()->toArray();
            $paidToNameMap = $this->resolvePaidToDisplayMap($paidToIds);

            $data = $vouchers->map(function ($v) use ($ledgerMap, $childLedgerMap, $paidToNameMap) {
                $displayLedger = $ledgerMap[$v->head_of_account] ?? $v->head_of_account;
                $child = $v->tbl_ledger_id ? ($childLedgerMap[$v->tbl_ledger_id] ?? null) : null;
                $rawPaidTo = trim((string) ($v->paid_to ?? ''));
                $paidToDisplay = $rawPaidTo !== '' ? ($paidToNameMap[$rawPaidTo] ?? $rawPaidTo) : 'N/A';

                return [
                    'id'                => $v->id,
                    'dv_no'             => $v->dv_no,
                    'voucher_date'      => date('d-M-Y', strtotime($v->voucher_date)),
                    'head_of_account'   => strtoupper((string) $displayLedger),
                    'child_ledger_name' => $child ? strtoupper((string) $child->ledger_name) : '',
                    'tbl_ledger_id'     => $v->tbl_ledger_id,
                    'child_ledger_code' => $child ? strtoupper((string) $child->ledger_code) : '',
                    'paid_to'           => $rawPaidTo ?: 'N/A',
                    'paid_to_display'   => $paidToDisplay,
                    'amount'            => $v->amount,
                    'payment_mode'      => strtoupper($v->payment_mode ?? 'CASH'),
                    'status'            => ucfirst($v->status ?? 'pending'),
                    'deleted_at'        => $v->deleted_at,
                ];
            });

            return response()->json([
                "draw"             => intval($request->input('draw')),
                "recordsTotal"     => $totalData,
                "recordsFiltered"  => $totalFiltered,
                "can_view_summary" => $this->canViewDvSummaries($user),
                "data"             => $data,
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
            $paidToRaw = (string) ($data['paid_to'] ?? '');
            $treatedAs = strtolower(trim((string) ($data['treated_as'] ?? '')));
            if ($treatedAs === '' && preg_match('/\[(.*?)\]/', $paidToRaw, $tagMatch)) {
                $treatedAs = strtolower(trim($tagMatch[1]));
            }
            $data['treated_as'] = $treatedAs ?: null;
            $vendorNewBillAmount = (float) ($data['vendor_new_bill_amount'] ?? 0);


            $salaryMonth = $data['salary_month'] ?? null;
            $salaryId = $data['salary_id'] ?? null;
            $salaryPaymentType = $data['salary_payment_type'] ?? 'full';

            $salaryMonth = $data['salary_month'] ?? null;
            $salaryId = $data['salary_id'] ?? null;
            $salaryPaymentType = $data['salary_payment_type'] ?? 'full';

            $empMode = strtolower(trim((string) ($data['employee_payment_mode'] ?? '')));

            $empNewIncentiveAmt = (float) ($data['employee_new_incentive_amount'] ?? 0);
            $empIncentiveTypeId = !empty($data['employee_incentive_type_id']) ? (int) $data['employee_incentive_type_id'] : 1;
            $empSalIncentiveAmt = (float) ($data['employee_salary_incentive_amount'] ?? 0);

            // Checkboxes ko properly 1/0 mein convert karein (Selection-based mode + legacy toggle dono support)
            $data['is_employee_loan'] = ($empMode === 'advance' || !empty($data['is_employee_loan'])) ? 1 : 0;
            $data['is_old_salary_entry'] = !empty($data['is_old_salary_entry']) ? 1 : 0;
            $data['is_member_loan'] = !empty($data['is_member_loan']) ? 1 : 0;
            $data['is_old_commission_entry'] = !empty($data['is_old_commission_entry']) ? 1 : 0;


            $data['paid_tds_member'] = $this->buildPaidTdsMemberJson(
                $request,
                (string) ($data['treated_as'] ?? ''),
                (string) ($data['dv_no'] ?? '')
            );

            if (!empty($data['has_refund_penalty'])) {
                $data['penalty_percent'] = ($request->filled('penalty_percent') && (float) $request->input('penalty_percent') >= 0)
                    ? round((float) $request->input('penalty_percent'), 2)
                    : null;
                $data['penalty_amount'] = ($request->filled('penalty_amount') && (float) $request->input('penalty_amount') >= 0)
                    ? round((float) $request->input('penalty_amount'), 2)
                    : null;
            } else {
                $data['penalty_percent'] = null;
                $data['penalty_amount']  = null;
            }

            unset($data['salary_id'], $data['salary_payment_type'], $data['account_type'], $data['salary_month_default'], $data['proofs'], $data['agent_landowner_select'], $data['land_payment_mode'], $data['vendor_new_bill_amount'], $data['member_payment_mode'], $data['member_payment_mode_ui'], $data['member_advance_cut'], $data['employee_payment_mode'], $data['employee_payment_mode_ui'], $data['employee_new_incentive_amount'], $data['employee_incentive_type_id'], $data['employee_salary_incentive_amount'], $data['tds_member_ids'], $data['tds_member_amounts'], $data['paid_tds_member_submitted'], $data['has_refund_penalty'], $data['refund_penalty_submitted']);

            if (isset($data['paid_to']) && preg_match('/-\s*(.*?)\s*\[/', $data['paid_to'], $match)) {
                $data['paid_to'] = trim($match[1]);
            }

            if (isset($data['head_of_account']) && preg_match('/\(([^()]+)\)$/', $data['head_of_account'], $match)) {
                $data['head_of_account'] = trim($match[1]);
            }

            if (isset($data['branch_id']) && in_array($data['branch_id'], ['HO', 'null', ''])) {
                $data['branch_id'] = null;
                $data['branch_name'] = 'Head Office';
            } else if (isset($data['branch_id'])) {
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
                    $approved_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string)$user->id;
                }
            }


            $data['status'] = $status;
            $data['approved_by'] = $approved_by;

            if (empty($data['project_name'])) {
                $data['project_name'] = 'Janki Villa';
            }

            // Proof files compress & save (Optional)
            $uploadedProofs = $this->uploadProofFiles($request);
            if (!empty($uploadedProofs)) {
                $data['proof_paths'] = $uploadedProofs;
            }

            $voucher = DebitVoucher::create($data);
            $this->handleMemberPaymentOnStore($request, $voucher);

            // ==========================================================
            // 🔥 1. EMPLOYEE LOAN ISSUANCE (Har naye loan ki alag row - FIFO ke liye)
            // ==========================================================
            if ($voucher->is_employee_loan == 1 && $voucher->amount > 0) {
                $memberId = $voucher->paid_to;

                $lastLoan = \App\Models\EmployeeLoan::withoutGlobalScope('tenant_company_scope')->orderBy('id', 'desc')->first();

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
            // 🔥 2. EMPLOYEE OLD / MANUAL SALARY -> SALARIES TABLE + LOAN FIFO SYNC
            // ==========================================================
            if ($voucher->is_old_salary_entry == 1) {
                $memberId       = $voucher->paid_to;
                $salMonth       = $salaryMonth ?: date('Y-m', strtotime($voucher->voucher_date));
                $payableSalary  = (float) ($voucher->payable_salary ?? 0);
                $cutAmount      = (float) ($voucher->salary_cut_amount ?? 0);
                $incIncluded    = (float) ($empSalIncentiveAmt ?? 0);
                $paidNow        = (float) ($voucher->amount ?? 0);

                // A. Salaries Table me Entry / Part-Payment Sync (Attendance = 0)
                $createdSalaryId = null;
                $employee = \App\Models\Employee::where('member_id', $memberId)->first();

                if ($employee) {
                    $actualSal  = $payableSalary > 0 ? $payableSalary : ($paidNow + $cutAmount);
                    $baseSal    = ((float) ($employee->current_salary ?? 0) > 0) ? (float) $employee->current_salary : $actualSal;
                    $netPayable = max(0, ($actualSal + $incIncluded) - $cutAmount);

                    $existingSalary = \App\Models\Salary::where('employee_id', $employee->id)
                        ->where('salary_month', $salMonth)
                        ->first();

                    if ($existingSalary) {
                        // Same month ka part-payment ya second DV aaye toh add karo
                        $newPaid = round((float) $existingSalary->paid_amount + $paidNow, 2);
                        $newLoan = round((float) $existingSalary->loan_deduction + $cutAmount, 2);
                        $newInc  = round((float) $existingSalary->incentive_added + $incIncluded, 2);
                        $newNet  = (float) $existingSalary->net_payable_salary > 0 ? (float) $existingSalary->net_payable_salary : $netPayable;
                        $newLeft = round(max(0, $newNet - $newPaid), 2);

                        $dvList = array_filter(array_map('trim', explode(',', (string) $existingSalary->dv_no)));
                        if (!in_array((string) $voucher->dv_no, $dvList, true)) {
                            $dvList[] = (string) $voucher->dv_no;
                        }

                        $existingSalary->update([
                            'incentive_added'     => $newInc,
                            'loan_deduction'      => $newLoan,
                            'paid_amount'         => $newPaid,
                            'left_amount'         => $newLeft,
                            'salary_payment_type' => ($newPaid <= 0) ? 'none' : (($newLeft <= 0) ? 'full' : 'part'),
                            'dv_no'               => implode(', ', $dvList),
                            'status'              => ($newLeft <= 0) ? 'paid' : 'active',
                        ]);
                        $createdSalaryId = $existingSalary->id;
                    } else {
                        $leftAmt = round(max(0, $netPayable - $paidNow), 2);
                        $salaryRecord = \App\Models\Salary::create([
                            'company_id'             => $voucher->company_id ?? $employee->company_id,
                            'branch_id'              => $voucher->branch_id ?? $employee->branch_id,
                            'department_id'          => $employee->department_id,
                            'designation_id'         => $employee->designation_id,
                            'employee_id'            => $employee->id,
                            'salary_month'           => $salMonth,
                            'base_salary'            => round($baseSal, 2),
                            'per_day_salary'         => round($baseSal / 30, 2),
                            'present_days'           => 0,
                            'absent_days'            => 0,
                            'half_days'              => 0,
                            'paid_leaves'            => 0,
                            'cl'                     => 0,
                            'short_leaves'           => 0,
                            'week_offs'              => 0,
                            'holidays'               => 0,
                            'extra_days'             => 0,
                            'reward_days'            => 0,
                            'total_payable_days'     => 0,
                            'actual_salary'          => round($actualSal, 2),
                            'travel_allowance_added' => 0,
                            'incentive_added'        => round($incIncluded, 2),
                            'site_visit_amount'      => 0,
                            'fine_deduction'         => 0,
                            'loan_deduction'         => round($cutAmount, 2),
                            'net_payable_salary'     => round($netPayable, 2),
                            'paid_amount'            => round($paidNow, 2),
                            'left_amount'            => $leftAmt,
                            'salary_payment_type'    => ($paidNow <= 0) ? 'none' : (($leftAmt <= 0) ? 'full' : 'part'),
                            'dv_no'                  => (string) $voucher->dv_no,
                            'status'                 => ($leftAmt <= 0) ? 'paid' : 'active',
                            'remarks'                => $voucher->narration ?: ('Old/Manual Salary via DV #' . $voucher->dv_no),
                            'created_by'             => is_numeric(auth()->id()) ? auth()->id() : null,
                            'approved_by'            => ($voucher->status === 'approved' && is_numeric(auth()->id())) ? auth()->id() : null,
                        ]);
                        $createdSalaryId = $salaryRecord->id;
                    }
                }

                // B. FIFO Loan Deduction (Linked with $createdSalaryId)
                if ($cutAmount > 0) {
                    $amountToDeduct = $cutAmount;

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

                        $repData = [
                            'employee_loan_id' => $loan->id,
                            'salary_id'        => $createdSalaryId,
                            'salary_month'     => $salMonth,
                            'deduction_date'   => $voucher->voucher_date,
                            'amount_deducted'  => $deductNow,
                        ];
                        if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'debit_voucher_id')) {
                            $repData['debit_voucher_id'] = $voucher->id;
                        }
                        if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'status')) {
                            $repData['status'] = 'active';
                        }
                        \App\Models\EmployeeLoanRepayment::create($repData);

                        $amountToDeduct -= $deductNow;
                    }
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

            // ==========================================================
            // 🔥 3B. EMPLOYEE INCENTIVE (Separate Incentive Mode OR Salary-Included Incentive)
            // ==========================================================
            if ($treatedAs === 'employee' && \Illuminate\Support\Facades\Schema::hasTable('incentives')) {
                $empMemberId = $voucher->paid_to;
                $empProfile  = \App\Models\Employee::where('member_id', $empMemberId)->first();

                // A. Separate Incentive Mode: Naya Incentive Entry (Optional, Vendor New Bill jaisa)
                if ($empMode === 'incentive' && $empNewIncentiveAmt > 0) {
                    \App\Models\Incentive::create([
                        'company_id'        => $voucher->company_id ?? ($empProfile->company_id ?? null),
                        'branch_id'         => $voucher->branch_id ?? ($empProfile->branch_id ?? null),
                        'department_id'     => $empProfile->department_id ?? null,
                        'designation_id'    => $empProfile->designation_id ?? null,
                        'emp_id'            => $empMemberId,
                        'incentive_type_id' => $empIncentiveTypeId,
                        'net_amount'        => $empNewIncentiveAmt,
                        'calc_type'         => 'amount',
                        'dist_type'         => 'each',
                        'value'             => $empNewIncentiveAmt,
                        'calculated_amount' => $empNewIncentiveAmt,
                        'dv_no'             => $voucher->dv_no,
                        'paid'              => 0,
                        'total_paid'        => 0,
                        'left'              => $empNewIncentiveAmt,
                        'total_left'        => $empNewIncentiveAmt,
                        'incentive_status'  => 'active',
                        'created_by'        => auth()->id(),
                    ]);
                }

                // B. FIFO Payment Deduction (Separate Incentive Mode me main DV amount, Salary Old Entry me included amount)
                $incentivePayAmount = 0.0;
                if ($empMode === 'incentive' && $voucher->amount > 0) {
                    $incentivePayAmount = (float) $voucher->amount;
                } elseif ($empMode === 'salary' && $voucher->is_old_salary_entry == 1 && $empSalIncentiveAmt > 0) {
                    $incentivePayAmount = $empSalIncentiveAmt;
                }

                if ($incentivePayAmount > 0) {
                    $pendingIncs = DB::table('incentives')
                        ->where('emp_id', $empMemberId)
                        ->whereNull('deleted_at')
                        ->whereIn('incentive_status', ['pending', 'active'])
                        ->where('left', '>', 0)
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($pendingIncs as $inc) {
                        if ($incentivePayAmount <= 0) break;

                        $payNow = min($incentivePayAmount, (float) $inc->left);
                        $newPaid = (float) $inc->paid + $payNow;
                        $newTotalPaid = (float) $inc->total_paid + $payNow;
                        $newLeft = max(0, (float) $inc->left - $payNow);
                        $newTotalLeft = max(0, (float) $inc->total_left - $payNow);

                        DB::table('incentives')->where('id', $inc->id)->update([
                            'dv_no'            => $voucher->dv_no,
                            'paid'             => $newPaid,
                            'total_paid'       => $newTotalPaid,
                            'left'             => $newLeft,
                            'total_left'       => $newTotalLeft,
                            'incentive_status' => ($newLeft <= 0) ? 'calculated' : 'active',
                            'updated_by'       => auth()->id(),
                            'updated_at'       => now(),
                        ]);

                        $incentivePayAmount -= $payNow;
                    }
                }
            }


            // ==========================================================
            // 🔥 4. LANDOWNER & AGENT KHESRA PAYMENT SYNC (Treated-As Based)
            // ==========================================================
            if (!empty($voucher->land_record_id) && $voucher->amount > 0 && in_array($treatedAs, ['landowner', 'agent'], true)) {
                $landRecord = DB::table('landowners')->where('id', $voucher->land_record_id)->first();

                if ($landRecord) {
                    if ($treatedAs === 'agent') {
                        $resolvedAgentId = $this->resolveAgentId($paidToRaw) ?: $voucher->paid_to;
                        \App\Models\AgentLandPayment::create([
                            'company_id'          => $voucher->company_id,
                            'branch_id'           => $voucher->branch_id,
                            'agent_id'            => $resolvedAgentId,
                            'landowner_record_id' => $landRecord->id,
                            'land_owner_id'       => $landRecord->land_owner_id,
                            'khesra_no'           => $voucher->khesra_no,
                            'debit_voucher_id'    => $voucher->id,
                            'amount_paid'         => $voucher->amount,
                            'payment_date'        => $voucher->voucher_date,
                            'status'              => 'active',
                        ]);
                    } elseif ($treatedAs === 'landowner') {
                        \App\Models\LandownerPayment::create([
                            'company_id'          => $voucher->company_id,
                            'branch_id'           => $voucher->branch_id,
                            'landowner_record_id' => $landRecord->id,
                            'land_owner_id'       => $landRecord->land_owner_id,
                            'land_id'             => $landRecord->land_id,
                            'khesra_no'           => $voucher->khesra_no,
                            'debit_voucher_id'    => $voucher->id,
                            'amount_paid'         => $voucher->amount,
                            'payment_date'        => $voucher->voucher_date,
                            'status'              => 'active',
                        ]);
                    }
                }
            }

            // ==========================================================
            // 🔥 5. VENDOR RUNNING BILLS & PARTIAL PAYMENT (FIFO LOGIC)
            // ==========================================================
            if ($treatedAs === 'vendor') {
                $vendorId = $this->resolveVendorId($paidToRaw) ?: $voucher->paid_to;

                // A. Agar naya bill amount dala gaya hai toh vendor_bills mein active entry banao
                if ($vendorNewBillAmount > 0) {
                    \App\Models\VendorBill::create([
                        'company_id'       => $voucher->company_id,
                        'branch_id'        => $voucher->branch_id,
                        'vendor_id'        => $vendorId,
                        'debit_voucher_id' => $voucher->id,
                        'bill_amount'      => $vendorNewBillAmount,
                        'paid_amount'      => 0,
                        'remaining_amount' => $vendorNewBillAmount,
                        'bill_date'        => $voucher->voucher_date,
                        'status'           => 'active',
                    ]);
                }

                // B. Main DV Amount ko sabse purane active bills se FIFO order mein deduct karo
                if ($voucher->amount > 0) {
                    $amountToPay = (float) $voucher->amount;

                    $activeBills = \App\Models\VendorBill::where('vendor_id', $vendorId)
                        ->where('status', 'active')
                        ->where('remaining_amount', '>', 0)
                        ->orderBy('bill_date', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($activeBills as $bill) {
                        if ($amountToPay <= 0) break;

                        $payNow = min($amountToPay, (float) $bill->remaining_amount);

                        $bill->paid_amount += $payNow;
                        $bill->remaining_amount -= $payNow;

                        if ($bill->remaining_amount <= 0) {
                            $bill->remaining_amount = 0;
                            $bill->status = 'settled';
                        }
                        $bill->save();

                        \App\Models\VendorPayment::create([
                            'vendor_bill_id'   => $bill->id,
                            'vendor_id'        => $vendorId,
                            'debit_voucher_id' => $voucher->id,
                            'amount_paid'      => $payNow,
                            'payment_date'     => $voucher->voucher_date,
                        ]);

                        $amountToPay -= $payNow;
                    }
                }
            }

            DB::commit();
            $this->dispatchBackupMail($voucher, 'Created');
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

        // 1. Parent Head of Account resolve karo (code, name, ya tbl_ledger_id se)
        $parentLedger = DB::table('ledgers')
            ->where('ledger_code', $voucher->head_of_account)
            ->orWhere('ledger_name', $voucher->head_of_account)
            ->first();

        if (!$parentLedger && !empty($voucher->tbl_ledger_id)) {
            $childRow = DB::table('tbl_ledgers')->where('id', $voucher->tbl_ledger_id)->first();
            if ($childRow && !empty($childRow->head_of_account_id)) {
                $parentLedger = DB::table('ledgers')->where('id', $childRow->head_of_account_id)->first();
            }
        }

        $headLabel = $parentLedger
            ? ($parentLedger->ledger_name . ' (' . $parentLedger->ledger_code . ')')
            : $voucher->head_of_account;

        // 2. Child Ledgers seedha yahin fetch kar lo (no extra AJAX needed in Edit Modal)
        $childLedgers = $parentLedger
            ? DB::table('tbl_ledgers')
            ->where('head_of_account_id', $parentLedger->id)
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->orderBy('ledger_name', 'asc')
            ->get(['id', 'ledger_name', 'ledger_code', 'description'])
            : collect();

        // 3. Paid To -> "NAME - ID [type]" format
        $rawPaidTo = trim((string) ($voucher->paid_to ?? ''));
        $paidToFormatted = $rawPaidTo;
        if ($rawPaidTo !== '' && !str_contains($rawPaidTo, '[')) {
            $displayMap = $this->resolvePaidToDisplayMap([$rawPaidTo]);
            $displayStr = $displayMap[$rawPaidTo] ?? $rawPaidTo;
            $tag = strtolower(trim((string) ($voucher->treated_as ?? '')));
            if ($tag === '') $tag = 'employee';

            if (preg_match('/^(.*?)\s*\(([^()]+)\)$/', $displayStr, $m)) {
                $paidToFormatted = trim($m[1]) . ' - ' . trim($m[2]) . ' [' . $tag . ']';
            } else {
                $paidToFormatted = $rawPaidTo . ' - ' . $rawPaidTo . ' [' . $tag . ']';
            }
        }

        $payload = $voucher->toArray();
        $payload['head_of_account_label'] = $headLabel;
        $payload['head_of_account_code']  = $parentLedger ? $parentLedger->ledger_code : $voucher->head_of_account;
        $payload['head_of_account_description'] = $parentLedger ? trim((string) ($parentLedger->description ?? '')) : '';
        $payload['child_ledgers']         = $childLedgers;
        $payload['paid_to_formatted']     = $paidToFormatted;

        // 4. Vendor New Bill Amount (agar is DV se naya bill bana tha)
        $vendorNewBill = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_bills')) {
            $vendorNewBill = (float) DB::table('vendor_bills')
                ->where('debit_voucher_id', $voucher->id)
                ->where('status', '!=', 'inactive')
                ->sum('bill_amount');
        }
        $payload['vendor_new_bill_amount'] = $vendorNewBill > 0 ? $vendorNewBill : '';

        // 5. Landowner / Agent ke liye saved land_owner_id & name
        $payload['land_owner_id'] = null;
        $payload['land_owner_name'] = null;
        if (!empty($voucher->land_record_id)) {
            $lr = DB::table('landowners')
                ->where('id', $voucher->land_record_id)
                ->select('land_owner_id', 'land_owner_name')
                ->first();
            if ($lr) {
                $payload['land_owner_id']   = $lr->land_owner_id;
                $payload['land_owner_name'] = $lr->land_owner_name;
            }
        }

        // 6. Member Payout Mode (commission | site_visit | tds)
        $payload['member_payment_mode'] = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
            $payload['member_payment_mode'] = DB::table('member_commission_payouts')
                ->where('debit_voucher_id', $voucher->id)
                ->value('payout_type');
        }

        // 7. Strict Summary Permission + Saved Vendor TDS Member Rows (Edit Modal ke liye)
        $payload['can_view_summary'] = $this->canViewDvSummaries($user);

        $tdsMemberRows = [];
        $rawTdsJson = $voucher->paid_tds_member ?? null;
        if (is_string($rawTdsJson)) {
            $rawTdsJson = json_decode($rawTdsJson, true);
        }
        if (is_array($rawTdsJson) && !empty($rawTdsJson)) {
            $mIds = array_keys($rawTdsJson);
            $nameMap = DB::table('members')
                ->whereIn('member_id', $mIds)
                ->pluck('member_name', 'member_id');

            foreach ($rawTdsJson as $mId => $info) {
                $mName = trim((string) ($nameMap[$mId] ?? ''));
                $tdsMemberRows[] = [
                    'member_id'   => (string) $mId,
                    'member_text' => ($mName !== '' ? strtoupper($mName) . " ({$mId})" : (string) $mId),
                    'dv_no'       => (string) ($info['dv_no'] ?? $voucher->dv_no),
                    'tds_amount'  => round((float) ($info['tds_amount'] ?? 0), 2),
                ];
            }
        }
        $payload['paid_tds_member_rows'] = $tdsMemberRows;

        return response()->json(['status' => 'success', 'data' => $payload]);
    }

    public function update(Request $request, $id)
    {
        $voucher = DebitVoucher::findOrFail($id);
        $user = auth()->user();
        $data = $request->all();

        $oldAmount   = (float) ($voucher->amount ?? 0);
        $oldCut      = (float) ($voucher->salary_cut_amount ?? 0);
        $oldSalMonth = $voucher->salary_month ?: date('Y-m', strtotime($voucher->voucher_date));
        $oldIsOldSal = (int) ($voucher->is_old_salary_entry ?? 0);
        $oldPaidTo   = (string) ($voucher->paid_to ?? '');
        $oldDvNo     = (string) ($voucher->dv_no ?? '');

        $paidToRaw = (string) ($data['paid_to'] ?? '');
        $treatedAs = strtolower(trim((string) ($data['treated_as'] ?? '')));
        if ($treatedAs === '' && preg_match('/\[(.*?)\]/', $paidToRaw, $tagMatch)) {
            $treatedAs = strtolower(trim($tagMatch[1]));
        }
        $data['treated_as'] = $treatedAs ?: $voucher->treated_as;

        $empMode = strtolower(trim((string) ($data['employee_payment_mode'] ?? '')));
        $data['is_employee_loan']    = ($empMode === 'advance' || !empty($data['is_employee_loan'])) ? 1 : 0;
        $data['is_old_salary_entry'] = !empty($data['is_old_salary_entry']) ? 1 : 0;

      if ($request->has('paid_tds_member_submitted')) {
            $data['paid_tds_member'] = $this->buildPaidTdsMemberJson(
                $request,
                (string) ($data['treated_as'] ?? ''),
                (string) ($data['dv_no'] ?? $voucher->dv_no)
            );
        }

        if ($request->has('refund_penalty_submitted')) {
            if (!empty($data['has_refund_penalty'])) {
                $data['penalty_percent'] = ($request->filled('penalty_percent') && (float) $request->input('penalty_percent') >= 0)
                    ? round((float) $request->input('penalty_percent'), 2)
                    : null;
                $data['penalty_amount'] = ($request->filled('penalty_amount') && (float) $request->input('penalty_amount') >= 0)
                    ? round((float) $request->input('penalty_amount'), 2)
                    : null;
            } else {
                $data['penalty_percent'] = null;
                $data['penalty_amount']  = null;
            }
        }

        unset(
            $data['salary_id'],
            $data['salary_payment_type'],
            $data['account_type'],
            $data['salary_month_default'],
            $data['proofs'],
            $data['_method'],
            $data['agent_landowner_select'],
            $data['land_payment_mode'],
            $data['vendor_new_bill_amount'],
            $data['member_payment_mode'],
            $data['member_payment_mode_ui'],
            $data['member_advance_cut'],
            $data['employee_payment_mode'],
            $data['employee_payment_mode_ui'],
            $data['employee_new_incentive_amount'],
            $data['employee_incentive_type_id'],
            $data['employee_salary_incentive_amount'],
            $data['tds_member_ids'],
            $data['tds_member_amounts'],
            $data['paid_tds_member_submitted'],
            $data['has_refund_penalty'],
            $data['refund_penalty_submitted']
        );

        if (isset($data['paid_to']) && preg_match('/-\s*(.*?)\s*\[/', $data['paid_to'], $match)) {
            $data['paid_to'] = trim($match[1]);
        }

        if (isset($data['head_of_account']) && preg_match('/\(([^()]+)\)$/', $data['head_of_account'], $match)) {
            $data['head_of_account'] = trim($match[1]);
        }

        // if (!$this->isExecutiveAccess($user)) {
        //     if ($voucher->branch_id != $user->branch_id) {
        //         return response()->json(['status' => 'error', 'message' => 'Unauthorized Access.'], 403);
        //     }

        //     $memberId = $user->member_id ?? (string)$user->id;
        //     if ($voucher->status === 'approved' && $voucher->approved_by !== $memberId && $voucher->authorized_signatory !== $memberId) {
        //         return response()->json(['status' => 'error', 'message' => 'Cannot edit an Approved Voucher. Only the Approver or Authorized Signatory can modify it.'], 403);
        //     }
        // }

        if (!$this->isExecutiveAccess($user)) {
            $permissions = method_exists($user, 'getAllPermissions')
                ? $user->getAllPermissions()->pluck('name')->toArray()
                : [];
            $hasEditPerm = in_array('dv_edit', $permissions) || in_array('dv_dir_edit', $permissions);

            if ($voucher->branch_id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Access.'], 403);
            }

            $memberId = $user->member_id ?? (string)$user->id;
            if (!$hasEditPerm && $voucher->status === 'approved' && $voucher->approved_by !== $memberId && $voucher->authorized_signatory !== $memberId) {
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

        $uploadedProofs = $this->uploadProofFiles($request);
        if (!empty($uploadedProofs)) {
            $existingProofs = is_array($voucher->proof_paths) ? $voucher->proof_paths : [];
            $data['proof_paths'] = array_values(array_merge($existingProofs, $uploadedProofs));
        }

        DB::beginTransaction();
        try {
            $voucher->update($data);

            // 🔥 Sync Member Commission / TDS Payout on DV Edit
            if (\Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
                $payout = DB::table('member_commission_payouts')
                    ->where('debit_voucher_id', $voucher->id)
                    ->first();

                if ($payout) {
                    $newAmt  = round((float) ($voucher->amount ?? 0), 2);
                    $newDate = $voucher->voucher_date ?: now()->toDateString();

                    if ($payout->payout_type === 'commission') {
                        $advCut     = round((float) ($payout->advance_cut ?? 0), 2);
                        $settled    = round($newAmt + $advCut, 2);
                        $tdsRule    = \App\Models\TdsSetting::getTdsRateForDate($newDate);
                        $tdsPct     = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);
                        $grossComm  = ($tdsPct > 0 && $tdsPct < 100 && $settled > 0)
                            ? round(($settled * 100) / (100 - $tdsPct), 2)
                            : $settled;
                        $tdsAmt     = round($grossComm - $settled, 2);

                        DB::table('member_commission_payouts')
                            ->where('id', $payout->id)
                            ->update([
                                'company_id'         => $voucher->company_id,
                                'branch_id'          => $voucher->branch_id,
                                'amount_paid'        => $newAmt,
                                'commission_settled' => $settled,
                                'tds_percent'        => $tdsPct,
                                'tds_amount'         => $tdsAmt,
                                'gross_commission'   => $grossComm,
                                'payout_date'        => $newDate,
                                'updated_at'         => now(),
                            ]);
                    } else {
                        // 'tds' ya 'site_visit' payout
                        DB::table('member_commission_payouts')
                            ->where('id', $payout->id)
                            ->update([
                                'company_id'         => $voucher->company_id,
                                'branch_id'          => $voucher->branch_id,
                                'amount_paid'        => $newAmt,
                                'commission_settled' => $newAmt,
                                'gross_commission'   => $newAmt,
                                'payout_date'        => $newDate,
                                'updated_at'         => now(),
                            ]);
                    }
                }
            }

            // 🔥 Sync Employee Advance/Loan on Edit (Update Existing OR Create New)
            if (\Illuminate\Support\Facades\Schema::hasTable('employee_loans')) {
                $empLoan = \App\Models\EmployeeLoan::where('debit_voucher_id', $voucher->id)->first();

                if ((int) $voucher->is_employee_loan === 1 && (float) $voucher->amount > 0) {
                    if ($empLoan) {
                        $empLoan->company_id       = $voucher->company_id;
                        $empLoan->branch_id        = $voucher->branch_id;
                        $empLoan->employee_id      = $voucher->paid_to;
                        $empLoan->total_amount     = (float) $voucher->amount;
                        $empLoan->remaining_amount = max(0, (float) $voucher->amount - (float) $empLoan->paid_amount);
                        $empLoan->status           = ($empLoan->remaining_amount <= 0) ? 'settled' : 'active';
                        $empLoan->save();
                    } else {
                        $lastLoan = \App\Models\EmployeeLoan::withoutGlobalScope('tenant_company_scope')->orderBy('id', 'desc')->first();

                        $nextLoanNum = 1;
                        if ($lastLoan && preg_match('/ABDPL-Adv\/(\d+)/', $lastLoan->loan_code, $matches)) {
                            $nextLoanNum = intval($matches[1]) + 1;
                        }
                        $loanCode = 'ABDPL-Adv/' . str_pad($nextLoanNum, 3, '0', STR_PAD_LEFT);

                        \App\Models\EmployeeLoan::create([
                            'company_id'       => $voucher->company_id,
                            'branch_id'        => $voucher->branch_id,
                            'loan_code'        => $loanCode,
                            'employee_id'      => $voucher->paid_to,
                            'debit_voucher_id' => $voucher->id,
                            'total_amount'     => (float) $voucher->amount,
                            'paid_amount'      => 0,
                            'remaining_amount' => (float) $voucher->amount,
                            'status'           => 'active',
                        ]);
                    }
                } elseif ($empLoan && (float) $empLoan->paid_amount <= 0) {
                    // Agar edit karke Advance/Loan se hata diya gaya aur koi repayment nahi hui hai
                    $empLoan->delete();
                }
            }

            // 🔥 Sync Old/Manual Salary + Loan Repayments on Edit
            if ($oldIsOldSal === 1 || (int) $voucher->is_old_salary_entry === 1) {
                $this->syncOldSalaryAndLoanOnUpdate($voucher, [
                    'old_amount'    => $oldAmount,
                    'old_cut'       => $oldCut,
                    'old_sal_month' => $oldSalMonth,
                    'old_is_old'    => $oldIsOldSal,
                    'old_paid_to'   => $oldPaidTo,
                    'old_dv_no'     => $oldDvNo,
                    'inc_included'  => (float) $request->input('employee_salary_incentive_amount', 0),
                ]);
            }

            // 🔥 Sync Member TDS Payment on Edit
            if (\Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
                $memMode = strtolower(trim((string) $request->input('member_payment_mode', '')));
                $tdsPayout = \App\Models\MemberCommissionPayout::where('debit_voucher_id', $voucher->id)
                    ->where('payout_type', 'tds')
                    ->first();

                if ($memMode === 'tds' && (float) $voucher->amount > 0) {
                    $service  = new \App\Services\MemberCommissionService();
                    $memberId = $service->extractMemberId((string) $voucher->paid_to);

                    if ($tdsPayout) {
                        $tdsPayout->update([
                            'company_id'  => $voucher->company_id,
                            'branch_id'   => $voucher->branch_id,
                            'member_id'   => $memberId ?: $voucher->paid_to,
                            'amount_paid' => (float) $voucher->amount,
                            'payout_date' => $voucher->voucher_date,
                            'status'      => 'active',
                        ]);
                    } else {
                        \App\Models\MemberCommissionPayout::create([
                            'debit_voucher_id'   => $voucher->id,
                            'company_id'         => $voucher->company_id,
                            'branch_id'          => $voucher->branch_id,
                            'member_id'          => $memberId ?: $voucher->paid_to,
                            'payout_type'        => 'tds',
                            'commission_settled' => 0,
                            'advance_cut'        => 0,
                            'amount_paid'        => (float) $voucher->amount,
                            'tds_percent'        => 0,
                            'tds_amount'         => 0,
                            'gross_commission'   => 0,
                            'payout_date'        => $voucher->voucher_date,
                            'status'             => 'active',
                        ]);
                    }
                } elseif ($tdsPayout && $memMode !== 'tds') {
                    $tdsPayout->delete();
                }
            }

            // 🔥 Sync Member Advance / Commission Payout TDS on Edit
            if (\Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
                $existingPayout = \App\Models\MemberCommissionPayout::where('debit_voucher_id', $voucher->id)
                    ->whereIn('payout_type', ['advance', 'commission'])
                    ->first();

                if ($existingPayout) {
                    $paidNow    = (float) ($voucher->amount ?? 0);
                    $vDate      = $voucher->voucher_date ?: now()->toDateString();
                    $tdsRule    = \App\Models\TdsSetting::getTdsRateForDate($vDate);
                    $tdsPercent = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);

                    $gross = ($tdsPercent > 0 && $tdsPercent < 100 && $paidNow > 0)
                        ? round(($paidNow * 100) / (100 - $tdsPercent), 2)
                        : $paidNow;
                    $tdsAmt = round($gross - $paidNow, 2);

                    $updFields = [
                        'company_id'       => $voucher->company_id,
                        'branch_id'        => $voucher->branch_id,
                        'amount_paid'      => $paidNow,
                        'tds_percent'      => $tdsPercent,
                        'tds_amount'       => $tdsAmt,
                        'gross_commission' => $gross,
                        'payout_date'      => $vDate,
                    ];

                    if ($existingPayout->payout_type === 'commission') {
                        $advCut = $request->has('member_advance_cut')
                            ? max(0, (float) $request->input('member_advance_cut', 0))
                            : (float) $existingPayout->advance_cut;
                        $updFields['advance_cut']        = $advCut;
                        $updFields['commission_settled'] = round($paidNow + $advCut, 2);
                    }

                    $existingPayout->update($updFields);

                    if ($existingPayout->payout_type === 'advance' && \Illuminate\Support\Facades\Schema::hasTable('member_loans')) {
                        $mLoan = DB::table('member_loans')->where('debit_voucher_id', $voucher->id)->first();
                        if ($mLoan) {
                            $repaid = (float) DB::table('member_loan_repayments')
                                ->where('member_loan_id', $mLoan->id)
                                ->where('status', '!=', 'inactive')
                                ->sum('amount_deducted');
                            DB::table('member_loans')->where('id', $mLoan->id)->update([
                                'total_amount'     => $paidNow,
                                'paid_amount'      => $repaid,
                                'remaining_amount' => max(0, $paidNow - $repaid),
                                'updated_at'       => now(),
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            $this->dispatchBackupMail($voucher, 'Updated');
            return response()->json(['status' => 'success', 'message' => 'Voucher Updated & Synced Successfully!']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Update Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 🔥 EDIT SYNC: Old/Manual Salary + FIFO Loan Repayments Recalculation
     */
    private function syncOldSalaryAndLoanOnUpdate(DebitVoucher $voucher, array $old): void
    {
        $memberId = $voucher->paid_to ?: $old['old_paid_to'];
        $employee = \App\Models\Employee::where('member_id', $memberId)->first();
        if (!$employee) return;

        // 1. Purane Salary Record ka effect reverse karo
        if ($old['old_is_old'] === 1) {
            $oldSal = \App\Models\Salary::where('employee_id', $employee->id)
                ->where('salary_month', $old['old_sal_month'])
                ->first();

            if ($oldSal) {
                // Purane loan repayments reverse karo (is DV ya is salary ke)
                $repQuery = \App\Models\EmployeeLoanRepayment::query();
                if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'debit_voucher_id')) {
                    $repQuery->where('debit_voucher_id', $voucher->id);
                } else {
                    $repQuery->where('salary_id', $oldSal->id)->where('salary_month', $old['old_sal_month']);
                }

                $oldReps = $repQuery->get();
                foreach ($oldReps as $rep) {
                    $loan = \App\Models\EmployeeLoan::find($rep->employee_loan_id);
                    if ($loan) {
                        $loan->paid_amount      = max(0, (float) $loan->paid_amount - (float) $rep->amount_deducted);
                        $loan->remaining_amount = max(0, (float) $loan->total_amount - (float) $loan->paid_amount);
                        $loan->status           = ($loan->remaining_amount <= 0) ? 'settled' : 'active';
                        $loan->save();
                    }
                    $rep->delete();
                }

                // Purane salary row se purana paid & cut hatao
                $revPaid = round(max(0, (float) $oldSal->paid_amount - $old['old_amount']), 2);
                $revCut  = round(max(0, (float) $oldSal->loan_deduction - $old['old_cut']), 2);
                $dvList  = array_values(array_filter(
                    array_map('trim', explode(',', (string) $oldSal->dv_no)),
                    fn($d) => $d !== '' && $d !== (string) $old['old_dv_no']
                ));

                $oldSal->update([
                    'loan_deduction'      => $revCut,
                    'paid_amount'         => $revPaid,
                    'left_amount'         => round(max(0, (float) $oldSal->net_payable_salary - $revPaid), 2),
                    'salary_payment_type' => ($revPaid <= 0) ? 'none' : ((max(0, (float) $oldSal->net_payable_salary - $revPaid) <= 0) ? 'full' : 'part'),
                    'dv_no'               => !empty($dvList) ? implode(', ', $dvList) : null,
                    'status'              => ($revPaid <= 0 && empty($dvList)) ? 'inactive' : 'active',
                ]);
            }
        }

        // 2. Agar updated DV abhi bhi Old/Manual Salary hai toh naya data sync karo
        if ((int) $voucher->is_old_salary_entry !== 1) return;

        $newMonth      = $voucher->salary_month ?: date('Y-m', strtotime($voucher->voucher_date));
        $payableSalary = (float) ($voucher->payable_salary ?? 0);
        $cutAmount     = (float) ($voucher->salary_cut_amount ?? 0);
        $incIncluded   = (float) ($old['inc_included'] ?? 0);
        $paidNow       = (float) ($voucher->amount ?? 0);

        $actualSal  = $payableSalary > 0 ? $payableSalary : ($paidNow + $cutAmount);
        $baseSal    = ((float) ($employee->current_salary ?? 0) > 0) ? (float) $employee->current_salary : $actualSal;
        $netPayable = max(0, ($actualSal + $incIncluded) - $cutAmount);

        $targetSal = \App\Models\Salary::where('employee_id', $employee->id)
            ->where('salary_month', $newMonth)
            ->first();

        if ($targetSal) {
            $newPaid = round((float) $targetSal->paid_amount + $paidNow, 2);
            $newCut  = round((float) $targetSal->loan_deduction + $cutAmount, 2);
            $newLeft = round(max(0, $netPayable - $newPaid), 2);

            $dvList = array_filter(array_map('trim', explode(',', (string) $targetSal->dv_no)));
            if (!in_array((string) $voucher->dv_no, $dvList, true)) {
                $dvList[] = (string) $voucher->dv_no;
            }

            $targetSal->update([
                'actual_salary'       => round($actualSal, 2),
                'incentive_added'     => round($incIncluded, 2),
                'loan_deduction'      => $newCut,
                'net_payable_salary'  => round($netPayable, 2),
                'paid_amount'         => $newPaid,
                'left_amount'         => $newLeft,
                'salary_payment_type' => ($newPaid <= 0) ? 'none' : (($newLeft <= 0) ? 'full' : 'part'),
                'dv_no'               => implode(', ', $dvList),
                'status'              => ($newLeft <= 0) ? 'paid' : 'active',
            ]);
            $salaryId = $targetSal->id;
        } else {
            $leftAmt = round(max(0, $netPayable - $paidNow), 2);
            $created = \App\Models\Salary::create([
                'company_id'             => $voucher->company_id ?? $employee->company_id,
                'branch_id'              => $voucher->branch_id ?? $employee->branch_id,
                'department_id'          => $employee->department_id,
                'designation_id'         => $employee->designation_id,
                'employee_id'            => $employee->id,
                'salary_month'           => $newMonth,
                'base_salary'            => round($baseSal, 2),
                'per_day_salary'         => round($baseSal / 30, 2),
                'present_days'           => 0,
                'absent_days'            => 0,
                'half_days'              => 0,
                'paid_leaves'            => 0,
                'cl'                     => 0,
                'short_leaves'           => 0,
                'week_offs'              => 0,
                'holidays'               => 0,
                'extra_days'             => 0,
                'reward_days'            => 0,
                'total_payable_days'     => 0,
                'actual_salary'          => round($actualSal, 2),
                'travel_allowance_added' => 0,
                'incentive_added'        => round($incIncluded, 2),
                'site_visit_amount'      => 0,
                'fine_deduction'         => 0,
                'loan_deduction'         => round($cutAmount, 2),
                'net_payable_salary'     => round($netPayable, 2),
                'paid_amount'            => round($paidNow, 2),
                'left_amount'            => $leftAmt,
                'salary_payment_type'    => ($paidNow <= 0) ? 'none' : (($leftAmt <= 0) ? 'full' : 'part'),
                'dv_no'                  => (string) $voucher->dv_no,
                'status'                 => ($leftAmt <= 0) ? 'paid' : 'active',
                'remarks'                => $voucher->narration ?: ('Old/Manual Salary via DV #' . $voucher->dv_no),
                'created_by'             => is_numeric(auth()->id()) ? auth()->id() : null,
                'approved_by'            => ($voucher->status === 'approved' && is_numeric(auth()->id())) ? auth()->id() : null,
            ]);
            $salaryId = $created->id;
        }

        // 3. Naya FIFO Loan Deduction apply karo
        if ($cutAmount > 0) {
            $amountToDeduct = $cutAmount;
            $activeLoans = \App\Models\EmployeeLoan::where('employee_id', $memberId)
                ->where('status', 'active')
                ->where('remaining_amount', '>', 0)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($activeLoans as $loan) {
                if ($amountToDeduct <= 0) break;
                $deductNow = min($amountToDeduct, (float) $loan->remaining_amount);

                $loan->paid_amount      += $deductNow;
                $loan->remaining_amount  = max(0, (float) $loan->remaining_amount - $deductNow);
                $loan->status            = ($loan->remaining_amount <= 0) ? 'settled' : 'active';
                $loan->save();

                $repData = [
                    'employee_loan_id' => $loan->id,
                    'salary_id'        => $salaryId,
                    'salary_month'     => $newMonth,
                    'deduction_date'   => $voucher->voucher_date,
                    'amount_deducted'  => $deductNow,
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'debit_voucher_id')) {
                    $repData['debit_voucher_id'] = $voucher->id;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'status')) {
                    $repData['status'] = 'active';
                }
                \App\Models\EmployeeLoanRepayment::create($repData);

                $amountToDeduct -= $deductNow;
            }
        }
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

        $this->syncLinkedRecordsOnLifecycle($voucher, 'restore');

        return response()->json(['status' => 'success', 'message' => 'Voucher Approved Successfully!']);
    }

    public function reject(Request $request, $id)
    {
        $voucher = DebitVoucher::findOrFail($id);

        $voucher->update([
            'status' => 'rejected',
            'checker_remarks' => $request->checker_remarks
        ]);

        $this->syncLinkedRecordsOnLifecycle($voucher, 'soft_delete');

        return response()->json(['status' => 'success', 'message' => 'Voucher Rejected!']);
    }

    public function cancel($id)
    {
        $voucher = DebitVoucher::findOrFail($id);
        $voucher->update(['status' => 'cancelled']);

        $this->syncLinkedRecordsOnLifecycle($voucher, 'soft_delete');

        return response()->json(['status' => 'success', 'message' => 'Voucher Cancelled!']);
    }

    public function restore($id)
    {
        $voucher = DebitVoucher::withTrashed()->findOrFail($id);
        $voucher->restore();
        $this->syncLinkedRecordsOnLifecycle($voucher, 'restore');
        return response()->json(['status' => 'success', 'message' => 'Voucher Restored Successfully!']);
    }

    public function destroy($id)
    {
        $voucher = DebitVoucher::findOrFail($id);

        $voucher->delete();
        $this->syncLinkedRecordsOnLifecycle($voucher, 'soft_delete');
        $this->dispatchBackupMail($voucher, 'Deleted');
        return response()->json(['status' => 'success', 'message' => 'Voucher Moved to Trash (Soft Deleted)']);
    }

    public function bulkDelete(Request $request)
    {
        $user = auth()->user();
        $isExecutive = $this->isExecutiveAccess($user);
        $perms = method_exists($user, 'getAllPermissions') ? $user->getAllPermissions()->pluck('name')->toArray() : [];

        $canDelete = $isExecutive || in_array('dv_delete', $perms) || in_array('dv_dir_delete', $perms);
        if (!$canDelete) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have delete permission.'], 403);
        }

        $ids = $request->ids ?? [];
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No vouchers selected!'], 400);
        }

        $query = DebitVoucher::whereIn('id', $ids);
        if (!$isExecutive) {
            $memberId = $user->member_id ?? (string) $user->id;
            $query->where('emp_id', $memberId);
        }

        $vouchers = $query->get();
        foreach ($vouchers as $v) {
            $v->delete(); // Soft delete
            $this->syncLinkedRecordsOnLifecycle($v, 'soft_delete');
        }
        $this->dispatchBackupMail($v, 'Deleted');
        return response()->json(['status' => 'success', 'message' => count($vouchers) . ' Debit Voucher(s) moved to trash!']);
    }

    public function bulkDeletePermanent(Request $request)
    {
        $user = auth()->user();
        if (!$this->isExecutiveAccess($user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admin/Executive can permanently delete.'], 403);
        }

        // Sirf valid numeric selected IDs hi allow hongi
        $rawIds = $request->input('ids', []);
        if (is_string($rawIds)) {
            $rawIds = array_filter(explode(',', $rawIds));
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $rawIds), fn($id) => $id > 0)));

        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'Please select at least one Debit Voucher to permanently delete!'], 422);
        }

        DB::beginTransaction();
        try {
            $vouchers = DebitVoucher::withTrashed()->whereIn('id', $ids)->get();

            foreach ($vouchers as $v) {
                $this->syncLinkedRecordsOnLifecycle($v, 'force_delete');
                $v->forceDelete();
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => count($vouchers) . ' selected Debit Voucher(s) permanently deleted!',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 🔥 SYNC LINKED RECORDS ON DV LIFECYCLE (soft_delete | restore | force_delete)
     */
    private function syncLinkedRecordsOnLifecycle(DebitVoucher $voucher, string $action): void
    {
        $dvId = $voucher->id;

        // 1. LANDOWNER PAYMENTS
        if (\Illuminate\Support\Facades\Schema::hasTable('landowner_payments')) {
            if ($action === 'force_delete') {
                \App\Models\LandownerPayment::where('debit_voucher_id', $dvId)->delete();
            } else {
                $newStatus = ($action === 'restore') ? 'active' : 'inactive';
                \App\Models\LandownerPayment::where('debit_voucher_id', $dvId)->update(['status' => $newStatus]);
            }
        }

        // 2. AGENT LAND PAYMENTS
        if (\Illuminate\Support\Facades\Schema::hasTable('agent_land_payments')) {
            if ($action === 'force_delete') {
                \App\Models\AgentLandPayment::where('debit_voucher_id', $dvId)->delete();
            } else {
                $newStatus = ($action === 'restore') ? 'active' : 'inactive';
                \App\Models\AgentLandPayment::where('debit_voucher_id', $dvId)->update(['status' => $newStatus]);
            }
        }

        // 3. VENDOR BILLS & VENDOR PAYMENTS (Auto-Recalculate Balances)
        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_bills') && \Illuminate\Support\Facades\Schema::hasTable('vendor_payments')) {
            $affectedBillIds = \App\Models\VendorPayment::where('debit_voucher_id', $dvId)
                ->pluck('vendor_bill_id')
                ->unique()
                ->toArray();

            if ($action === 'force_delete') {
                \App\Models\VendorPayment::where('debit_voucher_id', $dvId)->delete();
                \App\Models\VendorBill::where('debit_voucher_id', $dvId)->delete();
            } elseif ($action === 'soft_delete') {
                \App\Models\VendorPayment::where('debit_voucher_id', $dvId)->update(['status' => 'inactive']);
                \App\Models\VendorBill::where('debit_voucher_id', $dvId)->update(['status' => 'inactive']);
            } elseif ($action === 'restore') {
                \App\Models\VendorPayment::where('debit_voucher_id', $dvId)->update(['status' => 'active']);
                $ownBillIds = \App\Models\VendorBill::where('debit_voucher_id', $dvId)->pluck('id')->toArray();
                $affectedBillIds = array_values(array_unique(array_merge($affectedBillIds, $ownBillIds)));
            }

            // Har affected Vendor Bill ka paid_amount, remaining_amount aur status exact recalculate karo
            foreach ($affectedBillIds as $billId) {
                $bill = \App\Models\VendorBill::find($billId);
                if (!$bill) continue;
                if ($action === 'soft_delete' && (int) $bill->debit_voucher_id === (int) $dvId) continue;

                $activePaid = (float) \App\Models\VendorPayment::where('vendor_bill_id', $bill->id)
                    ->where('status', 'active')
                    ->sum('amount_paid');

                $bill->paid_amount = $activePaid;
                $bill->remaining_amount = max(0, (float) $bill->bill_amount - $activePaid);
                $bill->status = ($bill->remaining_amount <= 0) ? 'settled' : 'active';
                $bill->save();
            }
        }

        // 4. EMPLOYEE LOANS & REPAYMENTS (Auto-Recalculate Balances on DV Lifecycle)
        if (\Illuminate\Support\Facades\Schema::hasTable('employee_loans')) {
            $affectedLoanIds = [];

            if (
                \Illuminate\Support\Facades\Schema::hasTable('employee_loan_repayments') &&
                \Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'debit_voucher_id')
            ) {
                $affectedLoanIds = DB::table('employee_loan_repayments')
                    ->where('debit_voucher_id', $dvId)
                    ->pluck('employee_loan_id')
                    ->unique()
                    ->toArray();

                if ($action === 'force_delete') {
                    DB::table('employee_loan_repayments')->where('debit_voucher_id', $dvId)->delete();
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'status')) {
                    $newRepStatus = ($action === 'restore') ? 'active' : 'inactive';
                    DB::table('employee_loan_repayments')->where('debit_voucher_id', $dvId)->update(['status' => $newRepStatus]);
                }
            }

            if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loans', 'debit_voucher_id')) {
                if ($action === 'force_delete') {
                    DB::table('employee_loans')->where('debit_voucher_id', $dvId)->delete();
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn('employee_loans', 'status')) {
                    $newLoanStatus = ($action === 'restore') ? 'active' : 'inactive';
                    DB::table('employee_loans')->where('debit_voucher_id', $dvId)->update(['status' => $newLoanStatus]);
                }
            }

            // Har affected Employee Loan ka paid_amount aur remaining_amount recalculate karo
            foreach ($affectedLoanIds as $loanId) {
                $loan = \App\Models\EmployeeLoan::find($loanId);
                if (!$loan || $loan->status === 'inactive') continue;

                $repQ = DB::table('employee_loan_repayments')->where('employee_loan_id', $loan->id);
                if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'status')) {
                    $repQ->where('status', '!=', 'inactive');
                }
                $activePaid = (float) $repQ->sum('amount_deducted');

                $loan->paid_amount      = $activePaid;
                $loan->remaining_amount = max(0, (float) $loan->total_amount - $activePaid);
                $loan->status           = ($loan->remaining_amount <= 0) ? 'settled' : 'active';
                $loan->save();
            }
        }

        // 5. MEMBER COMMISSION / SITE VISIT / ADVANCE / REPAYMENTS
        foreach (['member_commission_payouts', 'member_loans', 'member_loan_repayments'] as $memTable) {
            if (\Illuminate\Support\Facades\Schema::hasTable($memTable) && \Illuminate\Support\Facades\Schema::hasColumn($memTable, 'debit_voucher_id')) {
                if ($action === 'force_delete') {
                    DB::table($memTable)->where('debit_voucher_id', $dvId)->delete();
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn($memTable, 'status')) {
                    $newStatus = ($action === 'restore') ? 'active' : 'inactive';
                    DB::table($memTable)->where('debit_voucher_id', $dvId)->update(['status' => $newStatus]);
                }
            }
        }

        // 6. EMPLOYEE INCENTIVES (Linked via dv_no + emp_id)
        if (\Illuminate\Support\Facades\Schema::hasTable('incentives') && !empty($voucher->dv_no) && !empty($voucher->paid_to)) {
            $incQuery = DB::table('incentives')
                ->where('emp_id', $voucher->paid_to)
                ->where('dv_no', $voucher->dv_no);

            if ($action === 'force_delete') {
                $incQuery->where('paid', 0)->delete();
            } elseif ($action === 'soft_delete') {
                $incQuery->update(['incentive_status' => 'hold', 'updated_at' => now()]);
            } elseif ($action === 'restore') {
                $incQuery->where('incentive_status', 'hold')->update([
                    'incentive_status' => DB::raw("IF(`left` <= 0, 'calculated', 'active')"),
                    'updated_at'       => now(),
                ]);
            }
        }


        // 7. EMPLOYEE SALARIES (Old/Manual Salary DV Lifecycle Sync)
        if ((int) $voucher->is_old_salary_entry === 1 && !empty($voucher->paid_to)) {
            $emp = \App\Models\Employee::where('member_id', $voucher->paid_to)->first();
            $salMonth = $voucher->salary_month ?: date('Y-m', strtotime($voucher->voucher_date));

            if ($emp) {
                $salRow = \App\Models\Salary::where('employee_id', $emp->id)
                    ->where('salary_month', $salMonth)
                    ->first();

                if ($salRow) {
                    if ($action === 'force_delete') {
                        // Loan repayments revert karke salary row delete karo
                        $reps = \App\Models\EmployeeLoanRepayment::where('salary_id', $salRow->id)->get();
                        foreach ($reps as $rep) {
                            $loan = \App\Models\EmployeeLoan::find($rep->employee_loan_id);
                            if ($loan) {
                                $loan->paid_amount      = max(0, (float) $loan->paid_amount - (float) $rep->amount_deducted);
                                $loan->remaining_amount = max(0, (float) $loan->total_amount - (float) $loan->paid_amount);
                                $loan->status           = ($loan->remaining_amount <= 0) ? 'settled' : 'active';
                                $loan->save();
                            }
                            $rep->delete();
                        }
                        $salRow->delete();
                    } elseif ($action === 'soft_delete') {
                        $newPaid = round(max(0, (float) $salRow->paid_amount - (float) $voucher->amount), 2);
                        $newLeft = round(max(0, (float) $salRow->net_payable_salary - $newPaid), 2);
                        $salRow->update([
                            'paid_amount'         => $newPaid,
                            'left_amount'         => $newLeft,
                            'salary_payment_type' => ($newPaid <= 0) ? 'none' : (($newLeft <= 0) ? 'full' : 'part'),
                            'status'              => ($newPaid <= 0) ? 'inactive' : 'active',
                        ]);
                    } elseif ($action === 'restore') {
                        $newPaid = round((float) $salRow->paid_amount + (float) $voucher->amount, 2);
                        $newLeft = round(max(0, (float) $salRow->net_payable_salary - $newPaid), 2);
                        $salRow->update([
                            'paid_amount'         => $newPaid,
                            'left_amount'         => $newLeft,
                            'salary_payment_type' => ($newPaid <= 0) ? 'none' : (($newLeft <= 0) ? 'full' : 'part'),
                            'status'              => ($newLeft <= 0) ? 'paid' : 'active',
                        ]);
                    }
                }
            }
        }
    }

    public function exportExcel(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        if (!$user) abort(401, 'Unauthorized');

        $context = $this->getGlobalContext();
        $isExecutive = $this->isExecutiveAccess($user);

        $query = DebitVoucher::with(['company', 'branch']);
        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
            if (!$isExecutive) {
                $memberId = $user->member_id ?? (string) $user->id;
                $query->where('emp_id', $memberId);
            }
        } else {
            $this->applyVoucherScopeAndFilters($query, $request, $user, $context, $isExecutive);
        }

        $vouchers = $query->orderBy('id', 'desc')->get();
        $ledgerMap = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');
        $fileName = 'Debit_Vouchers_' . date('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($vouchers, $ledgerMap) {
            if (ob_get_level() > 0) ob_clean();
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Sl No', 'DV No', 'Date', 'Company', 'Branch', 'Head of Account', 'Paid To', 'Amount', 'Payment Mode', 'Status']);
            $i = 1;
            foreach ($vouchers as $v) {
                $ledgerName = $ledgerMap[$v->head_of_account] ?? $v->head_of_account;
                fputcsv($file, [
                    $i++,
                    $v->dv_no ?? 'N/A',
                    $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : 'N/A',
                    $v->company->company_name ?? 'N/A',
                    $v->branch ? $v->branch->branch_name : ($v->branch_name ?? 'Head Office'),
                    strtoupper((string) $ledgerName),
                    $v->paid_to ?? 'N/A',
                    $v->amount ?? 0,
                    strtoupper($v->payment_mode ?? 'CASH'),
                    ucfirst($v->status ?? 'pending'),
                ]);
            }
            fclose($file);
        }, $fileName, ['Content-type' => 'text/csv']);
    }

    public function printList(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        if (!$user) abort(401, 'Unauthorized');

        $context = $this->getGlobalContext();
        $isExecutive = $this->isExecutiveAccess($user);
        $viewType = $request->input('type', $request->input('source') === 'index' ? 'daily' : 'directory');

        $query = DebitVoucher::with(['company', 'branch']);
        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
            if (!$isExecutive) {
                $memberId = $user->member_id ?? (string) $user->id;
                $query->where('emp_id', $memberId);
            }
        } else {
            $this->applyVoucherScopeAndFilters($query, $request, $user, $context, $isExecutive);
        }

        $vouchers = $query->orderBy('id', 'desc')->get();
        $ledgerMap = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');
        $userCompany = Company::find($request->company_id ?? ($vouchers->first()->company_id ?? ($context->company_id ?? 1)));
        $branch = ($request->filled('branch_id') && $request->branch_id !== 'HO' && !str_starts_with((string) $request->branch_id, 'HO_'))
            ? Branch::find($request->branch_id)
            : null;

        return view('admin.debit_vouchers.print_list', compact('vouchers', 'ledgerMap', 'viewType', 'userCompany', 'branch'));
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
        $memberId = trim($request->member_id ?? '');
        if (!$memberId) {
            return response()->json(['status' => 'error', 'data' => [], 'message' => 'Member ID required']);
        }

        $banks = DB::table('tbl_bank_details')
            ->where('member_id', $memberId)
            ->select('id', 'account_name', 'account_no', 'account_type', 'bank_name', 'branch', 'ifsc_code')
            ->orderBy('id', 'desc')
            ->get();

        if ($banks->count() > 0) {
            return response()->json(['status' => 'success', 'data' => $banks]);
        }

        return response()->json(['status' => 'error', 'data' => [], 'message' => 'Bank details not found']);
    }

    public function searchCompanies(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json(['data' => []]);

        $context = $this->getGlobalContext();
        $query = \App\Models\Company::where('company_name', 'LIKE', "%{$request->q}%");

        if (!$context || !$context->can_select_all_companies) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        $companies = $query->limit(15)->get(['id', 'company_name']);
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
        $user = auth()->user();
        $q = trim((string) $request->q);

        $query = DB::table('ledgers')
            ->where('status', 'Active')
            ->select('id', 'ledger_name', 'ledger_code', 'description');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('ledger_name', 'LIKE', "%{$q}%")
                    ->orWhere('ledger_code', 'LIKE', "%{$q}%");
            });
        }

        $companyId = $request->filled('company_id') ? $request->company_id : ($user->company_id ?? 1);

        $query->where(function ($sub) use ($companyId) {
            $sub->whereNull('company_id')
                ->orWhere('company_id', $companyId);
        });

        $ledgers = $query->orderBy('ledger_name', 'asc')->limit(25)->get();

        return response()->json(['data' => $ledgers]);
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
            ->get(['id', 'ledger_name', 'ledger_code', 'description']);

        return response()->json(['status' => 'success', 'data' => $children]);
    }


    /**
     * Batch-resolve raw paid_to IDs to "NAME (ID)" across all entity tables
     */
    private function resolvePaidToDisplayMap(array $rawValues): array
    {
        $map = [];
        $lookupIds = [];

        foreach ($rawValues as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '') continue;

            if (preg_match('/^(.*?)\s*-\s*([^\s\[]+)\s*\[/', $raw, $m)) {
                $map[$raw] = strtoupper(trim($m[1])) . ' (' . strtoupper(trim($m[2])) . ')';
            } else {
                $lookupIds[] = $raw;
            }
        }

        $lookupIds = array_values(array_unique($lookupIds));
        if (empty($lookupIds)) return $map;

        $sources = [
            ['table' => 'adm_regist',   'id' => 'member_id',     'name' => 'full_name'],
            ['table' => 'members',      'id' => 'member_id',     'name' => 'member_name'],
            ['table' => 'vendors',      'id' => 'vendor_id',     'name' => 'full_name'],
            ['table' => 'landowners',   'id' => 'land_owner_id', 'name' => 'land_owner_name'],
            ['table' => 'agents',       'id' => 'agent_id',      'name' => 'full_name'],
            ['table' => 'customers',    'id' => 'customer_id',   'name' => 'customer_name'],
            ['table' => 'super_admins', 'id' => 'ceo_id',        'name' => 'full_name'],
            ['table' => 'directors',    'id' => 'director_id',   'name' => 'full_name'],
            ['table' => 'companies',    'id' => 'company_code',  'name' => 'company_name'],
            ['table' => 'branches',     'id' => 'branch_id',     'name' => 'branch_name'],
        ];

        $resolvedNames = [];
        foreach ($sources as $src) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($src['table'])) continue;

            $rows = DB::table($src['table'])
                ->whereIn($src['id'], $lookupIds)
                ->pluck($src['name'], $src['id']);

            foreach ($rows as $idKey => $nameVal) {
                if (!isset($resolvedNames[$idKey]) && !empty($nameVal)) {
                    $resolvedNames[$idKey] = strtoupper(trim((string) $nameVal)) . ' (' . strtoupper((string) $idKey) . ')';
                }
            }
        }

        foreach ($lookupIds as $id) {
            $map[$id] = $resolvedNames[$id] ?? $id;
        }

        return $map;
    }

    /**
     * Selected Head of Account + uske saare Child Ledgers fetch karega (Edit Modal ke liye)
     */
    public function getLedgerDetailsByCode(Request $request)
    {
        $code = trim((string) $request->input('ledger_code', ''));
        if ($code === '') {
            return response()->json(['status' => 'error', 'message' => 'Ledger code is required.'], 422);
        }

        $parent = DB::table('ledgers')->where('ledger_code', $code)->first();
        if (!$parent) {
            return response()->json(['status' => 'error', 'message' => 'Head of Account not found.'], 404);
        }

        $children = DB::table('tbl_ledgers')
            ->where('head_of_account_id', $parent->id)
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($c) {
                $app = $c->applicable_for ?? [];
                if (is_string($app)) {
                    $app = json_decode($app, true) ?: [];
                }
                return [
                    'id'             => $c->id,
                    'ledger_name'    => $c->ledger_name,
                    'ledger_code'    => $c->ledger_code,
                    'status'         => strtolower((string) ($c->status ?? 'active')),
                    'description'    => $c->description ?? '',
                    'applicable_for' => is_array($app) ? $app : [],
                ];
            });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'          => $parent->id,
                'ledger_name' => $parent->ledger_name,
                'ledger_code' => $parent->ledger_code,
                'status'      => $parent->status ?? 'Active',
                'description' => $parent->description ?? '',
                'company_id'  => $parent->company_id,
                'branch_id'   => $parent->branch_id,
                'phase_id'    => $parent->phase_id,
                'children'    => $children,
            ],
        ]);
    }

    /**
     * Head of Account + Child Ledgers ko Update / Add / Remove karega
     */
    public function quickUpdateLedger(Request $request, $id)
    {
        $request->validate([
            'ledger_name'   => 'required|string|max:255',
            'child_ledgers' => 'required',
        ]);

        $parent = DB::table('ledgers')->where('id', $id)->first();
        if (!$parent) {
            return response()->json(['status' => 'error', 'message' => 'Head of Account not found.'], 404);
        }

        $children = is_string($request->child_ledgers)
            ? json_decode($request->child_ledgers, true)
            : $request->child_ledgers;

        if (!is_array($children) || empty($children)) {
            return response()->json(['status' => 'error', 'message' => 'At least one child ledger is required.'], 422);
        }

        DB::beginTransaction();
        try {
            $parentUpdate = [
                'ledger_name' => trim((string) $request->ledger_name),
                'status'      => $request->status ?: ($parent->status ?? 'Active'),
                'description' => trim((string) $request->input('description', '')) ?: null,
                'updated_at'  => now(),
            ];
            if ($request->filled('company_id')) {
                $parentUpdate['company_id'] = $request->company_id;
            }
            if ($request->has('branch_id')) {
                $parentUpdate['branch_id'] = $request->branch_id ?: null;
            }

            DB::table('ledgers')->where('id', $parent->id)->update($parentUpdate);

            $existingIds = DB::table('tbl_ledgers')
                ->where('head_of_account_id', $parent->id)
                ->pluck('id')
                ->toArray();

            $keptIds = [];
            $hasCompCol = \Illuminate\Support\Facades\Schema::hasColumn('tbl_ledgers', 'company_id');
            $hasBrCol   = \Illuminate\Support\Facades\Schema::hasColumn('tbl_ledgers', 'branch_id');

            // Next safe sequence number nikaalein naye child rows ke liye
            $existingCodes = DB::table('tbl_ledgers')
                ->where('head_of_account_id', $parent->id)
                ->pluck('ledger_code');
            $maxSeq = 0;
            foreach ($existingCodes as $ec) {
                if (preg_match('/-(\d+)$/', (string) $ec, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }

            foreach ($children as $ch) {
                $cName   = trim((string) ($ch['name'] ?? ''));
                $cCode   = trim((string) ($ch['code'] ?? ''));
                $cStatus = strtolower(trim((string) ($ch['status'] ?? 'active')));
                $cApp    = is_array($ch['applicable_for'] ?? null) ? array_values($ch['applicable_for']) : [];
                $cId     = !empty($ch['id']) ? (int) $ch['id'] : null;
                $cDesc   = trim((string) ($ch['description'] ?? '')) ?: null;

                if ($cName === '') continue;

                if ($cId && in_array($cId, $existingIds, true)) {
                    $upd = [
                        'ledger_name'    => $cName,
                        'status'         => $cStatus,
                        'description' => $cDesc,
                        'applicable_for' => json_encode($cApp),
                        'updated_at'     => now(),
                    ];
                    if ($hasCompCol && $request->filled('company_id')) $upd['company_id'] = $request->company_id;
                    if ($hasBrCol && $request->has('branch_id')) $upd['branch_id'] = $request->branch_id ?: null;

                    DB::table('tbl_ledgers')->where('id', $cId)->update($upd);
                    $keptIds[] = $cId;
                } else {
                    $maxSeq++;
                    $finalCode = ($cCode !== '' && !DB::table('tbl_ledgers')->where('ledger_code', $cCode)->exists())
                        ? $cCode
                        : ($parent->ledger_code . '-' . $maxSeq);

                    $ins = [
                        'head_of_account_id' => $parent->id,
                        'ledger_name'        => $cName,
                        'ledger_code'        => $finalCode,
                        'status'             => $cStatus,
                        'description' => $cDesc,
                        'applicable_for'     => json_encode($cApp),
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ];
                    if ($hasCompCol) $ins['company_id'] = $request->company_id ?: $parent->company_id;
                    if ($hasBrCol) $ins['branch_id'] = $request->has('branch_id') ? ($request->branch_id ?: null) : $parent->branch_id;

                    $newId = DB::table('tbl_ledgers')->insertGetId($ins);
                    $keptIds[] = $newId;
                }
            }

            // Jo rows modal se remove ki gayi hain unhe delete kar dein
            $idsToDelete = array_diff($existingIds, $keptIds);
            if (!empty($idsToDelete)) {
                DB::table('tbl_ledgers')->whereIn('id', $idsToDelete)->delete();
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Head of Account & Child Ledgers updated successfully!',
                'data'    => [
                    'id'          => $parent->id,
                    'ledger_name' => $parentUpdate['ledger_name'],
                    'ledger_code' => $parent->ledger_code,
                    'description' => $parentUpdate['description'] ?? '',
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function searchPaidTo(Request $request)
    {
        if (strlen($request->q ?? '') < 3) {
            return response()->json(['data' => []]);
        }

        $q = trim($request->q);
        $tblLedgerId = $request->tbl_ledger_id;

        // Default fallback agar child ledger select na ho ya applicable_for khali ho
        $applicableFor = ['employee', 'members', 'vendors', 'landowners'];

        if (!empty($tblLedgerId)) {
            $rawApplicable = DB::table('tbl_ledgers')->where('id', $tblLedgerId)->value('applicable_for');
            if (!empty($rawApplicable)) {
                $decoded = is_array($rawApplicable) ? $rawApplicable : json_decode($rawApplicable, true);
                if (is_array($decoded) && count($decoded) > 0) {
                    $applicableFor = $decoded;
                }
            }
        }

        // Exact table & minimal column mapping (Zero extra columns)
        $sourceMap = [
            'employee'   => ['table' => 'adm_regist',   'id' => 'member_id',     'name' => 'full_name',       'type' => 'employee'],
            'members'    => ['table' => 'members',      'id' => 'member_id',     'name' => 'member_name',     'type' => 'member'],
            'customers'  => ['table' => 'customers',    'id' => 'customer_id',   'name' => 'customer_name',   'type' => 'customer'],
            'vendors'    => ['table' => 'vendors',      'id' => 'vendor_id',     'name' => 'full_name',       'type' => 'vendor'],
            'landowners' => ['table' => 'landowners',   'id' => 'land_owner_id', 'name' => 'land_owner_name', 'type' => 'landowner'],
            'agents'     => ['table' => 'agents',       'id' => 'agent_id',      'name' => 'full_name',       'type' => 'agent'],
            'ceo'        => ['table' => 'super_admins', 'id' => 'ceo_id',        'name' => 'full_name',       'type' => 'ceo'],
            'directors'  => ['table' => 'directors',    'id' => 'director_id',   'name' => 'full_name',       'type' => 'director'],
            'company'    => ['table' => 'companies',    'id' => 'company_code',  'name' => 'company_name',    'type' => 'company'],
            'branches'   => ['table' => 'branches',     'id' => 'branch_id',     'name' => 'branch_name',     'type' => 'branch'],
        ];

        $queries = [];

        foreach ($applicableFor as $key) {
            if (!isset($sourceMap[$key])) continue;
            $cfg = $sourceMap[$key];

            $queries[] = DB::table($cfg['table'])
                ->select(
                    DB::raw("{$cfg['id']} as id"),
                    DB::raw("{$cfg['name']} as name"),
                    DB::raw("'{$cfg['type']}' as type")
                )
                ->where(function ($sub) use ($cfg, $q) {
                    $sub->where($cfg['name'], 'LIKE', "%{$q}%")
                        ->orWhere($cfg['id'], 'LIKE', "%{$q}%");
                });
        }

        if (empty($queries)) {
            return response()->json(['data' => []]);
        }

        $mainQuery = array_shift($queries);
        foreach ($queries as $subQuery) {
            $mainQuery->union($subQuery);
        }

        return response()->json(['data' => $mainQuery->limit(20)->get()]);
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
        $q         = trim((string) $request->input('q', ''));
        $companyId = trim((string) $request->input('company_id', ''));
        $branchId  = $request->input('branch_id');

        if ($companyId === '') {
            return response()->json(['status' => 'error', 'data' => [], 'message' => 'Company required']);
        }

        $companyCode = DB::table('companies')
            ->where('id', $companyId)
            ->value('company_code');

        $memberIdMatches = array_values(array_unique(array_filter([
            (string) $companyId,
            $companyCode ? trim((string) $companyCode) : null,
        ])));

        $query = DB::table('tbl_bank_details')
            ->where('company_id', $companyId)
            ->whereIn('member_id', $memberIdMatches);

        $branchIdStr = is_null($branchId) ? '' : trim((string) $branchId);
        if ($branchIdStr === '' || strcasecmp($branchIdStr, 'HO') === 0 || strtolower($branchIdStr) === 'null') {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchIdStr);
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('tbl_bank_details', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        if ($q !== '') {
            $query->where(function ($subQuery) use ($q) {
                $subQuery->where('bank_name', 'LIKE', "%{$q}%")
                    ->orWhere('account_no', 'LIKE', "%{$q}%");
            });
        }

        $banks = $query->orderBy('id', 'desc')->limit(25)->get();

        if ($banks->count() > 0) {
            return response()->json([
                'status' => 'success',
                'data'   => $banks->map(function ($b) {
                    $rawAcc = preg_replace('/\s+/', '', (string) ($b->account_no ?? ''));
                    if ($rawAcc !== '') {
                        $len       = strlen($rawAcc);
                        $maskedAcc = $len > 4
                            ? str_repeat('X', $len - 4) . substr($rawAcc, -4)
                            : $rawAcc;
                    } else {
                        $maskedAcc = $b->member_id;
                    }

                    return [
                        'display_name'    => trim((string) $b->bank_name) . '(' . $maskedAcc . ')',
                        'bank_name'       => $b->bank_name,
                        'full_account_no' => $rawAcc,
                    ];
                }),
            ]);
        }

        return response()->json(['status' => 'error', 'data' => [], 'message' => 'No accounts found']);
    }

    private function extractPersonIdentity(string $paidToRaw): array
    {
        $rawId = preg_match('/-\s*(.*?)\s*\[/', $paidToRaw, $match) ? trim($match[1]) : trim($paidToRaw);
        $tag   = preg_match('/\[(.*?)\]/', $paidToRaw, $tagMatch) ? strtolower(trim($tagMatch[1])) : '';

        $identity = ['raw_id' => $rawId, 'tag' => $tag, 'aadhar' => null, 'mobile' => null];
        if (!$rawId) return $identity;

        $map = [
            'employee'  => ['table' => 'adm_regist',   'id' => 'member_id',     'aadhar' => 'aadhar_no',     'mobile' => 'contact_no'],
            'member'    => ['table' => 'members',      'id' => 'member_id',     'aadhar' => 'aadhar_number', 'mobile' => 'mobile'],
            'vendor'    => ['table' => 'vendors',      'id' => 'vendor_id',     'aadhar' => 'aadhar_no',     'mobile' => 'contact_no'],
            'landowner' => ['table' => 'landowners',   'id' => 'land_owner_id', 'aadhar' => 'lo_aadhar',     'mobile' => 'mobile1'],
            'agent'     => ['table' => 'agents',       'id' => 'agent_id',      'aadhar' => 'aadhar_no',     'mobile' => 'contact_no'],
            'customer'  => ['table' => 'customers',    'id' => 'customer_id',   'aadhar' => 'aadhar_number', 'mobile' => 'customer_mobile'],
            'ceo'       => ['table' => 'super_admins', 'id' => 'ceo_id',        'aadhar' => 'aadhar_no',     'mobile' => 'contact_no'],
            'director'  => ['table' => 'directors',    'id' => 'director_id',   'aadhar' => 'aadhar_no',     'mobile' => 'contact_no'],
        ];

        if (isset($map[$tag])) {
            $cfg = $map[$tag];
            $row = DB::table($cfg['table'])->where($cfg['id'], $rawId)->select($cfg['aadhar'], $cfg['mobile'])->first();
            if ($row) {
                $identity['aadhar'] = $row->{$cfg['aadhar']} ?? null;
                $identity['mobile'] = $row->{$cfg['mobile']} ?? null;
            }
        }

        return $identity;
    }

    private function resolveLandOwnerId(string $paidToRaw): ?string
    {
        $idInfo = $this->extractPersonIdentity($paidToRaw);
        if (!$idInfo['raw_id']) return null;
        if ($idInfo['tag'] === 'landowner') return $idInfo['raw_id'];

        if (!empty($idInfo['aadhar']) || !empty($idInfo['mobile'])) {
            $lo = DB::table('landowners')->whereNull('deleted_at')
                ->where(function ($q) use ($idInfo) {
                    if (!empty($idInfo['aadhar'])) $q->where('lo_aadhar', $idInfo['aadhar']);
                    if (!empty($idInfo['mobile'])) $q->orWhere('mobile1', $idInfo['mobile'])->orWhere('mobile2', $idInfo['mobile']);
                })
                ->value('land_owner_id');
            if ($lo) return $lo;
        }

        return $idInfo['raw_id'];
    }

    private function resolveAgentId(string $paidToRaw): ?string
    {
        $idInfo = $this->extractPersonIdentity($paidToRaw);
        if (!$idInfo['raw_id']) return null;
        if ($idInfo['tag'] === 'agent') return $idInfo['raw_id'];

        if (!empty($idInfo['aadhar']) || !empty($idInfo['mobile'])) {
            $ag = DB::table('agents')->whereNull('deleted_at')
                ->where(function ($q) use ($idInfo) {
                    if (!empty($idInfo['aadhar'])) $q->where('aadhar_no', $idInfo['aadhar']);
                    if (!empty($idInfo['mobile'])) $q->orWhere('contact_no', $idInfo['mobile']);
                })
                ->value('agent_id');
            if ($ag) return $ag;
        }

        return $idInfo['raw_id'];
    }

    private function resolveVendorId(string $paidToRaw): ?string
    {
        $idInfo = $this->extractPersonIdentity($paidToRaw);
        if (!$idInfo['raw_id']) return null;
        if ($idInfo['tag'] === 'vendor') return $idInfo['raw_id'];

        // Agar vendors table mein bhi registered hai toh vendor_id use karo, warna unki apni ID par bill track karo
        if (!empty($idInfo['aadhar']) || !empty($idInfo['mobile'])) {
            $vd = DB::table('vendors')->whereNull('deleted_at')
                ->where(function ($q) use ($idInfo) {
                    if (!empty($idInfo['aadhar'])) $q->where('aadhar_no', $idInfo['aadhar']);
                    if (!empty($idInfo['mobile'])) $q->orWhere('contact_no', $idInfo['mobile']);
                })
                ->value('vendor_id');
            if ($vd) return $vd;
        }

        return $idInfo['raw_id'];
    }

    private function formatKhesraLabel($rawKhesra): string
    {
        $k = is_array($rawKhesra) ? $rawKhesra : json_decode((string) $rawKhesra, true);
        if (!is_array($k)) {
            return trim((string) $rawKhesra) ?: 'N/A';
        }
        $newK = trim((string) ($k['new_khesra_no'] ?? ''));
        $oldK = trim((string) ($k['old_khesra_no'] ?? ''));
        return 'New: ' . ($newK !== '' ? $newK : '-') . ' / Old: ' . ($oldK !== '' ? $oldK : '-');
    }

    public function getLandownerKhesra(Request $request)
    {
        try {
            $landOwnerId = $this->resolveLandOwnerId((string) $request->paid_to);

            if (!$landOwnerId) {
                return response()->json(['status' => 'success', 'data' => []]);
            }

            // FIFO order: sabse purani land entry pehle
            $records = DB::table('landowners')
                ->where('land_owner_id', $landOwnerId)
                ->whereNull('deleted_at')
                ->select('id', 'land_owner_id', 'land_id', 'khesra_no', 'total_land_value')
                ->orderBy('id', 'asc')
                ->get();

            $paidMap = DB::table('landowner_payments')
                ->where('land_owner_id', $landOwnerId)
                ->where('status', 'active')
                ->select('landowner_record_id', DB::raw('SUM(amount_paid) as total_paid'))
                ->groupBy('landowner_record_id')
                ->pluck('total_paid', 'landowner_record_id');

            $items = [];
            foreach ($records as $r) {
                $totalVal = (float) ($r->total_land_value ?? 0);
                $paidVal  = (float) ($paidMap[$r->id] ?? 0);
                $remVal   = max(0, $totalVal - $paidVal);

                // Jis khesra ka full payment ho chuka hai usko hide karo
                if ($totalVal > 0 && $remVal <= 0) {
                    continue;
                }

                $items[] = [
                    'land_record_id' => $r->id,
                    'land_id'        => $r->land_id,
                    'khesra_label'   => $this->formatKhesraLabel($r->khesra_no),
                    'total_value'    => $totalVal,
                    'total_paid'     => $paidVal,
                    'remaining'      => $remVal,
                ];
            }

            return response()->json(['status' => 'success', 'data' => $items]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function getAgentLandowners(Request $request)
    {
        try {
            $agentId = $this->resolveAgentId((string) $request->paid_to);

            if (!$agentId) {
                return response()->json(['status' => 'success', 'data' => []]);
            }

            $records = DB::table('landowners')
                ->where('agent_id', $agentId)
                ->whereNull('deleted_at')
                ->select('id', 'land_owner_id', 'land_owner_name', 'land_id', 'khesra_no', 'agent_total_land_value')
                ->orderBy('id', 'asc')
                ->get();

            $paidMap = DB::table('agent_land_payments')
                ->where('agent_id', $agentId)
                ->where('status', 'active')
                ->select('landowner_record_id', DB::raw('SUM(amount_paid) as total_paid'))
                ->groupBy('landowner_record_id')
                ->pluck('total_paid', 'landowner_record_id');

            $grouped = [];
            foreach ($records as $r) {
                $totalVal = (float) ($r->agent_total_land_value ?? 0);
                $paidVal  = (float) ($paidMap[$r->id] ?? 0);
                $remVal   = max(0, $totalVal - $paidVal);

                // Jis khesra ka agent payment full ho chuka hai usko hide karo
                if ($totalVal > 0 && $remVal <= 0) {
                    continue;
                }

                if (!isset($grouped[$r->land_owner_id])) {
                    $grouped[$r->land_owner_id] = [
                        'land_owner_id'   => $r->land_owner_id,
                        'land_owner_name' => $r->land_owner_name,
                        'khesras'         => [],
                    ];
                }

                $grouped[$r->land_owner_id]['khesras'][] = [
                    'land_record_id' => $r->id,
                    'land_id'        => $r->land_id,
                    'khesra_label'   => $this->formatKhesraLabel($r->khesra_no),
                    'total_value'    => $totalVal,
                    'total_paid'     => $paidVal,
                    'remaining'      => $remVal,
                ];
            }

            return response()->json(['status' => 'success', 'data' => array_values($grouped)]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 🔥 GET EMPLOYEE LOAN STATS (As-Of Voucher Date & Active Only)
    // ==========================================
    public function getEmployeeLoanStats(Request $request)
    {
        try {
            $paidToRaw   = (string) $request->input('q', '');
            $voucherDate = $request->input('voucher_date') ?: now()->toDateString();

            $memberId = preg_match('/-\s*(.*?)\s*\[/', $paidToRaw, $match)
                ? trim($match[1])
                : trim($paidToRaw);

            if (!$memberId) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Employee Format']);
            }

            $loanQuery = DB::table('employee_loans')
                ->leftJoin('debit_vouchers', 'employee_loans.debit_voucher_id', '=', 'debit_vouchers.id')
                ->where('employee_loans.employee_id', $memberId)
                ->where('employee_loans.status', '!=', 'inactive')
                ->whereRaw('COALESCE(debit_vouchers.voucher_date, DATE(employee_loans.created_at)) <= ?', [$voucherDate]);

            $totalLoan = (float) (clone $loanQuery)->sum('employee_loans.total_amount');
            $loanIds   = (clone $loanQuery)->pluck('employee_loans.id')->toArray();

            $paidLoan = 0.0;
            if (!empty($loanIds) && \Illuminate\Support\Facades\Schema::hasTable('employee_loan_repayments')) {
                $repQuery = DB::table('employee_loan_repayments')
                    ->whereIn('employee_loan_id', $loanIds)
                    ->whereDate('deduction_date', '<=', $voucherDate);

                if (\Illuminate\Support\Facades\Schema::hasColumn('employee_loan_repayments', 'status')) {
                    $repQuery->where('status', '!=', 'inactive');
                }

                $paidLoan = (float) $repQuery->sum('amount_deducted');
            }

            $remainingLoan = round(max(0, $totalLoan - $paidLoan), 2);

            // Incentive Stats (As-Of Voucher Date & Active/Pending Only)
            $incTotal = 0.0;
            $incPaid  = 0.0;
            $incRem   = 0.0;

            if (\Illuminate\Support\Facades\Schema::hasTable('incentives')) {
                $incRow = DB::table('incentives')
                    ->where('emp_id', $memberId)
                    ->whereNull('deleted_at')
                    ->whereNotIn('incentive_status', ['rejected', 'hold'])
                    ->whereDate('created_at', '<=', $voucherDate)
                    ->selectRaw('COALESCE(SUM(calculated_amount), 0) as total_inc, COALESCE(SUM(paid), 0) as paid_inc, COALESCE(SUM(`left`), 0) as rem_inc')
                    ->first();

                $incTotal = (float) ($incRow->total_inc ?? 0);
                $incPaid  = (float) ($incRow->paid_inc ?? 0);
                $incRem   = (float) ($incRow->rem_inc ?? 0);
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'as_of_date'       => $voucherDate,
                    'has_active'       => $remainingLoan > 0,
                    'total_amount'     => round($totalLoan, 2),
                    'paid_amount'      => round($paidLoan, 2),
                    'remaining_amount' => $remainingLoan,
                    'incentive_total'     => round($incTotal, 2),
                    'incentive_paid'      => round($incPaid, 2),
                    'incentive_remaining' => round($incRem, 2),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 🔥 GET VENDOR BILL & PAYMENT STATS (Running Balance)
    // ==========================================
    public function getVendorBillStats(Request $request)
    {
        try {
            $vendorId = $this->resolveVendorId((string) $request->q);

            if (!$vendorId) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Vendor Format']);
            }

            $stats = \App\Models\VendorBill::where('vendor_id', $vendorId)
                ->where('status', '!=', 'inactive')
                ->selectRaw('COALESCE(SUM(bill_amount), 0) as total_bill, COALESCE(SUM(paid_amount), 0) as total_paid, COALESCE(SUM(remaining_amount), 0) as remaining')
                ->first();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'total_bill' => (float) ($stats->total_bill ?? 0),
                    'total_paid' => (float) ($stats->total_paid ?? 0),
                    'remaining'  => (float) ($stats->remaining ?? 0),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Collect all linked IDs across roles for a person via Aadhaar/Mobile
     */
    private function resolveAllLinkedIds(string $paidToRaw): array
    {
        $idInfo = $this->extractPersonIdentity($paidToRaw);
        $ids = [];

        if (!empty($idInfo['raw_id'])) {
            $ids[] = $idInfo['raw_id'];
        }
        $cleanRaw = trim($paidToRaw);
        if ($cleanRaw !== '') {
            $ids[] = $cleanRaw;
        }

        if (!empty($idInfo['aadhar']) || !empty($idInfo['mobile'])) {
            $tables = [
                ['table' => 'adm_regist',   'id' => 'member_id',     'aadhar' => 'aadhar_no',     'mobile' => ['contact_no']],
                ['table' => 'members',      'id' => 'member_id',     'aadhar' => 'aadhar_number', 'mobile' => ['mobile']],
                ['table' => 'vendors',      'id' => 'vendor_id',     'aadhar' => 'aadhar_no',     'mobile' => ['contact_no']],
                ['table' => 'landowners',   'id' => 'land_owner_id', 'aadhar' => 'lo_aadhar',     'mobile' => ['mobile1', 'mobile2']],
                ['table' => 'agents',       'id' => 'agent_id',      'aadhar' => 'aadhar_no',     'mobile' => ['contact_no']],
                ['table' => 'customers',    'id' => 'customer_id',   'aadhar' => 'aadhar_number', 'mobile' => ['customer_mobile']],
                ['table' => 'super_admins', 'id' => 'ceo_id',        'aadhar' => 'aadhar_no',     'mobile' => ['contact_no']],
                ['table' => 'directors',    'id' => 'director_id',   'aadhar' => 'aadhar_no',     'mobile' => ['contact_no']],
            ];

            foreach ($tables as $t) {
                if (!\Illuminate\Support\Facades\Schema::hasTable($t['table'])) continue;

                $found = DB::table($t['table'])
                    ->where(function ($q) use ($t, $idInfo) {
                        if (!empty($idInfo['aadhar'])) {
                            $q->where($t['aadhar'], $idInfo['aadhar']);
                        }
                        if (!empty($idInfo['mobile'])) {
                            foreach ($t['mobile'] as $mCol) {
                                $q->orWhere($mCol, $idInfo['mobile']);
                            }
                        }
                    })
                    ->pluck($t['id'])
                    ->filter()
                    ->toArray();

                $ids = array_merge($ids, $found);
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * 🔥 GET 360° PERSON PAYMENT HISTORY (Company -> Category -> Vouchers)
     * Only for Admin & Privileged Employees
     */
    public function getPersonPaymentHistory(Request $request)
    {
        try {
            $paidToRaw = trim((string) $request->input('paid_to', ''));
            if ($paidToRaw === '') {
                return response()->json(['status' => 'error', 'message' => 'Paid To value is required.'], 400);
            }

            $linkedIds = $this->resolveAllLinkedIds($paidToRaw);

            $query = DebitVoucher::with('company')
                ->where(function ($q) use ($linkedIds, $paidToRaw) {
                    $q->whereIn('paid_to', $linkedIds);
                    foreach ($linkedIds as $lid) {
                        $q->orWhere('paid_to', 'LIKE', "%{$lid}%");
                    }
                    $q->orWhere('paid_to', $paidToRaw);
                });

            if (!$this->applyHistoryModalScope($query, auth()->user())) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized access.'], 403);
            }

            $vouchers = $query->orderBy('voucher_date', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $ledgerMap = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');
            $prepIds     = $vouchers->pluck('emp_id')->filter()->unique()->values()->toArray();
            $prepNameMap = $this->resolvePaidToDisplayMap($prepIds);
            $childIds = $vouchers->pluck('tbl_ledger_id')->filter()->unique()->values()->toArray();
            $childLedgerMap = !empty($childIds)
                ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->pluck('ledger_name', 'id')
                : collect();

            $sectionMeta = [
                'salary'     => ['title' => 'Salary',            'type' => 'salary'],
                'commission' => ['title' => 'Commission',        'type' => 'commission'],
                'tds'        => ['title' => 'TDS Payment',       'type' => 'standard'],
                'loan'       => ['title' => 'Loan / Advance',    'type' => 'standard'],
                'vendor'     => ['title' => 'Vendor Payment',    'type' => 'standard'],
                'landowner'  => ['title' => 'Landowner Payment', 'type' => 'standard'],
                'other'      => ['title' => 'Other Payments',    'type' => 'standard'],
            ];

            $companies = [];

            foreach ($vouchers as $v) {
                $compId   = $v->company_id ?? 0;
                $compName = $v->company->company_name ?? 'Unknown Company';

                $ledgerName  = (string) ($ledgerMap[$v->head_of_account] ?? $v->head_of_account ?? '');
                $ledgerLower = strtolower($ledgerName);
                $treatedAs   = strtolower((string) ($v->treated_as ?? ''));

                // Smart Section Classification
                if (str_contains($ledgerLower, 'salary')) {
                    $secKey = 'salary';
                } elseif (str_contains($ledgerLower, 'tds') || str_contains(strtolower((string) ($childLedgerMap[$v->tbl_ledger_id] ?? '')), 'tds')) {
                    $secKey = 'tds';
                } elseif (str_contains($ledgerLower, 'loan') || str_contains($ledgerLower, 'advance')) {
                    $secKey = 'loan';
                } elseif ($treatedAs === 'vendor' || str_contains($ledgerLower, 'vendor')) {
                    $secKey = 'vendor';
                } elseif ($treatedAs === 'agent' || str_contains($ledgerLower, 'commission')) {
                    $secKey = 'commission';
                } elseif ($treatedAs === 'landowner' || str_contains($ledgerLower, 'land owner') || str_contains($ledgerLower, 'land purchase')) {
                    $secKey = 'landowner';
                } else {
                    $secKey = 'other';
                }

                if (!isset($companies[$compId])) {
                    $companies[$compId] = [
                        'company_id'   => $compId,
                        'company_name' => strtoupper($compName),
                        'sections'     => [],
                    ];
                }

                if (!isset($companies[$compId]['sections'][$secKey])) {
                    $companies[$compId]['sections'][$secKey] = [
                        'key'      => $secKey,
                        'title'    => $sectionMeta[$secKey]['title'],
                        'type'     => $sectionMeta[$secKey]['type'],
                        'vouchers' => [],
                    ];
                }

                $amountPaid = (float) ($v->amount ?? 0);

                // Safe Actual & Cut Calculation (Salary / Commission)
                if ($secKey === 'salary') {
                    $cutAmount  = (float) ($v->salary_cut_amount ?? $v->cut_amount ?? $v->deduction_amount ?? 0);
                    $payableSal = (float) ($v->payable_salary ?? 0);
                    $actualAmount = $payableSal > 0
                        ? $payableSal
                        : ((float) ($v->actual_amount ?? 0) > 0 ? (float) $v->actual_amount : ($amountPaid + $cutAmount));
                } else {
                    $cutAmount = (float) ($v->cut_amount ?? $v->deduction_amount ?? $v->tds_amount ?? 0);
                    $actualAmount = (float) ($v->actual_amount ?? 0) > 0
                        ? (float) $v->actual_amount
                        : ((float) ($v->gross_amount ?? 0) > 0 ? (float) $v->gross_amount : ($amountPaid + $cutAmount));
                }

                if ($secKey === 'commission' && \Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
                    $payout = DB::table('member_commission_payouts')->where('debit_voucher_id', $v->id)->first();
                    if ($payout) {
                        $actualAmount = (float) $payout->commission_settled;
                        $cutAmount    = (float) $payout->advance_cut;
                        $amountPaid   = (float) $payout->amount_paid;
                    }
                }

                $companies[$compId]['sections'][$secKey]['vouchers'][] = [
                    'id'               => $v->id,
                    'dv_no'            => $v->dv_no ?? 'N/A',
                    'head_of_account'  => strtoupper($ledgerName ?: 'N/A'),
                    'ledger_name'      => $v->tbl_ledger_id ? strtoupper((string) ($childLedgerMap[$v->tbl_ledger_id] ?? '-')) : '-',
                    'voucher_date_raw' => $v->voucher_date ? date('Y-m-d', strtotime($v->voucher_date)) : '',
                    'voucher_date'     => $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-',
                    'actual_amount'    => round($actualAmount, 2),
                    'cut_amount'       => round($cutAmount, 2),
                    'amount_paid'      => round($amountPaid, 2),
                    'status'           => ucfirst($v->status ?? 'pending'),
                    'prepared_by'      => !empty($v->emp_id) ? ($prepNameMap[$v->emp_id] ?? strtoupper((string) $v->emp_id)) : '-',
                ];
            }

            // Re-index arrays cleanly for JSON
            $result = array_values(array_map(function ($c) {
                $c['sections'] = array_values($c['sections']);
                return $c;
            }, $companies));

            return response()->json([
                'status'    => 'success',
                'person'    => $paidToRaw,
                'companies' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 🔥 GET LEDGER-WISE PAYMENT HISTORY (Company-wise + Date Filter + Bank/Cash Split)
     */
    public function getLedgerHistory(Request $request)
    {
        try {
            $ledgerId   = $request->input('tbl_ledger_id');
            $ledgerName = trim((string) $request->input('ledger_name', ''));

            if (empty($ledgerId) && $ledgerName === '') {
                return response()->json(['status' => 'error', 'message' => 'Ledger is required.'], 400);
            }

            // Same ledger name ke sabhi company-wise child ledger IDs nikaalein
            $matchingIds = [];
            if ($ledgerName !== '') {
                $matchingIds = DB::table('tbl_ledgers')
                    ->whereRaw('LOWER(TRIM(ledger_name)) = ?', [strtolower($ledgerName)])
                    ->pluck('id')
                    ->toArray();
            }
            if (!empty($ledgerId) && !in_array((int) $ledgerId, $matchingIds, true)) {
                $matchingIds[] = (int) $ledgerId;
            }

            $query = DebitVoucher::with('company')
                ->whereIn('tbl_ledger_id', $matchingIds);

            if (!$this->applyHistoryModalScope($query, auth()->user())) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized access.'], 403);
            }

            $vouchers = $query->orderByRaw('CAST(dv_no AS UNSIGNED) DESC')
                ->orderBy('id', 'desc')
                ->get();

            $paidToIds     = $vouchers->pluck('paid_to')->filter()->unique()->values()->toArray();
            $paidToNameMap = $this->resolvePaidToDisplayMap($paidToIds);
            $prepIds     = $vouchers->pluck('emp_id')->filter()->unique()->values()->toArray();
            $prepNameMap = $this->resolvePaidToDisplayMap($prepIds);

            $companies = [];

            foreach ($vouchers as $v) {
                $compId   = $v->company_id ?? 0;
                $compName = $v->company->company_name ?? 'Unknown Company';

                if (!isset($companies[$compId])) {
                    $companies[$compId] = [
                        'company_id'   => $compId,
                        'company_name' => strtoupper($compName),
                        'vouchers'     => [],
                    ];
                }

                $rawPaidTo     = trim((string) ($v->paid_to ?? ''));
                $paidToDisplay = $rawPaidTo !== '' ? ($paidToNameMap[$rawPaidTo] ?? $rawPaidTo) : 'N/A';

                $companies[$compId]['vouchers'][] = [
                    'id'               => $v->id,
                    'dv_no'            => $v->dv_no ?? 'N/A',
                    'voucher_date_raw' => $v->voucher_date ? date('Y-m-d', strtotime($v->voucher_date)) : '',
                    'voucher_date'     => $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-',
                    'paid_to'          => $rawPaidTo ?: 'N/A',
                    'paid_to_display'  => $paidToDisplay,
                    'payment_mode'     => strtoupper((string) ($v->payment_mode ?? 'CASH')),
                    'status'           => ucfirst((string) ($v->status ?? 'pending')),
                    'amount'           => round((float) ($v->amount ?? 0), 2),
                    'prepared_by'      => !empty($v->emp_id) ? ($prepNameMap[$v->emp_id] ?? strtoupper((string) $v->emp_id)) : '-',
                ];
            }

            return response()->json([
                'status'      => 'success',
                'ledger_name' => strtoupper($ledgerName ?: 'LEDGER'),
                'companies'   => array_values($companies),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 🔥 GET HEAD OF ACCOUNT HISTORY (Company -> Child Ledgers -> Vouchers)
     */
    public function getHeadOfAccountHistory(Request $request)
    {
        try {
            $hoaName = trim((string) $request->input('head_of_account', ''));
            if ($hoaName === '') {
                return response()->json(['status' => 'error', 'message' => 'Head of Account is required.'], 400);
            }

            // Same Head of Account name wale sabhi company-wise ledger_codes nikaalein
            $matchingCodes = DB::table('ledgers')
                ->whereRaw('LOWER(TRIM(ledger_name)) = ?', [strtolower($hoaName)])
                ->pluck('ledger_code')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $query = DebitVoucher::with('company')
                ->where(function ($q) use ($matchingCodes, $hoaName) {
                    if (!empty($matchingCodes)) {
                        $q->whereIn('head_of_account', $matchingCodes);
                    }
                    $q->orWhereRaw('LOWER(TRIM(head_of_account)) = ?', [strtolower($hoaName)]);
                });

            if (!$this->applyHistoryModalScope($query, auth()->user())) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized access.'], 403);
            }

            $vouchers = $query->orderByRaw('CAST(dv_no AS UNSIGNED) DESC')
                ->orderBy('id', 'desc')
                ->get();

            $childIds = $vouchers->pluck('tbl_ledger_id')->filter()->unique()->values()->toArray();
            $childLedgerMap = !empty($childIds)
                ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->get(['id', 'ledger_name', 'ledger_code'])->keyBy('id')
                : collect();

            $paidToIds     = $vouchers->pluck('paid_to')->filter()->unique()->values()->toArray();
            $paidToNameMap = $this->resolvePaidToDisplayMap($paidToIds);
            $prepIds     = $vouchers->pluck('emp_id')->filter()->unique()->values()->toArray();
            $prepNameMap = $this->resolvePaidToDisplayMap($prepIds);

            $companies = [];

            foreach ($vouchers as $v) {
                $compId   = $v->company_id ?? 0;
                $compName = $v->company->company_name ?? 'Unknown Company';

                $child = $v->tbl_ledger_id ? ($childLedgerMap[$v->tbl_ledger_id] ?? null) : null;
                $ledKey  = $child ? ('L_' . $child->id) : 'L_GENERAL';
                $ledName = $child ? strtoupper((string) $child->ledger_name) : 'GENERAL / UNSPECIFIED LEDGER';
                $ledCode = $child ? strtoupper((string) $child->ledger_code) : '';

                if (!isset($companies[$compId])) {
                    $companies[$compId] = [
                        'company_id'   => $compId,
                        'company_name' => strtoupper($compName),
                        'ledgers'      => [],
                    ];
                }

                if (!isset($companies[$compId]['ledgers'][$ledKey])) {
                    $companies[$compId]['ledgers'][$ledKey] = [
                        'ledger_key'  => $ledKey,
                        'ledger_name' => $ledName,
                        'ledger_code' => $ledCode,
                        'vouchers'    => [],
                    ];
                }

                $rawPaidTo     = trim((string) ($v->paid_to ?? ''));
                $paidToDisplay = $rawPaidTo !== '' ? ($paidToNameMap[$rawPaidTo] ?? $rawPaidTo) : 'N/A';

                $companies[$compId]['ledgers'][$ledKey]['vouchers'][] = [
                    'id'               => $v->id,
                    'dv_no'            => $v->dv_no ?? 'N/A',
                    'voucher_date_raw' => $v->voucher_date ? date('Y-m-d', strtotime($v->voucher_date)) : '',
                    'voucher_date'     => $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-',
                    'paid_to'          => $rawPaidTo ?: 'N/A',
                    'paid_to_display'  => $paidToDisplay,
                    'payment_mode'     => strtoupper((string) ($v->payment_mode ?? 'CASH')),
                    'status'           => ucfirst((string) ($v->status ?? 'pending')),
                    'amount'           => round((float) ($v->amount ?? 0), 2),
                    'prepared_by'      => !empty($v->emp_id) ? ($prepNameMap[$v->emp_id] ?? strtoupper((string) $v->emp_id)) : '-',
                ];
            }

            $result = array_values(array_map(function ($c) {
                $c['ledgers'] = array_values($c['ledgers']);
                return $c;
            }, $companies));

            return response()->json([
                'status'          => 'success',
                'head_of_account' => strtoupper($hoaName),
                'companies'       => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function dispatchBackupMail(DebitVoucher $voucher, string $action): void
    {
        $user = auth()->user();
        $actorName = $user
            ? ($user->full_name ?? $user->name ?? $user->member_id ?? 'User #' . $user->id)
            : 'System';

        \App\Jobs\SendDebitVoucherBackupJob::dispatch((int) $voucher->id, $action, (string) $actorName);
    }

    /**
     * 🔥 GET MEMBER COMMISSION, ADVANCE & SITE VISIT STATS (Live for DV Form)
     */
    public function getMemberStats(Request $request)
    {
        try {
            $paidTo = trim((string) $request->input('q', ''));
            if ($paidTo === '') {
                return response()->json(['status' => 'error', 'message' => 'Member is required.'], 400);
            }

            $voucherDate = $request->input('voucher_date') ?: now()->toDateString();
            $service = new \App\Services\MemberCommissionService();
            $stats = $service->getMemberStats($paidTo, $voucherDate);

            return response()->json([
                'status' => 'success',
                'data'   => $stats,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 🔥 HANDLE MEMBER ADVANCE / COMMISSION / SITE VISIT ON DV STORE
     */
    private function handleMemberPaymentOnStore(Request $request, DebitVoucher $voucher): void
    {
        $treatedAs = strtolower(trim((string) $request->input('treated_as', '')));
        $paidTo    = (string) ($voucher->paid_to ?? '');

        if ($treatedAs !== 'member' && !str_contains(strtolower($paidTo), '[member]')) {
            return;
        }

        $service  = new \App\Services\MemberCommissionService();
        $memberId = $service->extractMemberId($paidTo);
        if ($memberId === '') return;

        $mode = strtolower(trim((string) $request->input('member_payment_mode', '')));
        if (!in_array($mode, ['advance', 'commission', 'site_visit', 'tds'], true)) {
            $childName = !empty($voucher->tbl_ledger_id)
                ? (string) DB::table('tbl_ledgers')->where('id', $voucher->tbl_ledger_id)->value('ledger_name')
                : '';
            $ledgerLower = strtolower((string) ($voucher->head_of_account ?? '') . ' ' . $childName);
            if (str_contains($ledgerLower, 'tds')) {
                $mode = 'tds';
            } elseif (str_contains($ledgerLower, 'site visit')) {
                $mode = 'site_visit';
            } elseif (str_contains($ledgerLower, 'advance') || str_contains($ledgerLower, 'loan')) {
                $mode = 'advance';
            } elseif (str_contains($ledgerLower, 'commission')) {
                $mode = 'commission';
            } else {
                return;
            }
        }

        $amountPaid = (float) ($voucher->amount ?? 0);
        $vDate      = $voucher->voucher_date ?: now()->toDateString();

        // CASE 1: ADVANCE COMMISSION (Reverse TDS on Amount Paid)
        if ($mode === 'advance' && $amountPaid > 0) {
            $tdsRule    = \App\Models\TdsSetting::getTdsRateForDate($vDate);
            $tdsPercent = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);

            $grossCommission = ($tdsPercent > 0 && $tdsPercent < 100 && $amountPaid > 0)
                ? round(($amountPaid * 100) / (100 - $tdsPercent), 2)
                : $amountPaid;
            $tdsAmount = round($grossCommission - $amountPaid, 2);

            if (\Illuminate\Support\Facades\Schema::hasTable('member_loans')) {
                DB::table('member_loans')->insert([
                    'company_id'       => $voucher->company_id,
                    'branch_id'        => $voucher->branch_id,
                    'loan_code'        => 'MADV-' . date('Ymd') . '-' . $voucher->id . '-' . rand(100, 999),
                    'member_id'        => $memberId,
                    'debit_voucher_id' => $voucher->id,
                    'total_amount'     => $amountPaid,
                    'paid_amount'      => 0.00,
                    'remaining_amount' => $amountPaid,
                    'status'           => 'active',
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
                \App\Models\MemberCommissionPayout::create([
                    'debit_voucher_id'   => $voucher->id,
                    'company_id'         => $voucher->company_id,
                    'branch_id'          => $voucher->branch_id,
                    'member_id'          => $memberId,
                    'payout_type'        => 'advance',
                    'commission_settled' => 0,
                    'advance_cut'        => 0,
                    'amount_paid'        => $amountPaid,
                    'tds_percent'        => $tdsPercent,
                    'tds_amount'         => $tdsAmount,
                    'gross_commission'   => $grossCommission,
                    'payout_date'        => $vDate,
                    'status'             => 'active',
                ]);
            }
            return;
        }

        // CASE 2: COMMISSION PAYMENT (Reverse TDS on Amount Paid ONLY + FIFO Advance Cut without TDS)
        if ($mode === 'commission') {
            $advanceCut        = max(0, (float) $request->input('member_advance_cut', 0));
            $commissionSettled = round($amountPaid + $advanceCut, 2);

            $tdsRule    = \App\Models\TdsSetting::getTdsRateForDate($vDate);
            $tdsPercent = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);

            $grossCommission = ($tdsPercent > 0 && $tdsPercent < 100 && $amountPaid > 0)
                ? round(($amountPaid * 100) / (100 - $tdsPercent), 2)
                : $amountPaid;
            $tdsAmount = round($grossCommission - $amountPaid, 2);

            \App\Models\MemberCommissionPayout::create([
                'debit_voucher_id'   => $voucher->id,
                'company_id'         => $voucher->company_id,
                'branch_id'          => $voucher->branch_id,
                'member_id'          => $memberId,
                'payout_type'        => 'commission',
                'commission_settled' => $commissionSettled,
                'advance_cut'        => $advanceCut,
                'amount_paid'        => $amountPaid,
                'tds_percent'        => $tdsPercent,
                'tds_amount'         => $tdsAmount,
                'gross_commission'   => $grossCommission,
                'payout_date'        => $vDate,
                'status'             => 'active',
            ]);

            // FIFO Advance Deduction (No TDS on Advance Cut)
            if ($advanceCut > 0 && \Illuminate\Support\Facades\Schema::hasTable('member_loans') && \Illuminate\Support\Facades\Schema::hasTable('member_loan_repayments')) {
                $amountCol = 'total_amount';
                $loans = DB::table('member_loans')
                    ->where('member_id', $memberId)
                    ->where('status', '!=', 'inactive')
                    ->orderBy('id', 'asc')
                    ->get();

                $remainingToCut = $advanceCut;
                $commMonth      = date('Y-m', strtotime($vDate));

                foreach ($loans as $loan) {
                    if ($remainingToCut <= 0) break;

                    $alreadyRepaid = (float) DB::table('member_loan_repayments')
                        ->where('member_loan_id', $loan->id)
                        ->where('status', '!=', 'inactive')
                        ->sum('amount_deducted');

                    $loanLeft = max(0, (float) ($loan->$amountCol ?? 0) - $alreadyRepaid);
                    if ($loanLeft <= 0) continue;

                    $deductNow = min($remainingToCut, $loanLeft);
                    DB::table('member_loan_repayments')->insert([
                        'member_loan_id'   => $loan->id,
                        'debit_voucher_id' => $voucher->id,
                        'commission_month' => $commMonth,
                        'deduction_date'   => $vDate,
                        'amount_deducted'  => $deductNow,
                        'status'           => 'active',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                    $remainingToCut = round($remainingToCut - $deductNow, 2);
                }

                // Agar advance cut total existing loan se zyada ho (minus advance allowed), toh last loan par adjust kar dein
                if ($remainingToCut > 0 && $loans->isNotEmpty()) {
                    DB::table('member_loan_repayments')->insert([
                        'member_loan_id'   => $loans->last()->id,
                        'debit_voucher_id' => $voucher->id,
                        'commission_month' => $commMonth,
                        'deduction_date'   => $vDate,
                        'amount_deducted'  => $remainingToCut,
                        'status'           => 'active',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }
            return;
        }

        // CASE 3: SITE VISIT PAYMENT
        if ($mode === 'site_visit' && $amountPaid > 0) {
            \App\Models\MemberCommissionPayout::create([
                'debit_voucher_id'   => $voucher->id,
                'company_id'         => $voucher->company_id,
                'branch_id'          => $voucher->branch_id,
                'member_id'          => $memberId,
                'payout_type'        => 'site_visit',
                'commission_settled' => $amountPaid,
                'advance_cut'        => 0,
                'amount_paid'        => $amountPaid,
                'tds_percent'        => 0,
                'tds_amount'         => 0,
                'gross_commission'   => $amountPaid,
                'payout_date'        => $vDate,
                'status'             => 'active',
            ]);
        }

        // CASE 4: MEMBER TDS PAYMENT
        if ($mode === 'tds' && $amountPaid > 0) {
            \App\Models\MemberCommissionPayout::create([
                'debit_voucher_id'   => $voucher->id,
                'company_id'         => $voucher->company_id,
                'branch_id'          => $voucher->branch_id,
                'member_id'          => $memberId,
                'payout_type'        => 'tds',
                'commission_settled' => 0,
                'advance_cut'        => 0,
                'amount_paid'        => $amountPaid,
                'tds_percent'        => 0,
                'tds_amount'         => 0,
                'gross_commission'   => 0,
                'payout_date'        => $vDate,
                'status'             => 'active',
            ]);
        }
    }

    /**
     * 🔥 PRINT HISTORY (Paid To | Child Ledger | Head of Account)
     * Uses <x-print-header>, Company Watermark, Page X of Y, No Status/Action cols, No Blank Page
     */
    public function printHistory(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        if (!$user) abort(401, 'Unauthorized');

        $type     = strtolower(trim((string) $request->input('type', '')));
        $fromDate = trim((string) $request->input('from_date', ''));
        $toDate   = trim((string) $request->input('to_date', ''));

        $reportTitle = 'Debit Voucher History';
        $blocks      = []; // Har block = ['company' => Company, 'branch' => ?Branch, 'subtitle' => string, 'mode' => 'person'|'ledger', 'sections' => [...]]
        $allVouchersForSign = collect();

        // ==========================================================
        // 1. PAID TO (PERSON) HISTORY PRINT
        // ==========================================================
        if ($type === 'person') {
            $paidToRaw = trim((string) $request->input('paid_to', ''));
            $label     = trim((string) $request->input('label', '')) ?: $paidToRaw;
            $reportTitle = 'Payment History: ' . strtoupper($label);

            $linkedIds = $this->resolveAllLinkedIds($paidToRaw);
            $query = DebitVoucher::with(['company', 'branch'])
                ->where(function ($q) use ($linkedIds, $paidToRaw) {
                    $q->whereIn('paid_to', $linkedIds);
                    foreach ($linkedIds as $lid) {
                        $q->orWhere('paid_to', 'LIKE', "%{$lid}%");
                    }
                    $q->orWhere('paid_to', $paidToRaw);
                });

            if (!$this->applyHistoryModalScope($query, $user)) {
                abort(403, 'Unauthorized access.');
            }
            if ($fromDate !== '') $query->whereDate('voucher_date', '>=', $fromDate);
            if ($toDate !== '')   $query->whereDate('voucher_date', '<=', $toDate);

            $vouchers  = $query->orderBy('voucher_date', 'desc')->orderBy('id', 'desc')->get();
            $allVouchersForSign = $vouchers;
            $prepIds     = $vouchers->pluck('emp_id')->filter()->unique()->values()->toArray();
            $prepNameMap = $this->resolvePaidToDisplayMap($prepIds);
            $ledgerMap = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');
            $childIds = $vouchers->pluck('tbl_ledger_id')->filter()->unique()->values()->toArray();
            $childLedgerMap = !empty($childIds)
                ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->pluck('ledger_name', 'id')
                : collect();

            $sectionMeta = [
                'salary'     => ['title' => 'Salary',            'type' => 'salary'],
                'commission' => ['title' => 'Commission',        'type' => 'commission'],
                'tds'        => ['title' => 'TDS Payment',       'type' => 'standard'],
                'loan'       => ['title' => 'Loan / Advance',    'type' => 'standard'],
                'vendor'     => ['title' => 'Vendor Payment',    'type' => 'standard'],
                'landowner'  => ['title' => 'Landowner Payment', 'type' => 'standard'],
                'other'      => ['title' => 'Other Payments',    'type' => 'standard'],
            ];

            $grouped = [];
            foreach ($vouchers as $v) {
                $compId = $v->company_id ?? 1;
                if (!isset($grouped[$compId])) {
                    $grouped[$compId] = [
                        'company'  => $v->company ?: Company::find($compId),
                        'branch'   => $v->branch ?: null,
                        'subtitle' => strtoupper($label),
                        'mode'     => 'person',
                        'sections' => [],
                    ];
                }

                $ledgerName  = (string) ($ledgerMap[$v->head_of_account] ?? $v->head_of_account ?? '');
                $ledgerLower = strtolower($ledgerName);
                $treatedAs   = strtolower((string) ($v->treated_as ?? ''));

                if (str_contains($ledgerLower, 'salary')) $secKey = 'salary';
                elseif (str_contains($ledgerLower, 'tds') || str_contains(strtolower((string) ($childLedgerMap[$v->tbl_ledger_id] ?? '')), 'tds')) {
                    $secKey = 'tds';
                } elseif (str_contains($ledgerLower, 'loan') || str_contains($ledgerLower, 'advance')) $secKey = 'loan';
                elseif ($treatedAs === 'vendor' || str_contains($ledgerLower, 'vendor')) $secKey = 'vendor';
                elseif ($treatedAs === 'agent' || str_contains($ledgerLower, 'commission')) $secKey = 'commission';
                elseif ($treatedAs === 'landowner' || str_contains($ledgerLower, 'land owner') || str_contains($ledgerLower, 'land purchase')) $secKey = 'landowner';
                else $secKey = 'other';

                if (!isset($grouped[$compId]['sections'][$secKey])) {
                    $grouped[$compId]['sections'][$secKey] = [
                        'title'    => $sectionMeta[$secKey]['title'],
                        'type'     => $sectionMeta[$secKey]['type'],
                        'vouchers' => [],
                    ];
                }

                $amountPaid = (float) ($v->amount ?? 0);
                if ($secKey === 'salary') {
                    $cutAmount  = (float) ($v->salary_cut_amount ?? $v->cut_amount ?? 0);
                    $payableSal = (float) ($v->payable_salary ?? 0);
                    $actualAmount = $payableSal > 0 ? $payableSal : ($amountPaid + $cutAmount);
                } else {
                    $cutAmount    = (float) ($v->cut_amount ?? $v->deduction_amount ?? $v->tds_amount ?? 0);
                    $actualAmount = (float) ($v->actual_amount ?? $v->gross_amount ?? ($amountPaid + $cutAmount));
                }

                $grouped[$compId]['sections'][$secKey]['vouchers'][] = [
                    'dv_no'           => $v->dv_no ?? 'N/A',
                    'head_of_account' => strtoupper($ledgerName ?: 'N/A'),
                    'ledger_name'     => $v->tbl_ledger_id ? strtoupper((string) ($childLedgerMap[$v->tbl_ledger_id] ?? '-')) : '-',
                    'voucher_date'    => $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-',
                    'actual_amount'   => round($actualAmount, 2),
                    'cut_amount'      => round($cutAmount, 2),
                    'amount_paid'     => round($amountPaid, 2),
                    'status'          => strtolower((string) ($v->status ?? 'pending')),
                    'prepared_by'     => !empty($v->emp_id) ? ($prepNameMap[$v->emp_id] ?? strtoupper((string) $v->emp_id)) : '-',
                ];
            }

            foreach ($grouped as $g) {
                $g['sections'] = array_values($g['sections']);
                $blocks[] = $g;
            }
        }

        // ==========================================================
        // 2. CHILD LEDGER HISTORY PRINT
        // ==========================================================
        elseif ($type === 'ledger') {
            $ledgerId   = $request->input('tbl_ledger_id');
            $ledgerName = trim((string) $request->input('ledger_name', ''));
            $reportTitle = 'Ledger History: ' . strtoupper($ledgerName ?: 'LEDGER');

            $matchingIds = [];
            if ($ledgerName !== '') {
                $matchingIds = DB::table('tbl_ledgers')
                    ->whereRaw('LOWER(TRIM(ledger_name)) = ?', [strtolower($ledgerName)])
                    ->pluck('id')->toArray();
            }
            if (!empty($ledgerId) && !in_array((int) $ledgerId, $matchingIds, true)) {
                $matchingIds[] = (int) $ledgerId;
            }

            $query = DebitVoucher::with(['company', 'branch'])->whereIn('tbl_ledger_id', $matchingIds);
            if (!$this->applyHistoryModalScope($query, $user)) {
                abort(403, 'Unauthorized access.');
            }
            if ($fromDate !== '') $query->whereDate('voucher_date', '>=', $fromDate);
            if ($toDate !== '')   $query->whereDate('voucher_date', '<=', $toDate);

            $vouchers      = $query->orderByRaw('CAST(dv_no AS UNSIGNED) DESC')->orderBy('id', 'desc')->get();
            $allVouchersForSign = $vouchers;
            $prepIds     = $vouchers->pluck('emp_id')->filter()->unique()->values()->toArray();
            $prepNameMap = $this->resolvePaidToDisplayMap($prepIds);
            $paidToIds     = $vouchers->pluck('paid_to')->filter()->unique()->values()->toArray();
            $paidToNameMap = $this->resolvePaidToDisplayMap($paidToIds);
            $hoaMap = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');

            $grouped = [];
            foreach ($vouchers as $v) {
                $compId = $v->company_id ?? 1;
                if (!isset($grouped[$compId])) {
                    $grouped[$compId] = [
                        'company'  => $v->company ?: Company::find($compId),
                        'branch'   => $v->branch ?: null,
                        'subtitle' => 'LEDGER: ' . strtoupper($ledgerName ?: 'N/A'),
                        'banner_left'  => 'HEAD OF ACCOUNT: ' . strtoupper((string) ($hoaMap[$v->head_of_account] ?? $v->head_of_account ?? 'N/A')),
                        'banner_right' => 'LEDGER: ' . strtoupper($ledgerName ?: 'N/A'),
                        'mode'     => 'ledger',
                        'vouchers' => [],
                    ];
                }
                $rawPaidTo = trim((string) ($v->paid_to ?? ''));
                $grouped[$compId]['vouchers'][] = [
                    'dv_no'           => $v->dv_no ?? 'N/A',
                    'voucher_date'    => $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-',
                    'paid_to_display' => $rawPaidTo !== '' ? ($paidToNameMap[$rawPaidTo] ?? $rawPaidTo) : 'N/A',
                    'payment_mode'    => strtoupper((string) ($v->payment_mode ?? 'CASH')),
                    'amount'          => round((float) ($v->amount ?? 0), 2),
                    'status'          => strtolower((string) ($v->status ?? 'pending')),
                    'prepared_by'     => !empty($v->emp_id) ? ($prepNameMap[$v->emp_id] ?? strtoupper((string) $v->emp_id)) : '-'
                ];
            }
            $blocks = array_values($grouped);
        }

        // ==========================================================
        // 3. HEAD OF ACCOUNT HISTORY PRINT (Har Child Ledger Naye Page Se)
        // ==========================================================
        elseif ($type === 'hoa') {
            $hoaName     = trim((string) $request->input('head_of_account', ''));
            $reportTitle = 'Head of Account: ' . strtoupper($hoaName);

            $matchingCodes = DB::table('ledgers')
                ->whereRaw('LOWER(TRIM(ledger_name)) = ?', [strtolower($hoaName)])
                ->pluck('ledger_code')->filter()->unique()->values()->toArray();

            $query = DebitVoucher::with(['company', 'branch'])
                ->where(function ($q) use ($matchingCodes, $hoaName) {
                    if (!empty($matchingCodes)) $q->whereIn('head_of_account', $matchingCodes);
                    $q->orWhereRaw('LOWER(TRIM(head_of_account)) = ?', [strtolower($hoaName)]);
                });

            if (!$this->applyHistoryModalScope($query, $user)) {
                abort(403, 'Unauthorized access.');
            }
            if ($fromDate !== '') $query->whereDate('voucher_date', '>=', $fromDate);
            if ($toDate !== '')   $query->whereDate('voucher_date', '<=', $toDate);

            $vouchers = $query->orderByRaw('CAST(dv_no AS UNSIGNED) DESC')->orderBy('id', 'desc')->get();
            $allVouchersForSign = $vouchers;
            $prepIds     = $vouchers->pluck('emp_id')->filter()->unique()->values()->toArray();
            $prepNameMap = $this->resolvePaidToDisplayMap($prepIds);

            $childIds = $vouchers->pluck('tbl_ledger_id')->filter()->unique()->values()->toArray();
            $childLedgerMap = !empty($childIds)
                ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->get(['id', 'ledger_name', 'ledger_code'])->keyBy('id')
                : collect();

            $paidToIds     = $vouchers->pluck('paid_to')->filter()->unique()->values()->toArray();
            $paidToNameMap = $this->resolvePaidToDisplayMap($paidToIds);

            // Har (Company + Child Ledger) ka alag page block banega
            $grouped = [];
            foreach ($vouchers as $v) {
                $compId  = $v->company_id ?? 1;
                $child   = $v->tbl_ledger_id ? ($childLedgerMap[$v->tbl_ledger_id] ?? null) : null;
                $ledKey  = $compId . '_' . ($child ? $child->id : 'GEN');
                $ledName = $child ? strtoupper((string) $child->ledger_name) : 'GENERAL / UNSPECIFIED LEDGER';
                $ledCode = $child && !empty($child->ledger_code) ? ' (' . strtoupper((string) $child->ledger_code) . ')' : '';

                if (!isset($grouped[$ledKey])) {
                    $grouped[$ledKey] = [
                        'company'  => $v->company ?: Company::find($compId),
                        'branch'   => $v->branch ?: null,
                        'subtitle' => 'HEAD OF ACCOUNT: ' . strtoupper($hoaName) . '  |  LEDGER: ' . $ledName . $ledCode,
                        'banner_left'  => 'HEAD OF ACCOUNT: ' . strtoupper($hoaName),
                        'banner_right' => 'LEDGER: ' . $ledName . $ledCode,
                        'mode'     => 'ledger',
                        'vouchers' => [],
                    ];
                }

                $rawPaidTo = trim((string) ($v->paid_to ?? ''));
                $grouped[$ledKey]['vouchers'][] = [
                    'dv_no'           => $v->dv_no ?? 'N/A',
                    'voucher_date'    => $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-',
                    'paid_to_display' => $rawPaidTo !== '' ? ($paidToNameMap[$rawPaidTo] ?? $rawPaidTo) : 'N/A',
                    'payment_mode'    => strtoupper((string) ($v->payment_mode ?? 'CASH')),
                    'amount'          => round((float) ($v->amount ?? 0), 2),
                    'status'          => strtolower((string) ($v->status ?? 'pending')),
                    'prepared_by'     => !empty($v->emp_id) ? ($prepNameMap[$v->emp_id] ?? strtoupper((string) $v->emp_id)) : '-',
                ];
            }
            $blocks = array_values($grouped);
        }

        $firstApproverId = $allVouchersForSign->pluck('approved_by')->filter()->first();
        $firstAuthId     = $allVouchersForSign->pluck('authorized_signatory')->filter()->first();

        $signLookup = array_values(array_filter([$firstApproverId, $firstAuthId]));
        $signMap    = !empty($signLookup) ? $this->resolvePaidToDisplayMap($signLookup) : [];

        $approvedByLabel    = $firstApproverId ? ($signMap[$firstApproverId] ?? strtoupper((string) $firstApproverId)) : '-';
        $authSignatoryLabel = $firstAuthId ? ($signMap[$firstAuthId] ?? strtoupper((string) $firstAuthId)) : '-';

        return view('admin.debit_vouchers.print_history', compact(
            'type',
            'reportTitle',
            'blocks',
            'fromDate',
            'toDate',
            'approvedByLabel',
            'authSignatoryLabel'
        ));
    }
}
