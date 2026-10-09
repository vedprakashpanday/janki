<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Landowner;
use App\Models\Branch;
use App\Models\Agent;
use Illuminate\Http\Request;

class LandownerController extends Controller
{
    // ==========================================
    // 1. GET: Server-Side Data Load (10-10 Records)
    // ==========================================
    public function index(Request $request)
    {
        $query = Landowner::with(['branch.company']);

        // ==========================================
        // 🛡️ 1. DATA FILTER LOGIC & VIEW TYPE
        // ==========================================
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        
        // Ownership Check
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email, $developerEmails)) {
            // Employee/Manager ko sirf apni branch ke landowners dikhenge
            $query->where('branch_id', $user->branch_id);
        }

        // Daily vs Directory Filter
        $viewType = $request->input('view_type', 'daily');
        if ($viewType === 'daily') {
            $query->whereDate('created_at', date('Y-m-d'));
        }
        // ==========================================

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('land_owner_name', 'LIKE', "%{$search}%")
                  ->orWhere('land_owner_id', 'LIKE', "%{$search}%")
                  ->orWhere('land_id', 'LIKE', "%{$search}%")
                  ->orWhere('mobile1', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Landowner::count(); // Ideal to scope this too, but kept as your logic
        $totalFiltered = $query->count();
        
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $landowners = $query->orderBy('id', 'desc')->get();

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $landowners
        ]);
    }

   // ==========================================
    // 2. STORE: Smart ID Generation (LO/LI) & Company
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            // 'branch_id' => 'required|exists:branches,id', // Head office ke case me shayad na aaye, to isse hataya/modify kiya ja sakta hai
            'land_owner_name' => 'required',
            'mobile1' => 'required'
        ]);

        $data = $request->except(['_token', 'view_type']);
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isGodMode = $user->hasRole(['CEO', 'Director']) || in_array($user->email ?? '', $developerEmails);

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $branch = null;
            if (!empty($request->branch_id)) {
                $branch = Branch::with('company')->findOrFail($request->branch_id);
                if (!$isGodMode && $branch->id != $user->branch_id) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized! You can only add landowners to your own branch.'], 403);
                }
                $data['company_id'] = $branch->company_id;
                $data['branch_id'] = $branch->id;
            } else {
                $data['company_id'] = $request->company_id;
                $data['branch_id'] = null;
            }

            // 🔥 NAYA: Company Row par Lock lagana (FIFO Queue System)
            $lockedCompany = \App\Models\Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // Prefix Setup (Owner ID & Land ID)
            if (!empty($data['branch_id']) && $branch) {
                // Agar branch_code DB me na ho to branch ke naam ke pehle 3 letters
                $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3));
                $prefixLO = "{$companyCode}-{$branchCode}-LO/";
                $prefixLI = "{$companyCode}-{$branchCode}-LI/";
            } else {
                // Head Office
                $prefixLO = "{$companyCode}-H-LO/";
                $prefixLI = "{$companyCode}-H-LI/";
            }

            // Company based Sequence Generation
            $maxSeq = 0;
            $allLOs = Landowner::where('company_id', $data['company_id'])->pluck('land_owner_id');
            
            foreach ($allLOs as $lo_id) {
                if ($lo_id && str_contains($lo_id, '-LO/')) {
                    $parts = explode('/', $lo_id);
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
            
            // Final IDs
            $data['land_owner_id'] = $prefixLO . $nextSeq;
            $data['land_id'] = $prefixLI . $nextSeq;

            // Status Logic
            $viewType = $request->input('view_type', 'daily');
            $permPrefix = ($viewType === 'directory') ? 'landowner_dir' : 'landowner';
            $hasAddDirect = $isGodMode || (method_exists($user, 'can') && $user->can($permPrefix . '_add_direct'));
            
            $data['status'] = $hasAddDirect ? 'active' : 'pending';

            // File Uploads
            $fileFields = [
                'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'passport_photo', 'sign',
                'khatiyaan_pdf', 'jamabandi_pdf', 'lo_agreement_pdf', 'registry_deed_pdf', 'link_deed_pdf', 'final_deed_pdf', 'other_pdf',
                'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_passport_pdf', 'nom_passport_photo', 'nom_other_pdf'
            ];

            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/landowners'), $filename);
                    $data[$field] = 'uploads/landowners/' . $filename;
                }
            }

            $landowner = Landowner::create($data);
            
            \Illuminate\Support\Facades\DB::commit(); // Lock Release
            
            $msg = $data['status'] === 'pending' ? "Landowner request submitted! ID: {$landowner->land_owner_id}" : "Landowner saved! ID: {$landowner->land_owner_id}";
            return response()->json(['status' => 'success', 'message' => $msg]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    // ==========================================
    // 3. SHOW: Include Company in Branch
    // ==========================================
    public function show($id)
    {
       // 'company' aur 'phase' ko relation me include karein
    $landowner = Landowner::with(['branch.company', 'company', 'phase'])->findOrFail($id);

        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email, $developerEmails)) {
            if ($landowner->branch_id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        return response()->json(['status' => 'success', 'data' => $landowner]);
    }

 

   // ==========================================
    // 4. UPDATE
    // ==========================================
    public function update(Request $request, $id)
    {
        $landowner = Landowner::findOrFail($id);

        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'land_owner_name' => 'required',
            'mobile1' => 'required'
        ]);

        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email ?? '', $developerEmails)) {
            if ($landowner->branch_id != $user->branch_id && $landowner->branch_id !== null) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        $data = $request->except(['_token', 'land_owner_id', 'land_id', '_method', 'view_type']);

        $fileFields = [ 
            'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'passport_photo', 'sign',
            'khatiyaan_pdf', 'jamabandi_pdf', 'lo_agreement_pdf', 'registry_deed_pdf', 'link_deed_pdf', 'final_deed_pdf', 'other_pdf',
            'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_passport_pdf', 'nom_passport_photo', 'nom_other_pdf'
        ];

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/landowners'), $filename);
                $data[$field] = 'uploads/landowners/' . $filename;
            }
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $companyIdForLock = $data['company_id'] ?? $landowner->company_id;
            $branchIdForLock = $data['branch_id'] ?? $landowner->branch_id;

            $lockedCompany = \App\Models\Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // 🔥 BACKFILL LOGIC: Agar purana lamba ID ho jisme '/LO/' to aata ho lekin '-LO/' na aata ho ya ID blank ho
            if (empty($landowner->land_owner_id) || (str_contains($landowner->land_owner_id, '/LO/') && !str_contains($landowner->land_owner_id, '-LO/'))) {
                
                if (!empty($branchIdForLock)) {
                    $branch = \App\Models\Branch::find($branchIdForLock);
                    $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3));
                    $prefixLO = "{$companyCode}-{$branchCode}-LO/";
                    $prefixLI = "{$companyCode}-{$branchCode}-LI/";
                } else {
                    $prefixLO = "{$companyCode}-H-LO/";
                    $prefixLI = "{$companyCode}-H-LI/";
                }

                $maxSeq = 0;
                $allLOs = Landowner::where('company_id', $companyIdForLock)->pluck('land_owner_id');
                
                foreach ($allLOs as $lo_id) {
                    if ($lo_id && str_contains($lo_id, '-LO/')) {
                        $parts = explode('/', $lo_id);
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
                
                $data['land_owner_id'] = $prefixLO . $nextSeq;
                $data['land_id'] = $prefixLI . $nextSeq;
            }

            $landowner->update($data);
            
            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Landowner updated successfully']);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 5. DELETE (Single)
    // ==========================================
    public function destroy($id)
    {
        $landowner = Landowner::findOrFail($id);

        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email, $developerEmails)) {
            if ($landowner->branch_id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        // 🔥 Fix: Actual delete logic added
        $landowner->delete();

        return response()->json(['status' => 'success', 'message' => 'Deleted successfully']);
    }

    // ==========================================
    // 6. BULK DELETE (Smart Checkbox Logic)
    // ==========================================
    public function bulkDelete(Request $request)
    {
        $isBulkAll = filter_var($request->is_bulk_all, FILTER_VALIDATE_BOOLEAN);
        $ids = $request->ids ?? [];
        $viewType = $request->input('view_type', 'daily');

        $query = Landowner::query();

        // 🛡️ OWNERSHIP CHECK
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (!$user->hasRole(['CEO', 'Director']) && !in_array($user->email, $developerEmails)) {
            $query->where('branch_id', $user->branch_id);
        }

        // Bulk execution
        if ($isBulkAll) {
            if ($viewType === 'daily') {
                $query->whereDate('created_at', date('Y-m-d'));
            }
            $deletedCount = $query->count();
            $query->delete();
            return response()->json(['status' => 'success', 'message' => "All {$deletedCount} records deleted successfully!"]);
        } else {
            if (empty($ids)) {
                return response()->json(['status' => 'error', 'message' => 'No records selected!'], 400);
            }
            $query->whereIn('id', $ids)->delete();
            return response()->json(['status' => 'success', 'message' => count($ids) . ' selected records deleted successfully!']);
        }
    }

    // ==========================================
    // 7. APPROVE & REJECT ACTIONS
    // ==========================================
    public function approve($id)
    {
        $landowner = Landowner::findOrFail($id);
        $landowner->update(['status' => 'active']);
        return response()->json(['status' => 'success', 'message' => 'Landowner Approved Successfully!']);
    }

    public function reject($id)
    {
        $landowner = Landowner::findOrFail($id);
        $landowner->update(['status' => 'inactive']); // You can map to 'rejected' if you prefer
        return response()->json(['status' => 'success', 'message' => 'Landowner Request Rejected!']);
    }

    // ==========================================
    // 🔥 AUTO-FILL SEARCH APIS 🔥
    // ==========================================
    public function searchCompany(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json([]);
        $companies = \App\Models\Company::where('company_name', 'LIKE', "%{$request->q}%")
            ->limit(10)->get(['id', 'company_name']);
        return response()->json($companies);
    }

    public function searchBranch(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json([]);
        $branches = \App\Models\Branch::where('company_id', $request->company_id)
            ->where('branch_name', 'LIKE', "%{$request->q}%")
            ->limit(10)->get(['id', 'branch_name']);
        return response()->json($branches);
    }

    public function searchPhase(Request $request)
    {
        if (strlen($request->q) < 2) return response()->json([]);
        $phases = \App\Models\Phase::with('company:id,company_name')
            ->where('company_id', $request->company_id)
            ->where('branch_id', $request->branch_id)
            ->where('phase_name', 'LIKE', "%{$request->q}%")
            ->limit(10)->get(['id', 'phase_name', 'company_id']);
        return response()->json($phases);
    }

    public function searchLandownersList(Request $request)
    {
        if (strlen($request->q) < 3) return response()->json([]);
        $landowners = Landowner::where('company_id', $request->company_id)
            ->where('branch_id', $request->branch_id)
            ->where('phase_id', $request->phase_id)
            ->where('land_owner_name', 'LIKE', "%{$request->q}%")
            ->limit(10)->get(['id', 'land_owner_name', 'mobile1']);
        return response()->json($landowners);
    }

    // ==========================================
    // 🔥 PRINT PREVIEW METHOD (Single Row) 🔥
    // ==========================================
    public function printPreview(Request $request, $id)
    {
        // 1. Token Fallback for New Tabs (LocalStorage to Sanctum)
        $user = auth()->user();
        if (!$user && $request->has('token')) {
            $tokenData = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($tokenData) {
                $user = $tokenData->tokenable;
                auth()->setUser($user);
            }
        }

        // Agar token galat hai ya session nahi mila
        if (!$user) {
            abort(401, 'Unauthorized Session! Please login again.');
        }

        $landowner = Landowner::with(['branch.company', 'phase'])->findOrFail($id);

        // 🛡️ OWNERSHIP CHECK (Security)
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director']) : false;

        if (!$hasRole && !in_array($user->email ?? '', $developerEmails)) {
            if ($landowner->branch_id != $user->branch_id) {
                abort(403, 'Unauthorized Scope! You cannot print this record.');
            }
        }

        return view('admin.landowners.print', compact('landowner'));
    }

    // ==========================================
    // 🔥 PRINT LIST (All Table Data) METHOD 🔥
    // ==========================================
    public function printList(Request $request)
    {
        // 1. Token Fallback for New Tabs (LocalStorage to Sanctum)
        $user = auth()->user();
        if (!$user && $request->has('token')) {
            $tokenData = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($tokenData) {
                $user = $tokenData->tokenable;
                auth()->setUser($user);
            }
        }

        if (!$user) {
            abort(401, 'Unauthorized Session! Please login again.');
        }

        $query = Landowner::with(['branch.company', 'phase']);

        // 🛡️ OWNERSHIP CHECK
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $hasRole = method_exists($user, 'hasRole') ? $user->hasRole(['CEO', 'Director']) : false;
        
        if (!$hasRole && !in_array($user->email ?? '', $developerEmails)) {
            $query->where('branch_id', $user->branch_id);
        }

        $viewType = $request->input('view_type', 'daily');
        if ($viewType === 'daily') {
            $query->whereDate('created_at', date('Y-m-d'));
        }

        $landowners = $query->orderBy('id', 'desc')->get();

        $userCompany = \App\Models\Company::find($user->company_id ?? 1);

        return view('admin.landowners.print_list', compact('landowners', 'viewType', 'userCompany'));
    }

}