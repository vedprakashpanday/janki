<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentController extends Controller
{
    // ==========================================
    // 1. GET: Server-Side Data Load
    // ==========================================
    public function index(Request $request)
    {
        // === DEBUGGING START ===
        \Log::info('--- AGENT DATATABLE DEBUG START ---');

        $user = auth('sanctum')->user() ?? request()->user();
        
        if (!$user) {
            \Log::error('DEBUG FAIL: User is NULL. API Token is not authenticating.');
            return response()->json([
                'error' => 'Unauthorized', 
                'debug_msg' => 'API Token pass nahi ho raha ya user login nahi hai.'
            ], 401);
        }

        \Log::info('DEBUG: Logged in Email -> ' . $user->email);
        
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director', 'Admin', 'Super Admin']) : false;
        $isGod = $hasRole || in_array($user->email, $developerEmails);

        \Log::info("DEBUG: Is God/Admin? -> " . ($isGod ? 'YES' : 'NO'));
        \Log::info("DEBUG: User Branch ID -> " . $user->branch_id);

        $query = Agent::with(['branch.company']);

        if (!$isGod) {
            if (empty($user->branch_id)) {
                \Log::info('DEBUG: Normal User - No Branch. Fetching Head Office agents.');
                $query->whereNull('branch_id');
            } else {
                \Log::info('DEBUG: Normal User - Branch ID: ' . $user->branch_id);
                $query->where('branch_id', $user->branch_id);
            }
        }

        $pageType = $request->input('page_type', 'daily');
        \Log::info("DEBUG: Page Type Requested -> " . $pageType);

        if ($pageType === 'daily') {
            $today = now()->toDateString();
            \Log::info("DEBUG: Filtering for TODAY -> " . $today);
            $query->whereDate('agents.created_at', $today);
        }

        // SQL Query kya ban rahi hai check karte hain
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        \Log::info("DEBUG: Executing SQL -> " . $sql, $bindings);

        $totalFiltered = $query->count();
        \Log::info("DEBUG: Records Found (After Filter) -> " . $totalFiltered);

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $agents = $query->orderBy('agents.id', 'desc')->get();
        \Log::info('--- AGENT DATATABLE DEBUG END ---');
        // === DEBUGGING END ===

        // DataTables response me custom debug data bhej rahe hain taaki Network Tab me dikhe
        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => Agent::count(),
            "recordsFiltered" => $totalFiltered,
            "data" => $agents,
            // Ye 3 variables Network Tab me sachai bata denge
            "DEBUG_EMAIL" => $user->email,
            "DEBUG_IS_ADMIN" => $isGod ? 'Yes' : 'No',
            "DEBUG_PAGE_TYPE" => $pageType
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
        $user = auth('sanctum')->user() ?? request()->user();
        
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director', 'Admin', 'Super Admin']) : false;
        $isGod = $hasRole || in_array($user?->email, $developerEmails);

        try {
            DB::beginTransaction();

            $branch = null;
            if (!empty($request->branch_id)) {
                $branch = Branch::with('company')->findOrFail($request->branch_id);
                if (!$isGod && $branch->id != $user->branch_id) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
                }
                $data['company_id'] = $branch->company_id;
                $data['branch_id'] = $branch->id;
            } else {
                $data['company_id'] = $request->company_id;
                $data['branch_id'] = null;
            }

            $lockedCompany = \App\Models\Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            if (!empty($data['branch_id']) && $branch) {
                $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3));
                $prefix = "{$companyCode}-{$branchCode}-Agent/";
            } else {
                $prefix = "{$companyCode}-H-Agent/";
            }

            $maxSeq = 0;
            $allAgentsIds = Agent::where('company_id', $data['company_id'])->pluck('agent_id');
            
            foreach ($allAgentsIds as $aid) {
                if ($aid) {
                    $parts = explode('/', $aid);
                    $seqPart = end($parts);
                    if (is_numeric($seqPart)) {
                        $seq = (int)$seqPart;
                        if ($seq > $maxSeq) {
                            $maxSeq = $seq;
                        }
                    }
                }
            }

            $nextSeq = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);
            $data['agent_id'] = $prefix . $nextSeq;

            $firstName = explode(' ', $request->full_name)[0];
            $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
            $aadharPart = substr(preg_replace('/\D/', '', $request->aadhar_no ?? '0000'), -4);
            $data['password'] = $namePart . '@' . str_pad($aadharPart, 4, '0', STR_PAD_LEFT);

            $pageType = $request->input('page_type', 'daily');
            $permPrefix = ($pageType === 'directory') ? 'agent_dir_' : 'agent_';
            
            // Check permission safely
            if (($user && method_exists($user, 'can') && $user->can($permPrefix . 'add_direct')) || $isGod) {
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

            DB::commit(); 
            return response()->json(['status' => 'success', 'message' => "Agent saved! ID: {$agent->agent_id}"]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 3. SHOW
    // ==========================================
    public function show($id)
    {
        $agent = Agent::with(['branch.company'])->findOrFail($id);
        $user = auth('sanctum')->user() ?? request()->user();
        
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director', 'Admin', 'Super Admin']) : false;
        
        if (!$hasRole && !in_array($user?->email, $developerEmails)) {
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
        $user = auth('sanctum')->user() ?? request()->user();
        
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director', 'Admin', 'Super Admin']) : false;
        
        if (!$hasRole && !in_array($user?->email, $developerEmails)) {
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

        try {
            DB::beginTransaction();

            $companyIdForLock = $data['company_id'] ?? $agent->company_id;
            $branchIdForLock = $data['branch_id'] ?? $agent->branch_id;

            $lockedCompany = \App\Models\Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            if (empty($agent->agent_id) || str_contains($agent->agent_id, '/AG/')) {

                if (!empty($branchIdForLock)) {
                    $branch = \App\Models\Branch::find($branchIdForLock);
                    $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3));
                    $prefix = "{$companyCode}-{$branchCode}-Agent/";
                } else {
                    $prefix = "{$companyCode}-H/";
                }

                $maxSeq = 0;
                $allAgentsIds = Agent::where('company_id', $companyIdForLock)->pluck('agent_id');

                foreach ($allAgentsIds as $aid) {
                    if ($aid && (str_contains($aid, '-Agent/') || str_contains($aid, '-H/'))) {
                        $parts = explode('/', $aid);
                        $seqPart = end($parts);
                        if (is_numeric($seqPart)) {
                            $seq = (int)$seqPart;
                            if ($seq > $maxSeq) {
                                $maxSeq = $seq;
                            }
                        }
                    }
                }

                $nextSeq = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);
                $data['agent_id'] = $prefix . $nextSeq;
            }

            $agent->update($data);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Agent updated successfully']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 5. DESTROY
    // ==========================================
    public function destroy($id)
    {
        $agent = Agent::findOrFail($id);
        $user = auth('sanctum')->user() ?? request()->user();
        
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director', 'Admin', 'Super Admin']) : false;
        
        if (!$hasRole && !in_array($user?->email, $developerEmails)) {
            if ($agent->branch_id != $user->branch_id && $agent->branch_id !== null) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }
        $agent->delete();
        return response()->json(['status' => 'success', 'message' => 'Deleted successfully']);
    }

    
    public function bulkDelete(Request $request)
    {
        $user = auth('sanctum')->user() ?? request()->user();
        $query = Agent::query();
        
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director', 'Admin', 'Super Admin']) : false;
        
        if (!$hasRole && !in_array($user?->email, $developerEmails)) {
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

    // ==========================================
    // 8. OTHERS
    // ==========================================
    public function getActiveAgents() 
    {
        $agents = Agent::where('agent_status', 'active')->get(['agent_id', 'full_name']);
        return response()->json(['status' => 'success', 'data' => $agents]);
    }

    public function searchDynamic(Request $request)
    {
        $companyId = $request->input('company_id');
        $branchId = $request->input('branch_id');
        
        $query = Agent::where('agent_status', 'active');
        
        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($request->has('branch_id') && empty($branchId)) {
            $query->whereNull('branch_id');
        }

        $agents = $query->orderBy('full_name', 'asc')->get(['agent_id', 'full_name']);
        
        return response()->json(['status' => 'success', 'data' => $agents]);
    }
}