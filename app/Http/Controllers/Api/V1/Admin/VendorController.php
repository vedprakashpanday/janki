<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VendorController extends Controller
{
    // ==========================================
    // 1. GET: Server-Side Data Load (Daily & Directory)
    // ==========================================
    public function index(Request $request)
    { 
        $context = $this->getGlobalContext();
        // 🔥 FIX: 'company' relation bhi sath me load kar rahe hain for Head Office
        $query = Vendor::with(['branch.company', 'company']);

        if (!$context->is_god && !$context->is_director) {
            $query->where('branch_id', $context->branch_id);
        }

        if ($request->input('type') === 'daily') {
            $query->whereDate('created_at', date('Y-m-d'));
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('vendor_id', 'LIKE', "%{$search}%")
                  ->orWhere('contact_no', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Vendor::count();
        $totalFiltered = $query->count();
        
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $vendors = $query->orderBy('id', 'desc')->get();

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $vendors
        ]);
    }

    // ==========================================
    // 🔥 NAYA: Aadhar Check API 
    // ==========================================
    public function checkAadhar(Request $request)
    {
        $request->validate(['aadhar' => 'required|string|size:12']);
        $vendor = Vendor::with(['branch.company', 'company'])->where('aadhar_no', $request->aadhar)->first();
        
        if ($vendor) {
            return response()->json(['status' => 'success', 'data' => $vendor]);
        }
        return response()->json(['status' => 'error', 'message' => 'No record found']);
    }

    // ==========================================
    // 2. STORE
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'full_name' => 'required',
            'contact_no' => 'required',
        ]);

        $context = $this->getGlobalContext();
        $user = auth()->user();

        $finalStatus = 'pending';
        if ($context->is_god || $context->is_director || (method_exists($user, 'can') && ($user->can('vendor_add_direct') || $user->can('vendor_dir_add_direct')))) {
            $finalStatus = 'active';
        } elseif (method_exists($user, 'can') && !$user->can('vendor_add_request') && !$user->can('vendor_dir_add_request')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to add or request.'], 403);
        }

        // Address kachra hataya
        $data = $request->except([
            '_token', 
            'comm_ward_no', 'comm_mohalla', 'comm_panchayat', 'comm_po', 'comm_ps', 'comm_block', 'comm_district', 'comm_state', 'comm_pincode', 'comm_landmark',
            'corr_ward_no', 'corr_mohalla', 'corr_panchayat', 'corr_po', 'corr_ps', 'corr_block', 'corr_district', 'corr_state', 'corr_pincode', 'corr_landmark'
        ]);

        // 🔥 ADDRESS BUILDER 🔥
        $commArr = [];
        if($request->filled('comm_ward_no')) $commArr[] = "Ward No :- ".$request->comm_ward_no;
        if($request->filled('comm_mohalla')) $commArr[] = "Mohalla/Village :- ".$request->comm_mohalla;
        if($request->filled('comm_panchayat')) $commArr[] = "Panchayat/Circle :- ".$request->comm_panchayat;
        if($request->filled('comm_po')) $commArr[] = "P.O :- ".$request->comm_po;
        if($request->filled('comm_ps')) $commArr[] = "P.S. :- ".$request->comm_ps;
        if($request->filled('comm_block')) $commArr[] = "Block :- ".$request->comm_block;
        if($request->filled('comm_district')) $commArr[] = "District :- ".$request->comm_district;
        if($request->filled('comm_state')) $commArr[] = "State :- ".$request->comm_state;
        if($request->filled('comm_pincode')) $commArr[] = "Pincode :- ".$request->comm_pincode;
        if($request->filled('comm_landmark')) $commArr[] = "Landmark :- ".$request->comm_landmark;
        $data['communication_address'] = implode(', ', $commArr);

        $corrArr = [];
        if($request->filled('corr_ward_no')) $corrArr[] = "Ward No :- ".$request->corr_ward_no;
        if($request->filled('corr_mohalla')) $corrArr[] = "Mohalla/Village :- ".$request->corr_mohalla;
        if($request->filled('corr_panchayat')) $corrArr[] = "Panchayat/Circle :- ".$request->corr_panchayat;
        if($request->filled('corr_po')) $corrArr[] = "P.O :- ".$request->corr_po;
        if($request->filled('corr_ps')) $corrArr[] = "P.S. :- ".$request->corr_ps;
        if($request->filled('corr_block')) $corrArr[] = "Block :- ".$request->corr_block;
        if($request->filled('corr_district')) $corrArr[] = "District :- ".$request->corr_district;
        if($request->filled('corr_state')) $corrArr[] = "State :- ".$request->corr_state;
        if($request->filled('corr_pincode')) $corrArr[] = "Pincode :- ".$request->corr_pincode;
        if($request->filled('corr_landmark')) $corrArr[] = "Landmark :- ".$request->corr_landmark;
        $data['correspondence_address'] = implode(', ', $corrArr);

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $branch = null;
            if (!empty($request->branch_id)) {
                $branch = \App\Models\Branch::with('company')->findOrFail($request->branch_id);
                if (!$context->is_god && !$context->is_director) {
                    if ($branch->id != $context->branch_id) {
                        return response()->json(['status' => 'error', 'message' => 'Unauthorized! You can only add vendors to your own branch.'], 403);
                    }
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
                $prefix = "{$companyCode}-{$branchCode}-VD/";
            } else {
                $prefix = "{$companyCode}-H-VD/";
            }

            $maxSeq = 0;
            $allVendors = Vendor::where('company_id', $data['company_id'])->pluck('vendor_id');
            
            foreach ($allVendors as $v_id) {
                if ($v_id && (str_contains($v_id, '-VD/') || str_contains($v_id, '-H-VD/'))) {
                    $parts = explode('/', $v_id);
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
            $data['vendor_id'] = $prefix . $nextSeq;

            if(empty($request->password)) {
                $firstName = explode(' ', $request->full_name)[0];
                $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
                $aadharPart = substr(preg_replace('/\D/', '', $request->aadhar_no ?? '0000'), -4);
                $data['password'] = $namePart . '@' . str_pad($aadharPart, 4, '0', STR_PAD_LEFT);
            } else {
                $data['password'] = $request->password;
            }

           $fileFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_other_pdf'];
            $imageFields = ['passport_photo', 'nom_passport_photo'];

            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/vendors'), $filename);
                    $data[$field] = 'uploads/vendors/' . $filename;
                } elseif ($request->filled('old_' . $field)) {
                    $data[$field] = $request->input('old_' . $field);
                }
                // 🔥 NAYA FIX: Database se old_ fields htane ke liye
                unset($data['old_' . $field]); 
            }

            foreach ($imageFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/vendors/images'), $filename);
                    $data[$field] = 'uploads/vendors/images/' . $filename;
                } elseif ($request->filled('old_' . $field)) {
                    $data[$field] = $request->input('old_' . $field);
                }
                // 🔥 NAYA FIX: Database se old_ fields htane ke liye
                unset($data['old_' . $field]); 
            }

            $data['vendor_status'] = $finalStatus;
            if($finalStatus == 'active'){
                $data['d_o_l'] = null;
                $data['leaving_remarks'] = null;
            }

            $vendor = Vendor::create($data);
            
            \Illuminate\Support\Facades\DB::commit();
            $msg = $finalStatus === 'pending' ? 'Vendor Request Submitted Successfully!' : "Vendor saved! ID: {$vendor->vendor_id}";
            return response()->json(['status' => 'success', 'message' => $msg]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 3. SHOW
    // ==========================================
    public function show($id)
    {
        $context = $this->getGlobalContext();
        $vendor = Vendor::with(['branch.company', 'company'])->findOrFail($id);

        if (!$context->is_god && !$context->is_director) {
            if ($vendor->branch_id != $context->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        return response()->json(['status' => 'success', 'data' => $vendor]);
    }

    // ==========================================
    // 4. UPDATE
    // ==========================================
    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $vendor = Vendor::findOrFail($id);

        if (!$context->is_god && !$context->is_director) {
            if ($vendor->branch_id != $context->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        $data = $request->except([
            '_token', 'vendor_id', '_method',
            'comm_ward_no', 'comm_mohalla', 'comm_panchayat', 'comm_po', 'comm_ps', 'comm_block', 'comm_district', 'comm_state', 'comm_pincode', 'comm_landmark',
            'corr_ward_no', 'corr_mohalla', 'corr_panchayat', 'corr_po', 'corr_ps', 'corr_block', 'corr_district', 'corr_state', 'corr_pincode', 'corr_landmark'
        ]);

        if (empty($data['password'])) unset($data['password']);

        // 🔥 ADDRESS BUILDER 🔥
        $commArr = [];
        if($request->filled('comm_ward_no')) $commArr[] = "Ward No :- ".$request->comm_ward_no;
        if($request->filled('comm_mohalla')) $commArr[] = "Mohalla/Village :- ".$request->comm_mohalla;
        if($request->filled('comm_panchayat')) $commArr[] = "Panchayat/Circle :- ".$request->comm_panchayat;
        if($request->filled('comm_po')) $commArr[] = "P.O :- ".$request->comm_po;
        if($request->filled('comm_ps')) $commArr[] = "P.S. :- ".$request->comm_ps;
        if($request->filled('comm_block')) $commArr[] = "Block :- ".$request->comm_block;
        if($request->filled('comm_district')) $commArr[] = "District :- ".$request->comm_district;
        if($request->filled('comm_state')) $commArr[] = "State :- ".$request->comm_state;
        if($request->filled('comm_pincode')) $commArr[] = "Pincode :- ".$request->comm_pincode;
        if($request->filled('comm_landmark')) $commArr[] = "Landmark :- ".$request->comm_landmark;
        $data['communication_address'] = implode(', ', $commArr);

        $corrArr = [];
        if($request->filled('corr_ward_no')) $corrArr[] = "Ward No :- ".$request->corr_ward_no;
        if($request->filled('corr_mohalla')) $corrArr[] = "Mohalla/Village :- ".$request->corr_mohalla;
        if($request->filled('corr_panchayat')) $corrArr[] = "Panchayat/Circle :- ".$request->corr_panchayat;
        if($request->filled('corr_po')) $corrArr[] = "P.O :- ".$request->corr_po;
        if($request->filled('corr_ps')) $corrArr[] = "P.S. :- ".$request->corr_ps;
        if($request->filled('corr_block')) $corrArr[] = "Block :- ".$request->corr_block;
        if($request->filled('corr_district')) $corrArr[] = "District :- ".$request->corr_district;
        if($request->filled('corr_state')) $corrArr[] = "State :- ".$request->corr_state;
        if($request->filled('corr_pincode')) $corrArr[] = "Pincode :- ".$request->corr_pincode;
        if($request->filled('corr_landmark')) $corrArr[] = "Landmark :- ".$request->corr_landmark;
        $data['correspondence_address'] = implode(', ', $corrArr);

        $fileFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_other_pdf'];
        $imageFields = ['passport_photo', 'nom_passport_photo'];

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/vendors'), $filename);
                $data[$field] = 'uploads/vendors/' . $filename;
            } elseif ($request->filled('old_' . $field)) {
                $data[$field] = $request->input('old_' . $field);
            }
            // 🔥 NAYA FIX: Update query me error rokne ke liye
            unset($data['old_' . $field]);
        }

        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/vendors/images'), $filename);
                $data[$field] = 'uploads/vendors/images/' . $filename;
            } elseif ($request->filled('old_' . $field)) {
                $data[$field] = $request->input('old_' . $field);
            }
            // 🔥 NAYA FIX: Update query me error rokne ke liye
            unset($data['old_' . $field]);
        }

        if(($data['vendor_status'] ?? 'active') == 'active'){
            $data['d_o_l'] = null;
            $data['leaving_remarks'] = null;
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $companyIdForLock = $data['company_id'] ?? $vendor->company_id;
            $branchIdForLock = array_key_exists('branch_id', $data) ? $data['branch_id'] : $vendor->branch_id;

            $lockedCompany = \App\Models\Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // 🔥 Check Company or Branch Changed 🔥
            $isCompanyChanged = $companyIdForLock != $vendor->company_id;
            $isBranchChanged = $branchIdForLock != $vendor->branch_id;
            $isIdEmpty = empty($vendor->vendor_id) || (str_contains($vendor->vendor_id, '/VD/') && !str_contains($vendor->vendor_id, '-VD/'));

            if ($isIdEmpty || $isCompanyChanged || $isBranchChanged) {
                
                if (!empty($branchIdForLock)) {
                    $branch = \App\Models\Branch::find($branchIdForLock);
                    $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3));
                    $prefix = "{$companyCode}-{$branchCode}-VD/";
                } else {
                    $prefix = "{$companyCode}-H-VD/";
                }

                $maxSeq = 0;
                $allVendors = Vendor::where('company_id', $companyIdForLock)->pluck('vendor_id');
                
                foreach ($allVendors as $v_id) {
                    if ($v_id && (str_contains($v_id, '-VD/') || str_contains($v_id, '-H-VD/'))) {
                        $parts = explode('/', $v_id);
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
                $data['vendor_id'] = $prefix . $nextSeq;
            }

            $vendor->update($data);
            \Illuminate\Support\Facades\DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Vendor updated successfully']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 5. DESTROY (Single Delete)
    // ==========================================
    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $vendor = Vendor::findOrFail($id);

        if (!$context->is_god && !$context->is_director) {
            if ($vendor->branch_id != $context->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }
        
        $vendor->delete();
        return response()->json(['status' => 'success', 'message' => 'Deleted successfully']);
    }

    // ==========================================
    // 6. BULK DELETE
    // ==========================================
    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        if (!$context->is_god && !$user->can('vendor_delete') && !$user->can('vendor_dir_delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have delete permission.'], 403);
        }

        DB::beginTransaction();
        try {
            if ($request->full_database === 'true' || $request->full_database === true) {
                $query = Vendor::query();
                
                if (!$context->is_god && !$context->is_director) {
                    $query->where('branch_id', $context->branch_id);
                }

                if ($request->has('search') && !empty($request->search)) {
                    $search = $request->search;
                    $query->where(function($q) use ($search) {
                        $q->where('full_name', 'LIKE', "%{$search}%")
                          ->orWhere('vendor_id', 'LIKE', "%{$search}%")
                          ->orWhere('contact_no', 'LIKE', "%{$search}%");
                    });
                }
                
                if ($request->type === 'daily') {
                    $query->whereDate('created_at', date('Y-m-d'));
                }

                $query->delete();
            } else {
                if (empty($request->ids)) {
                    return response()->json(['status' => 'error', 'message' => 'No items selected!'], 400);
                }
                
                $query = Vendor::whereIn('id', $request->ids);
                if (!$context->is_god && !$context->is_director) {
                    $query->where('branch_id', $context->branch_id);
                }
                $query->delete();
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Bulk Delete Successful!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 7. APPROVE
    // ==========================================
    public function approve($id)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();
        if (!$context->is_god && !$user->can('vendor_appr') && !$user->can('vendor_dir_appr')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $vendor = Vendor::findOrFail($id);
        if (!$context->is_god && !$context->is_director && $vendor->branch_id != $context->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $vendor->update(['vendor_status' => 'active', 'd_o_l' => null, 'leaving_remarks' => null]);
        return response()->json(['status' => 'success', 'message' => 'Approved Successfully!']);
    }

    // ==========================================
    // 8. REJECT
    // ==========================================
    public function reject($id)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();
        if (!$context->is_god && !$user->can('vendor_rej') && !$user->can('vendor_dir_rej')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $vendor = Vendor::findOrFail($id);
        if (!$context->is_god && !$context->is_director && $vendor->branch_id != $context->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $vendor->update(['vendor_status' => 'inactive']);
        return response()->json(['status' => 'success', 'message' => 'Rejected Successfully!']);
    }

    // ==========================================
    // 🔥 LIVE VENDOR ID GENERATION (FRONTEND)
    // ==========================================
    public function getNextVendorId(Request $request)
    {
        $companyId = $request->company_id;
        $branchId = $request->branch_id;
        
        if (!$companyId) return response()->json(['status' => 'error', 'message' => 'Company required']);

        $company = \App\Models\Company::find($companyId);
        $companyCode = $company ? $company->company_code : 'CMP';
        
        if (!empty($branchId)) {
            $branch = \App\Models\Branch::find($branchId);
            $branchCode = $branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3));
            $prefix = "{$companyCode}-{$branchCode}-VD/";
        } else {
            $prefix = "{$companyCode}-H-VD/";
        }

        $maxSeq = 0;
        $allVendors = Vendor::where('company_id', $companyId)->pluck('vendor_id');
        
        foreach ($allVendors as $v_id) {
            if ($v_id && (str_contains($v_id, '-VD/') || str_contains($v_id, '-H-VD/'))) {
                $parts = explode('/', $v_id);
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
        return response()->json(['status' => 'success', 'next_id' => $prefix . $nextSeq]);
    }

}