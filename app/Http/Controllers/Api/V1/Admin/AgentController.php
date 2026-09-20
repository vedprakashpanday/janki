<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Branch;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    // ==========================================
    // 1. GET: Server-Side Data Load
    // ==========================================
    public function index(Request $request)
    {
        $query = Agent::with(['branch.company']);
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isGod = $user->hasRole(['CEO', 'Director']) || in_array($user->email ?? '', $developerEmails);

        if (!$isGod) {
            $query->where('branch_id', $user->branch_id);
        }

        // 🔥 Page Type Logic
        $pageType = $request->input('page_type', 'daily');
        if ($pageType === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('agent_id', 'LIKE', "%{$search}%")
                  ->orWhere('contact_no', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Agent::count();
        $totalFiltered = $query->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $agents = $query->orderBy('id', 'desc')->get();

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $agents
        ]);
    }

    // ==========================================
    // 2. STORE
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'full_name' => 'required',
            'contact_no' => 'required',
            'joining_date' => 'required|date'
        ]);

        $data = $request->except(['_token', 'page_type']);
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isGod = $user->hasRole(['CEO', 'Director']) || in_array($user->email ?? '', $developerEmails);

        // Branch aur Company Handle karna (Head Office / Branch)
        if (!empty($request->branch_id)) {
            $branch = Branch::with('company')->findOrFail($request->branch_id);
            if (!$isGod && $branch->id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
            }
            $companyPrefix = $branch->company ? $branch->company->company_code : 'CMP';
            $data['company_id'] = $branch->company_id;

            $branchParts = explode('/', $branch->branch_id);
            $stateCode = $branchParts[1] ?? 'ST';
            $rawBranchCode  = $branchParts[2] ?? 'DIST';
            $distCode = preg_replace('/[^a-zA-Z]/', '', $rawBranchCode);
            $branchNum = preg_replace('/[^0-9]/', '', $rawBranchCode);
            if (empty($branchNum)) $branchNum = '1';
        } else {
            // Head Office Case (Branch id is null)
            $data['company_id'] = $request->company_id;
            $data['branch_id'] = null;
            $companyPrefix = 'HO';
            $stateCode = 'ST';
            $distCode = 'HQ';
            $branchNum = '1';
        }

        $formattedBranchNum = str_pad($branchNum, 2, '0', STR_PAD_LEFT);
        $year = date('Y', strtotime($request->joining_date));

        $lastAgent = Agent::where('branch_id', $data['branch_id'])->orderBy('id', 'desc')->first();
        if ($lastAgent && $lastAgent->agent_id) {
            $lastIdParts = explode('/', $lastAgent->agent_id);
            $lastSeqStr = $lastIdParts[count($lastIdParts) - 2] ?? '0'; 
            $nextSeq = ((int) $lastSeqStr) + 1;
        } else {
            $nextSeq = 1;
        }

        $sequence = str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
        $data['agent_id'] = "{$companyPrefix}/{$stateCode}/{$distCode}/{$formattedBranchNum}/AG/{$sequence}/{$year}";
        
        $firstName = explode(' ', $request->full_name)[0];
        $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
        $aadharPart = substr(preg_replace('/\D/', '', $request->aadhar_no ?? '0000'), -4);
        $data['password'] = $namePart . '@' . str_pad($aadharPart, 4, '0', STR_PAD_LEFT);

        // RBAC Status Check
        $pageType = $request->input('page_type', 'daily');
        $prefix = ($pageType === 'directory') ? 'agent_dir_' : 'agent_';
        if ($user->can($prefix . 'add_direct')) {
            $data['agent_status'] = 'active';
        } else {
            $data['agent_status'] = 'pending';
        }

        $fileFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf', 'passport_photo', 'tenth_pdf', 'twelfth_pdf', 'graduation_pdf', 'pg_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_passport_photo', 'nom_tenth_pdf', 'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf', 'nom_other_pdf'];
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/agents'), $filename);
                $data[$field] = 'uploads/agents/' . $filename;
            }
        }

        if ($data['agent_status'] == 'active') {
            $data['d_o_l'] = null;
            $data['leaving_remarks'] = null;
        }

        $agent = Agent::create($data);
        return response()->json(['status' => 'success', 'message' => "Agent saved! ID: {$agent->agent_id}"]);
    }

    // ==========================================
    // 3. SHOW
    // ==========================================
    public function show($id)
    {
        $agent = Agent::with(['branch.company'])->findOrFail($id);
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email ?? '', $developerEmails)) {
            if ($agent->branch_id != $user->branch_id && $agent->branch_id !== null) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }
        return response()->json(['status' => 'success', 'data' => $agent]);
    }

    // ==========================================
    // 4. UPDATE
    // ==========================================
    public function update(Request $request, $id)
    {
        $agent = Agent::findOrFail($id);
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email ?? '', $developerEmails)) {
            if ($agent->branch_id != $user->branch_id && $agent->branch_id !== null) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }
        $data = $request->except(['_token', 'agent_id', '_method', 'page_type']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $fileFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf', 'passport_photo', 'tenth_pdf', 'twelfth_pdf', 'graduation_pdf', 'pg_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_passport_photo', 'nom_tenth_pdf', 'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf', 'nom_other_pdf'];
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/agents'), $filename);
                $data[$field] = 'uploads/agents/' . $filename;
            }
        }

        if (($data['agent_status'] ?? 'active') == 'active') {
            $data['d_o_l'] = null;
            $data['leaving_remarks'] = null;
        }

        $agent->update($data);
        return response()->json(['status' => 'success', 'message' => 'Agent updated successfully']);
    }

    // ==========================================
    // 5. DESTROY
    // ==========================================
    public function destroy($id)
    {
        $agent = Agent::findOrFail($id);
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email ?? '', $developerEmails)) {
            if ($agent->branch_id != $user->branch_id && $agent->branch_id !== null) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }
        $agent->delete();
        return response()->json(['status' => 'success', 'message' => 'Deleted successfully']);
    }

    // ==========================================
    // 6. BULK DELETE
    // ==========================================
    public function bulkDelete(Request $request)
    {
        $user = auth()->user();
        $query = Agent::query();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email ?? '', $developerEmails)) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->input('page_type') === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        if ($request->delete_entire_db == 1) {
            if ($request->has('search_query') && $request->search_query) {
                $search = $request->search_query;
                $query->where(function($q) use ($search) {
                    $q->where('full_name', 'LIKE', "%{$search}%")
                      ->orWhere('agent_id', 'LIKE', "%{$search}%")
                      ->orWhere('contact_no', 'LIKE', "%{$search}%");
                });
            }
            $query->delete();
        } else {
            $query->whereIn('id', $request->ids)->delete();
        }

        return response()->json(['status' => 'success', 'message' => 'Selected agents deleted successfully.']);
    }

    // ==========================================
    // 7. APPROVE & REJECT
    // ==========================================
    public function approve($id)
    {
        $agent = Agent::findOrFail($id);
        $agent->update(['agent_status' => 'active']);
        return response()->json(['status' => 'success', 'message' => 'Agent Approved']);
    }

    public function reject($id)
    {
        $agent = Agent::findOrFail($id);
        $agent->update(['agent_status' => 'inactive']);
        return response()->json(['status' => 'success', 'message' => 'Agent Rejected']);
    }
}