<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ledger;
use App\Models\TblLedger; // Child model import
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Company;
use App\Models\Branch;


class LedgerController extends Controller
{
    public function index(Request $request)
    {
        // 🟢 Fetch parent ledgers with their child ledgers & count
        $query = Ledger::with(['childLedgers:id,head_of_account_id,ledger_name,ledger_code,status'])
            ->withCount('childLedgers')
            ->orderBy('id', 'desc');

        $totalData = Ledger::count();
        $totalFiltered = $query->count();

        // Datatables pagination logic
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        $ledgers = $query->get();

        $data = $ledgers->map(function ($l) {
            $l->child_ledger_count = $l->child_ledgers_count ?? 0;
            return $l;
        });

        $context = $this->getGlobalContext();
        $canForceDelete = $this->hasModuleAdminPower($context, 'ledger');

        return response()->json([
            "draw"             => intval($request->input('draw')),
            "recordsTotal"     => $totalData,
            "recordsFiltered"  => $totalFiltered,
            "data"             => $data,
            "can_force_delete" => $canForceDelete
        ]);
    }

    private function getNextLedgerCode($companyId = null): string
    {
        $companyCode = 'ABDPL';
        if (!empty($companyId)) {
            $company = Company::find($companyId);
            if ($company && !empty($company->company_code)) {
                $companyCode = strtoupper(trim($company->company_code));
            }
        }

        $prefix = $companyCode . '-LED/';

        $lastLedger = Ledger::withTrashed()
            ->where('ledger_code', 'LIKE', $prefix . '%')
            ->orderByRaw("CAST(SUBSTRING_INDEX(ledger_code, '/', -1) AS UNSIGNED) DESC")
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($lastLedger && preg_match('/\/(\d+)$/', $lastLedger->ledger_code, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        return $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function generateCode(Request $request)
    {
        $companyCode = 'ABDPL';
        if ($request->filled('company_id')) {
            $company = Company::find($request->company_id);
            if ($company && !empty($company->company_code)) {
                $companyCode = strtoupper(trim($company->company_code));
            }
        }

        $prefix = $companyCode . '-LED/';

        $lastLedger = Ledger::withTrashed()
            ->where('ledger_code', 'LIKE', $prefix . '%')
            ->orderByRaw("CAST(SUBSTRING_INDEX(ledger_code, '/', -1) AS UNSIGNED) DESC")
            ->first();

        $nextSeq = 1;
        if ($lastLedger && preg_match('/\/(\d+)$/', $lastLedger->ledger_code, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        $code = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
        return response()->json(['status' => 'success', 'code' => $code]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'ledger_name'      => 'required|string',
            'company_id'       => 'required|exists:companies,id',
            'branch_id'        => 'nullable|exists:branches,id',
            'applicable_for'   => 'nullable|array',
            'applicable_for.*' => 'string',
        ]);

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $canAddDirect = ($context && $context->is_god) || in_array('ledger_add_direct', $perms);
        $canAddRequest = in_array('ledger_add_request', $perms);

        if ($canAddDirect) {
            $status = $request->status ?? 'Active';
        } elseif ($canAddRequest) {
            $status = 'Pending';
        } else {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access'], 403);
        }

        // 🔥 FIFO LOCK: Ek time par sirf ek request ko series assign hogi (10 sec wait queue)
        $lockResult = DB::selectOne("SELECT GET_LOCK('ledger_series_fifo_lock', 10) AS is_locked");
        if (!$lockResult || (int) $lockResult->is_locked !== 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'System is busy assigning ledger codes. Please try again.'
            ], 429);
        }

        DB::beginTransaction();
        try {
            // Fresh final code lock ke andar generate hoga (Frontend code sirf preview tha)
            // Fresh final code lock ke andar selected company ke code se generate hoga
            $finalLedgerCode = $this->getNextLedgerCode($request->company_id);

            $data = $request->only(['ledger_name', 'description', 'from_date', 'to_date']);
            $data['ledger_code'] = $finalLedgerCode;
            $data['company_id']  = $request->company_id ?: null;
            $data['branch_id']   = $request->filled('branch_id') ? $request->branch_id : null;
            $data['phase_id']    = $request->has('add_phase_toggle') ? $request->phase_id : null;

            $data['status']      = $status;

            // 1. Create Parent Head of Account
            $ledger = Ledger::create($data);

            // 2. Save Child Ledgers with Strict Sequential FIFO Codes
            if ($request->has('child_ledgers')) {
                $childLedgersData = json_decode($request->child_ledgers, true);
                if (is_array($childLedgersData)) {
                    $childSeq = 1;
                    foreach ($childLedgersData as $child) {
                        $cName = trim($child['name'] ?? '');
                        if ($cName !== '') {
                            $childStatus = $canAddDirect ? ($child['status'] ?? 'active') : 'pending';
                            $finalChildCode = strtoupper($finalLedgerCode . '-' . $childSeq);

                            $childApplicable = (!empty($child['applicable_for']) && is_array($child['applicable_for']))
                                ? array_values(array_unique($child['applicable_for']))
                                : null;

                            $ledger->childLedgers()->create([
                                'ledger_name'    => $cName,
                                'ledger_code'    => $finalChildCode,
                                'applicable_for' => $childApplicable,
                                'description' => trim($child['description'] ?? '') ?: null,
                                'status'         => $childStatus,
                            ]);
                            $childSeq++;
                        }
                    }
                }
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => "Master Ledger ({$finalLedgerCode}) & Child Ledgers Created!",
                'data'    => $ledger
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        } finally {
            DB::select("SELECT RELEASE_LOCK('ledger_series_fifo_lock')");
        }
    }

    public function show($id)
    {
        $ledger = Ledger::with(['phase', 'company', 'branch', 'childLedgers'])->findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $ledger]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'ledger_name'      => 'required|string',
            'company_id'       => 'required|exists:companies,id',
            'branch_id'        => 'nullable|exists:branches,id',
            'applicable_for'   => 'nullable|array',
            'applicable_for.*' => 'string',
        ]);

        // 🔥 Row-specific FIFO lock taaki same ledger par 2 concurrent updates na takrayein
        $lockName = 'ledger_update_fifo_' . (int) $id;
        $lockResult = DB::selectOne("SELECT GET_LOCK(?, 10) AS is_locked", [$lockName]);
        if (!$lockResult || (int) $lockResult->is_locked !== 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This ledger is currently being updated by another user. Please retry.'
            ], 429);
        }

        DB::beginTransaction();
        try {
            // Parent row lock karein (Parent ka ledger_code kabhi change nahi hoga)
            $ledger = Ledger::where('id', $id)->lockForUpdate()->firstOrFail();

            $data = $request->only(['ledger_name', 'description', 'from_date', 'to_date', 'status']);
            $data['company_id'] = $request->company_id ?: null;
            $data['branch_id']  = $request->filled('branch_id') ? $request->branch_id : null;
            $data['phase_id']   = $request->has('add_phase_toggle') ? $request->phase_id : null;


            $currentStatus = $request->status ?? $ledger->status;
            $data['status'] = $currentStatus;

            $ledger->update($data);

            // Sync Child Ledgers with Row Lock & Safe Sequence
            if ($request->has('child_ledgers')) {
                $childLedgersData = json_decode($request->child_ledgers, true);
                if (is_array($childLedgersData)) {
                    $existingChildren = $ledger->childLedgers()->lockForUpdate()->get()->keyBy('id');

                    // Highest existing child suffix nikal lo (e.g., ABDPL-LED/005-4 -> 4)
                    $maxChildSeq = 0;
                    foreach ($existingChildren as $ec) {
                        if (preg_match('/-(\d+)$/', $ec->ledger_code, $m)) {
                            $maxChildSeq = max($maxChildSeq, (int) $m[1]);
                        }
                    }

                    $keptIds = [];
                    foreach ($childLedgersData as $child) {
                        $cName = trim($child['name'] ?? '');
                        if ($cName === '') {
                            continue;
                        }

                        $childStatus = $child['status'] ?? 'active';
                        $childId = !empty($child['id']) ? (int) $child['id'] : null;

                        $childApplicable = (!empty($child['applicable_for']) && is_array($child['applicable_for']))
                            ? array_values(array_unique($child['applicable_for']))
                            : null;

                        if ($childId && $existingChildren->has($childId)) {
                            $childLedger = $existingChildren->get($childId);
                            $childLedger->update([
                                'ledger_name'    => $cName,
                                'applicable_for' => $childApplicable,
                                'description' => trim($child['description'] ?? '') ?: null,
                                'status'         => $childStatus,
                            ]);
                            $keptIds[] = $childLedger->id;
                        } else {
                            $maxChildSeq++;
                            $newChildCode = strtoupper($ledger->ledger_code . '-' . $maxChildSeq);

                            $newChild = $ledger->childLedgers()->create([
                                'ledger_name'    => $cName,
                                'ledger_code'    => $newChildCode,
                                'applicable_for' => $childApplicable,
                                'description' => trim($child['description'] ?? '') ?: null,
                                'status'         => $childStatus,
                            ]);
                            $keptIds[] = $newChild->id;
                        }
                    }

                    // Jo rows remove ki gayi hain unhe delete karein
                    if (empty($keptIds)) {
                        $ledger->childLedgers()->delete();
                    } else {
                        $ledger->childLedgers()->whereNotIn('id', $keptIds)->delete();
                    }
                }
            }

            // Agar Parent Inactive hua to bacche bhi inactive
            if ($currentStatus === 'Inactive') {
                $ledger->childLedgers()->update(['status' => 'inactive']);
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Ledger Master Updated Successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        } finally {
            DB::select("SELECT RELEASE_LOCK(?)", [$lockName]);
        }
    }

    public function destroy($id)
    {
        $ledger = Ledger::findOrFail($id);
        $ledger->delete(); // child ledgers will cascade delete automatically due to DB foreign key constraint
        return response()->json(['status' => 'success', 'message' => 'Ledger Master Deleted Successfully!']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $canDelete = $this->hasModuleAdminPower($context, 'ledger') || in_array('ledger_delete', $perms);

        if (!$canDelete) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized: Delete permission required.'], 403);
        }

        // Soft Delete (deleted_at set hoga, data safe rahega)
        Ledger::whereIn('id', $request->ids)->delete();

        return response()->json(['status' => 'success', 'message' => 'Selected Ledgers moved to trash (Soft Deleted)!']);
    }

    public function bulkForceDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);

        $context = $this->getGlobalContext();

        // Sirf Admin / CEO / Developer ya Privileged Employee (Admin power wale) hi permanently delete kar sakte hain
        if (!$this->hasModuleAdminPower($context, 'ledger')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized: Only Admin or Privileged Staff can permanently delete!'], 403);
        }

        // Hard Delete (DB se permanently remove + child ledgers cascade delete honge)
        Ledger::withTrashed()->whereIn('id', $request->ids)->forceDelete();

        return response()->json(['status' => 'success', 'message' => 'Selected Ledgers Permanently Deleted!']);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['action' => 'required|in:approve,reject']);
        $ledger = Ledger::findOrFail($id);
        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];

        DB::beginTransaction();
        try {
            if ($request->action === 'approve') {
                if (!$context || (!$context->is_god && !in_array('ledger_appr', $perms))) {
                    return response()->json(['message' => 'Unauthorized'], 403);
                }
                $ledger->update(['status' => 'Active']);
                $ledger->childLedgers()->where('status', 'pending')->update(['status' => 'active']);
                $msg = "Ledger Master Approved!";
            } else {
                if (!$context || (!$context->is_god && !in_array('ledger_rej', $perms))) {
                    return response()->json(['message' => 'Unauthorized'], 403);
                }
                $ledger->update(['status' => 'Inactive']);
                $ledger->childLedgers()->update(['status' => 'inactive']);
                $msg = "Ledger Master Rejected!";
            }
            DB::commit();
            return response()->json(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Something went wrong.'], 500);
        }
    }

    // =========================================================================
    // 🔥 COPY LEDGER MODULE APIs
    // =========================================================================

    public function getCopyCompanies()
    {
        $context = $this->getGlobalContext();
        $query = Company::where('status', 'active');

        if (!$context || !$context->can_select_all_companies) {
            $query->where('id', $context->company_id ?? auth()->user()->company_id ?? 0);
        }

        $companies = $query->orderBy('company_name', 'asc')
            ->get(['id', 'company_name', 'company_code', 'is_head']);

        return response()->json(['status' => 'success', 'data' => $companies]);
    }


    public function getCopyBranches(Request $request)
    {
        $companyId = $request->company_id;
        if (empty($companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $branches = Branch::where('company_id', $companyId)
            ->where('branch_status', 'active')
            ->orderBy('branch_name', 'asc')
            ->get(['id', 'branch_name', 'branch_code']);

        return response()->json(['status' => 'success', 'data' => $branches]);
    }

    public function getCopySourceLedgers(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'branch_id'  => 'nullable|exists:branches,id',
        ]);

        $company = Company::findOrFail($request->company_id);
        $branchId = $request->branch_id;

        $query = Ledger::with(['childLedgers' => function ($q) {
            $q->orderBy('id', 'asc');
        }]);

        // Purane ledgers jisme company_id NULL thi unhe Head Company (is_head=1 ya id=1) me include karein
        if ($company->is_head == 1 || $company->id == 1) {
            $query->where(function ($q) use ($company) {
                $q->where('company_id', $company->id)
                    ->orWhereNull('company_id');
            });
        } else {
            $query->where('company_id', $company->id);
        }

        // Branch filter: Head Office (null/empty) ya specific branch
        if (empty($branchId)) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchId);
        }

        $ledgers = $query->orderBy('id', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data'   => $ledgers
        ]);
    }

    public function copyStore(Request $request)
    {
        $request->validate([
            'target_company_id' => 'required|exists:companies,id',
            'target_branch_id'  => 'nullable|exists:branches,id',
            'mode'              => 'required|in:direct,request',
            'items'             => 'required|array|min:1',
            'items.*.id'        => 'required|exists:ledgers,id',
            'items.*.child_ids' => 'nullable|array',
            'applicable_for'   => 'nullable|array',
            'applicable_for.*' => 'string',
        ]);

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $canAddDirect  = ($context && $context->is_god) || in_array('ledger_add_direct', $perms);
        $canAddRequest = ($context && $context->is_god) || in_array('ledger_add_request', $perms);

        if ($request->mode === 'direct') {
            if (!$canAddDirect) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized: Direct copy permission required.'], 403);
            }
            $parentStatus = 'Active';
            $childStatus  = 'active';
        } else {
            if (!$canAddRequest && !$canAddDirect) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized: Request copy permission required.'], 403);
            }
            $parentStatus = 'Pending';
            $childStatus  = 'pending';
        }

        $targetCompany = Company::findOrFail($request->target_company_id);
        $targetBranchId = !empty($request->target_branch_id) ? (int) $request->target_branch_id : null;
        $companyCode = strtoupper(trim($targetCompany->company_code));
        $prefix = $companyCode . '-LED/';

        // 🔥 FIFO LOCK: Concurrent copy requests me code collision rokne ke liye
        $lockResult = DB::selectOne("SELECT GET_LOCK('ledger_series_fifo_lock', 10) AS is_locked");
        if (!$lockResult || (int) $lockResult->is_locked !== 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'System is busy assigning ledger codes. Please try again.'
            ], 429);
        }

        DB::beginTransaction();
        try {
            // Destination company ke prefix ka highest sequence nikal lo
            $lastLedger = Ledger::where('ledger_code', 'LIKE', $prefix . '%')
                ->orderByRaw("CAST(SUBSTRING_INDEX(ledger_code, '/', -1) AS UNSIGNED) DESC")
                ->lockForUpdate()
                ->first();

            $nextSeq = 1;
            if ($lastLedger && preg_match('/\/(\d+)$/', $lastLedger->ledger_code, $matches)) {
                $nextSeq = (int) $matches[1] + 1;
            }

            $copiedParents = 0;
            $copiedChildren = 0;

            foreach ($request->items as $item) {
                $sourceParent = Ledger::find($item['id']);
                if (!$sourceParent) {
                    continue;
                }

                $newParentCode = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
                $nextSeq++;

                $finalApplicableFor = $request->filled('applicable_for')
                    ? array_values(array_unique($request->applicable_for))
                    : ($sourceParent->applicable_for ?? null);

                $newParent = Ledger::create([
                    'ledger_name'    => $sourceParent->ledger_name,
                    'ledger_code'    => $newParentCode,

                    'description' => $sourceParent->description,
                    'company_id'     => $targetCompany->id,
                    'branch_id'      => $targetBranchId,
                    'phase_id'       => null,
                    'status'         => $parentStatus,
                ]);
                $copiedParents++;

                // Selected child ledgers copy karein
                $selectedChildIds = $item['child_ids'] ?? [];
                if (!empty($selectedChildIds)) {
                    $sourceChildren = TblLedger::where('head_of_account_id', $sourceParent->id)
                        ->whereIn('id', $selectedChildIds)
                        ->orderBy('id', 'asc')
                        ->get();

                    $overrideApplicable = $request->filled('applicable_for')
                        ? array_values(array_unique($request->applicable_for))
                        : null;

                    $childSeq = 1;
                    foreach ($sourceChildren as $child) {
                        $newChildCode = strtoupper($newParentCode . '-' . $childSeq);
                        $newParent->childLedgers()->create([
                            'ledger_name'    => $child->ledger_name,
                            'ledger_code'    => $newChildCode,
                            'description' => $child->description,
                            'applicable_for' => $overrideApplicable ?? ($child->applicable_for ?? null),
                            'status'         => $childStatus,
                        ]);
                        $childSeq++;
                        $copiedChildren++;
                    }
                }
            }

            DB::commit();

            $actionText = $request->mode === 'direct' ? 'Copied' : 'Requested';
            return response()->json([
                'status'  => 'success',
                'message' => "{$copiedParents} Head of Account(s) & {$copiedChildren} Child Ledger(s) {$actionText} Successfully to {$targetCompany->company_name}!"
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        } finally {
            DB::select("SELECT RELEASE_LOCK('ledger_series_fifo_lock')");
        }
    }

    // =========================================================================
    // 🔥 MOVE / SHIFT CHILD LEDGER TO ANOTHER HEAD OF ACCOUNT
    // =========================================================================

    public function getMoveTargets(Request $request)
    {
        $excludeId = $request->exclude_id;

        $query = Ledger::with('company:id,company_name,company_code')
            ->where('status', 'Active')
            ->orderBy('ledger_name', 'asc');

        if (!empty($excludeId)) {
            $query->where('id', '!=', $excludeId);
        }

        $targets = $query->get(['id', 'ledger_name', 'ledger_code', 'company_id']);

        return response()->json(['status' => 'success', 'data' => $targets]);
    }

    public function moveChildLedger(Request $request)
    {
        $request->validate([
            'child_ledger_id' => 'required|exists:tbl_ledgers,id',
            'target_head_id'  => 'required|exists:ledgers,id',
        ]);

        $context = $this->getGlobalContext();
        if (!$this->hasModuleAdminPower($context, 'ledger')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized: Only Admin or Privileged Staff can move child ledgers.'
            ], 403);
        }

        $lockName = 'ledger_move_fifo_' . (int) $request->target_head_id;
        $lockResult = DB::selectOne("SELECT GET_LOCK(?, 10) AS is_locked", [$lockName]);
        if (!$lockResult || (int) $lockResult->is_locked !== 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'System is busy. Please try again.'
            ], 429);
        }

        DB::beginTransaction();
        try {
            $child = TblLedger::where('id', $request->child_ledger_id)->lockForUpdate()->firstOrFail();
            $oldParent = Ledger::withTrashed()->find($child->head_of_account_id);
            $targetParent = Ledger::where('id', $request->target_head_id)->lockForUpdate()->firstOrFail();

            if ((int) $child->head_of_account_id === (int) $targetParent->id) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Child ledger is already under this Head of Account.'
                ], 422);
            }

            // 1. Target Head of Account me next child sequence code calculate karein
            $existingChildren = $targetParent->childLedgers()->lockForUpdate()->get();
            $maxSeq = 0;
            foreach ($existingChildren as $ec) {
                if (preg_match('/-(\d+)$/', $ec->ledger_code, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
            $newChildCode = strtoupper($targetParent->ledger_code . '-' . ($maxSeq + 1));

            // 2. Child ledger ko shift karein (ID 100% same rahegi)
            $child->update([
                'head_of_account_id' => $targetParent->id,
                'ledger_code'        => $newChildCode,
            ]);

            // 3. debit_vouchers me linked rows ka head_of_account sync karein (Name ya ID dono safe)
            $updatedVouchers = 0;
            if ($oldParent) {
                $updatedByName = DB::table('debit_vouchers')
                    ->where('tbl_ledger_id', $child->id)
                    ->where('head_of_account', $oldParent->ledger_name)
                    ->update(['head_of_account' => $targetParent->ledger_name]);

                $updatedById = DB::table('debit_vouchers')
                    ->where('tbl_ledger_id', $child->id)
                    ->where('head_of_account', (string) $oldParent->id)
                    ->update(['head_of_account' => (string) $targetParent->id]);

                $updatedVouchers = $updatedByName + $updatedById;
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "'{$child->ledger_name}' successfully moved to '{$targetParent->ledger_name}' ({$newChildCode}). {$updatedVouchers} voucher(s) synced!"
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        } finally {
            DB::select("SELECT RELEASE_LOCK(?)", [$lockName]);
        }
    }
}
