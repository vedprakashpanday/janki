<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ledger;
use App\Models\TblLedger; // Child model import
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LedgerController extends Controller
{
    public function index(Request $request)
    {
        // 🟢 Fetch parent ledgers with their child ledgers count
        $query = Ledger::withCount('childLedgers')->orderBy('id', 'desc');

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

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $data
        ]);
    }

    public function generateCode()
    {
        $lastLedger = Ledger::orderBy('id', 'desc')->first();
        $nextSeq = 1;

        if ($lastLedger && preg_match('/ABDPL-LED\/(\d+)/', $lastLedger->ledger_code, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        }

        $code = 'ABDPL-LED/' . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
        return response()->json(['status' => 'success', 'code' => $code]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'ledger_name' => 'required',
            'ledger_code' => 'required|unique:ledgers,ledger_code'
        ]);

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $canAddDirect = ($context && $context->is_god) || in_array('ledger_add_direct', $perms);
        $canAddRequest = in_array('ledger_add_request', $perms);

        $status = 'Pending';

        $data = $request->only(['ledger_name', 'ledger_code', 'from_date', 'to_date', 'status']);
        $data['phase_id'] = $request->has('add_phase_toggle') ? $request->phase_id : null;
        $data['company_id'] = $request->has('add_phase_toggle') ? $request->company_id : null;

        // Unified Context + RBAC Checks
        if ($canAddDirect) {
            $status = $request->status ?? 'Active';
        } elseif ($canAddRequest) {
            $status = 'Pending';
        } else {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access'], 403);
        }

        DB::beginTransaction();
        try {
            $data['status'] = $status;

            // 1. Create Parent Head of Account
            $ledger = Ledger::create($data);

            // 2. Save Child Ledgers (From dynamic rows)
            if ($request->has('child_ledgers')) {
                $childLedgersData = json_decode($request->child_ledgers, true);

                foreach ($childLedgersData as $child) {
                    if (!empty($child['name']) && !empty($child['code'])) {
                        // Agar main status pending hai toh child bhi pending rahega
                        $childStatus = $canAddDirect ? ($child['status'] ?? 'active') : 'pending';

                        $ledger->childLedgers()->create([
                            'ledger_name' => $child['name'],
                            'ledger_code' => strtoupper($child['code']),
                            'status'      => $childStatus,
                        ]);
                    }
                }
            }

            DB::commit();
            return response()->json([
                'status' => 'success',
                'message' => "Master Ledger & Child Ledgers Created!",
                'data' => $ledger
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        // Fetch Parent Ledger along with Phase, Company and its Child Ledgers
        $ledger = Ledger::with(['phase', 'company', 'childLedgers'])->findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $ledger]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'ledger_name' => 'required',
            'ledger_code' => 'required|unique:ledgers,ledger_code,' . $id
        ]);

        DB::beginTransaction();
        try {
            $ledger = Ledger::findOrFail($id);
            $data = $request->only(['ledger_name', 'ledger_code', 'from_date', 'to_date', 'status']);
            $data['phase_id'] = $request->has('add_phase_toggle') ? $request->phase_id : null;
            $data['company_id'] = $request->has('add_phase_toggle') ? $request->company_id : null;

            $currentStatus = $request->status ?? $ledger->status;
            $data['status'] = $currentStatus;

            $ledger->update($data);

            // Sync Child Ledgers
            if ($request->has('child_ledgers')) {
                $childLedgersData = json_decode($request->child_ledgers, true);
                $existingIds = [];

                foreach ($childLedgersData as $child) {
                    if (!empty($child['name']) && !empty($child['code'])) {
                        $childStatus = $child['status'] ?? 'active';

                        if (isset($child['id']) && $child['id'] != '') {
                            $childLedger = TblLedger::find($child['id']);
                            if ($childLedger) {
                                $childLedger->update([
                                    'ledger_name' => $child['name'],
                                    'ledger_code' => strtoupper($child['code']),
                                    'status'      => $childStatus,
                                ]);
                                $existingIds[] = $childLedger->id;
                            }
                        } else {
                            $newChild = $ledger->childLedgers()->create([
                                'ledger_name' => $child['name'],
                                'ledger_code' => strtoupper($child['code']),
                                'status'      => $childStatus,
                            ]);
                            $existingIds[] = $newChild->id;
                        }
                    }
                }
                // Jo row bhej me nahi aayi, use delete kardo
                $ledger->childLedgers()->whereNotIn('id', $existingIds)->delete();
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
        Ledger::whereIn('id', $request->ids)->delete(); // Cascades logically if setup right
        return response()->json(['status' => 'success', 'message' => 'Selected Ledgers Deleted Successfully!']);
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
}
