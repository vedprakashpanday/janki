<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRecord;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    private function syncCustomerRecord($customer, $memberId = null)
    {
        $recordExists = \App\Models\CustomerRecord::where('customer_code', $customer->customer_code)
                                                  ->where('company_id', $customer->company_id)
                                                  ->exists();

        if (!$recordExists && !empty($customer->customer_code)) {
            \App\Models\CustomerRecord::create([
                'customer_id'   => $customer->customer_id,
                'customer_code' => $customer->customer_code,
                'company_id'    => $customer->company_id,
                'branch_id'     => $customer->branch_id,
                'start_date'    => $customer->registration_date,
                'end_date'      => $customer->d_o_l,
                'member_id'     => $memberId
            ]);
        }
    }

    private function checkPermission($action)
    {
        $user = auth()->user();
        if (!$user) return false;
        $context = $this->getGlobalContext();
        if ($context && $context->is_god) return true;

        $livePerms = self::getLiveActivePermissions($user);
        
        // 🔥 FIX: Standard aur Directory dono permissions (customer_ aur cust_dir_) ko support karega
        if ($action === 'add') {
            return in_array("customer_add_direct", $livePerms) 
                || in_array("customer_add_request", $livePerms)
                || in_array("cust_dir_add_direct", $livePerms)
                || in_array("cust_dir_add_request", $livePerms)
                || in_array("cust_dir_add", $livePerms)
                || in_array("customer_add", $livePerms);
        }
        
        return in_array("customer_{$action}", $livePerms) 
            || in_array("cust_dir_{$action}", $livePerms);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$this->checkPermission('view') && !$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $context = $this->getGlobalContext();
        $query = Customer::with([
            'branch.company',  // (Aapke purane relations jo bhi hon, unhe yahan rehne dein)
            'company',
            'teamHeadMember',  // 🔥 NAYA: Team Head ka naam backend se laane ke liye
            'associateMember'  // 🔥 NAYA: Associate Member ka naam laane ke liye
        ])->whereDate('created_at', now()->toDateString());

        if (!$context->is_god) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                // 🔥 STRICT MATCH FIX 🔥 (No LIKE operator)
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                      ->orWhere('member_id', $context->profile_id);
                });
            }
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_id', 'LIKE', "%{$search}%")
                  ->orWhere('customer_code', 'LIKE', "%{$search}%")
                  ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
            });
        }

        // Fix Pagination Data Loss 
        $totalDataQuery = Customer::whereDate('created_at', now()->toDateString());
        if (!$context->is_god) {
            if ($context->is_director) {
                $totalDataQuery->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $totalDataQuery->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                      ->orWhere('member_id', $context->profile_id);
                });
            }
        }
        $totalData = $totalDataQuery->count();
        $totalFiltered = $query->count();
        
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) $query->offset($start)->limit($length);

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->orderBy('id', 'desc')->get()
        ]);
    }

    public function searchOldCustomer(Request $request)
    {
        $query = Customer::query();
        if ($request->has('company_id') && !empty($request->company_id)) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->has('q') && !empty($request->q)) {
            $searchTerm = $request->q;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('customer_name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('customer_id', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('customer_code', 'LIKE', "%{$searchTerm}%");
            });
        }
        $customers = $query->orderBy('id', 'desc')->limit(20)->get();
        $customers->transform(function ($customer) {
            $statusCaps = ucfirst($customer->status ?? 'Unknown');
            $customer->display_text = "{$customer->customer_name} ({$customer->customer_id} - {$statusCaps})";
            return $customer;
        });
        return response()->json(['status' => 'success', 'data' => $customers]);
    }

   public function generateCredentials(Request $request)
{
    $companyId = $request->company_id ?: 1;
    $company = Company::find($companyId);
    $companyPrefix = $company ? $company->company_code : 'CMP';

    // 🔥 SMART LOGIC: Is company ke saare records uthao, chahe REG ho ya Passbook
    $allIds = Customer::withTrashed()->where('company_id', $companyId)->pluck('customer_id');
    $maxCustIdSeq = 0;
    foreach ($allIds as $cid) {
        // String ke aakhiri digits nikalega (eg. "REG/05" -> 5, "ABDPL-1005" -> 1005)
        if (preg_match('/(\d+)$/', $cid, $matches)) {
            $num = (int)$matches[1];
            if ($num > $maxCustIdSeq) $maxCustIdSeq = $num;
        }
    }
    $customerId = "{$companyPrefix}-REG/" . str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);

    // 🔥 SMART LOGIC: Customer Code ke liye
    $allCodes = Customer::withTrashed()->whereNotNull('customer_code')->pluck('customer_code');
    $maxCustCodeSeq = 0;
    foreach ($allCodes as $ccode) {
        if (preg_match('/(\d+)$/', $ccode, $matches)) {
            $num = (int)$matches[1];
            if ($num > $maxCustCodeSeq) $maxCustCodeSeq = $num;
        }
    }
    $customerCode = "ABDPL-CUST/" . str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);

    return response()->json([
        'status' => 'success', 
        'customer_id' => $customerId,
        'customer_code' => $customerCode
    ]);
}

   public function store(Request $request)
    {
        if (!$this->checkPermission('add')) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        $request->validate(['customer_name' => 'required', 'customer_mobile' => 'required', 'registration_date' => 'required|date', 'aadhar_number' => 'required']);

        $context = $this->getGlobalContext();
        $user = auth()->user();
        $livePerms = self::getLiveActivePermissions($user);

        // 'is_old_customer' aur 'old_customer_code' flag ko db me insert hone se rokenge
                $data = $request->except([
                '_token', 'is_old_customer', 'old_customer_code', '_method',
                'comm_ward_no', 'comm_mohalla', 'comm_panchayat', 'comm_po', 'comm_ps', 'comm_block', 'comm_district', 'comm_state', 'comm_pincode', 'comm_landmark',
                'corr_ward_no', 'corr_mohalla', 'corr_panchayat', 'corr_po', 'corr_ps', 'corr_block', 'corr_district', 'corr_state', 'corr_pincode', 'corr_landmark'
            ]);

       $data['company_id'] = $request->company_id ?: ($context->company_id ?: ($user->company_id ?? 1));
        
        $branchIdRaw = (string) $request->branch_id;
        $isHO = empty($branchIdRaw) || $branchIdRaw === 'null' || str_starts_with($branchIdRaw, 'HO_');

        if (!$isHO) {
            $branch = Branch::with('company')->find($branchIdRaw);
            $data['branch_id'] = $branch ? $branch->id : null;
            $data['company_id'] = $branch ? $branch->company_id : $data['company_id'];
        } else {
            $data['branch_id'] = null;
            // Agar HO_123 se ID aayi hai to strict override karein
            if (str_starts_with($branchIdRaw, 'HO_')) {
                $data['company_id'] = str_replace('HO_', '', $branchIdRaw);
            }
        }

        try {
            DB::beginTransaction();

            // 1. Apni Company lock ki (Customer ID serial theek rakhne ke liye)
            $lockedCompany = \App\Models\Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // 🔥 GLOBAL QUEUE LOCK: Company ID 1 (ABDPL) ko globally lock karenge
            // Isse chahe koi Janki Villa save kare ya ABDPL, backend sabko line (queue) me laga dega
            \App\Models\Company::where('id', 1)->lockForUpdate()->first();

            // 1. Aadhar Match Check (Isse pata chalega ki customer pehle se hai ya nahi)
            $existingCustomer = Customer::where('aadhar_number', $request->aadhar_number)->orderBy('id', 'desc')->first();

           // 2. HIGHEST CUSTOMER ID (-REG/) FIND KAREIN (Poori table scan karke sabse bada number nikalega)
            $prefixId = "{$companyCode}-REG/";
            // 2. HIGHEST CUSTOMER ID FIND KAREIN (Smart Logic)
$allIds = Customer::withTrashed()->where('company_id', $data['company_id'])->pluck('customer_id');
$maxCustIdSeq = 0;
foreach ($allIds as $cid) {
    if (preg_match('/(\d+)$/', $cid, $matches)) {
        $num = (int)$matches[1];
        if ($num > $maxCustIdSeq) $maxCustIdSeq = $num;
    }
}
$data['customer_id'] = "{$companyCode}-REG/" . str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);

// 3. HIGHEST CUSTOMER CODE FIND KAREIN - 🔥 HAMESHA ABDPL-CUST 🔥
if ($existingCustomer && !empty($existingCustomer->customer_code)) {
    $data['customer_code'] = $existingCustomer->customer_code;
} else {
    $allCodes = Customer::withTrashed()->whereNotNull('customer_code')->pluck('customer_code');
    $maxCustCodeSeq = 0;
    foreach ($allCodes as $ccode) {
        if (preg_match('/(\d+)$/', $ccode, $matches)) {
            $num = (int)$matches[1];
            if ($num > $maxCustCodeSeq) $maxCustCodeSeq = $num;
        }
    }
    $data['customer_code'] = "ABDPL-CUST/" . str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
}
           

            // 4. Smart File Auto-Fill / Clone Logic
            $fileFields = ['aadharcard', 'pancard', 'bank_passbook_pdf', 'drivinglicense', 'passport', 'passport_photo', 'tenthmarksheet', 'twelvethmarksheet', 'graduationcertificate', 'pgcertificate', 'otherdoc', 'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_drivinglicense', 'nom_passport', 'nom_passport_photo', 'nom_tenthmarksheet', 'nom_twelvethmarksheet', 'nom_graduationcertificate', 'nom_pgcertificate', 'nom_otherdoc'];
            
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    // Agar user ne deliberately nayi file upload ki hai (e.g. naya passbook)
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/customers'), $filename);
                    $data[$field] = 'uploads/customers/' . $filename;
                } elseif ($existingCustomer && !empty($existingCustomer->$field)) {
                    // Nayi file nahi aayi par purane record me file thi, to path automatically clone kar lo
                    $data[$field] = $existingCustomer->$field;
                }
            }

            $data['created_by'] = $context->profile_id ?? 'SYS';
            $data['status'] = ($context->is_god || in_array('customer_add_direct', $livePerms)) ? 'active' : 'pending';

            // 1. Communication Address Build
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

                // 2. Correspondence Address Build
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

           // 5. Naya Entry Save Karo
            $newCustomer = Customer::create($data);
            
            // 🔥 NAYA FIX: Declaration form ko real Customer ID ke sath update karna
            if ($request->has('declaration_token') && !empty($request->declaration_token)) {
                \App\Models\DeclarationForm::where('token_no', $request->declaration_token)
                    ->update(['customer_id' => $newCustomer->id]);
            }

            // 6. Timeline ke liye CustomerRecord table sync
            $this->syncCustomerRecord($newCustomer, $request->member_id);

            DB::commit();
            return response()->json([
                'status' => 'success', 
                'message' => "Customer saved successfully! ID: {$newCustomer->customer_id}",
                'data' => [
                    'id' => $newCustomer->id,
                    'customer_name' => $newCustomer->customer_name,
                    'customer_id' => $newCustomer->customer_id,
                    'customer_mobile' => $newCustomer->customer_mobile
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
public function show($id)
{
    $context = $this->getGlobalContext();
    $query = Customer::with(['company', 'branch.company', 'bank_details', 'teamHeadMember']);
    if ($context->is_god) {
        $query->withTrashed();
    }
    $customer = $query->find($id); 
    return response()->json(['data' => $customer]);
}

    public function update(Request $request, $id)
    {
        if (!$this->checkPermission('edit')) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);

        $context = $this->getGlobalContext();
        $customer = $context->is_god ? Customer::withTrashed()->findOrFail($id) : Customer::findOrFail($id);

       $data = $request->except([
    '_token', 'is_old_customer', 'old_customer_code', '_method',
    'comm_ward_no', 'comm_mohalla', 'comm_panchayat', 'comm_po', 'comm_ps', 'comm_block', 'comm_district', 'comm_state', 'comm_pincode', 'comm_landmark',
    'corr_ward_no', 'corr_mohalla', 'corr_panchayat', 'corr_po', 'corr_ps', 'corr_block', 'corr_district', 'corr_state', 'corr_pincode', 'corr_landmark'
]);
        unset($data['created_by']);
        if (empty($data['password'])) unset($data['password']);

        $fileFields = ['aadharcard', 'pancard', 'bank_passbook_pdf', 'drivinglicense', 'passport', 'passport_photo', 'tenthmarksheet', 'twelvethmarksheet', 'graduationcertificate', 'pgcertificate', 'otherdoc', 'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_drivinglicense', 'nom_passport', 'nom_passport_photo', 'nom_tenthmarksheet', 'nom_twelvethmarksheet', 'nom_graduationcertificate', 'nom_pgcertificate', 'nom_otherdoc'];
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/customers'), $filename);
                $data[$field] = 'uploads/customers/' . $filename;
            }
        }

        try {
            DB::beginTransaction();
            $companyIdForLock = $data['company_id'] ?? $customer->company_id;
            $lockedCompany = \App\Models\Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

         // Backfill Customer Code - 🔥 HAMESHA ABDPL-CUST 🔥
            if (empty($customer->customer_code) || !str_contains($customer->customer_code, 'ABDPL-CUST/')) {
                \App\Models\Company::where('id', 1)->lockForUpdate()->first();
                
                $prefixCode = "ABDPL-CUST/";
                $allCodes = Customer::withTrashed()->where('customer_code', 'LIKE', $prefixCode . '%')->pluck('customer_code');
                $maxCustCodeSeq = 0;
                foreach ($allCodes as $ccode) {
                    $parts = explode('/', $ccode);
                    $num = (int) end($parts);
                    if ($num > $maxCustCodeSeq) {
                        $maxCustCodeSeq = $num;
                    }
                }
                $paddedCustCodeSeq = str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
                $data['customer_code'] = "{$prefixCode}{$paddedCustCodeSeq}";
            }

            // Backfill Customer ID
            if (empty($customer->customer_id) || !str_contains($customer->customer_id, '-REG/')) {
                $prefixId = "{$companyCode}-REG/";
                $allIds = Customer::withTrashed()->where('customer_id', 'LIKE', $prefixId . '%')->pluck('customer_id');
                $maxCustIdSeq = 0;
                foreach ($allIds as $cid) {
                    $parts = explode('/', $cid);
                    $num = (int) end($parts);
                    if ($num > $maxCustIdSeq) {
                        $maxCustIdSeq = $num;
                    }
                }
                $paddedCustIdSeq = str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);
                $data['customer_id'] = "{$prefixId}{$paddedCustIdSeq}";
            }

            // 1. Communication Address Build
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

// 2. Correspondence Address Build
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

          $customer->update($data);

            // 🔥 NAYA FIX: Edit ke time bhi token link ho jaye
            if (!empty($request->declaration_token)) {
                \App\Models\DeclarationForm::where('token_no', $request->declaration_token)
                    ->update(['customer_id' => $customer->id]);
            }

            $this->syncCustomerRecord($customer, $request->member_id ?? $customer->member_id);
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Customer updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
    
    public function destroy($id)
    {
        if (!$this->checkPermission('delete')) return response()->json(['message' => 'Unauthorized!'], 403);
        Customer::findOrFail($id)->delete();
        return response()->json(['status' => 'success', 'message' => 'Customer moved to trash (Soft Deleted).']);
    }

    public function bulkDelete(Request $request)
    {
        if (!$this->checkPermission('delete')) return response()->json(['message' => 'Unauthorized!'], 403);
        $request->validate(['ids' => 'required|array']);
        Customer::whereIn('id', $request->ids)->delete();
        return response()->json(['status' => 'success', 'message' => count($request->ids) . ' Customers Soft Deleted.']);
    }

    public function restore($id)
    {
        $context = $this->getGlobalContext();
        if (!$context->is_god && !$this->checkPermission('restore')) {
            return response()->json(['message' => 'Unauthorized Access!'], 403);
        }
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $customer->restore();
        return response()->json(['status' => 'success', 'message' => 'Customer Restored Successfully!']);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['action' => 'required|in:approve,reject']);
        $customer = Customer::withTrashed()->findOrFail($id);
        $user = auth()->user();

        if ($request->action === 'approve') {
            if (!$this->checkPermission('appr')) return response()->json(['message' => 'Unauthorized'], 403);
            $customer->update(['status' => 'active']);
            $msg = "Customer Approved!";
        } else {
            if (!$this->checkPermission('rej')) return response()->json(['message' => 'Unauthorized'], 403);
            $customer->update(['status' => 'inactive']);
            $msg = "Customer Rejected!";
        }
        return response()->json(['status' => 'success', 'message' => $msg]);
    }

   public function directory(Request $request)
    {
        $user = auth()->user();
        $livePerms = self::getLiveActivePermissions($user);
        $context = $this->getGlobalContext();

        if (!in_array('cust_dir_view', $livePerms) && !$context->is_god) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

       $query = Customer::with([
            'branch.company',  // (Aapke purane relations jo bhi hon, unhe yahan rehne dein)
            'company',
            'teamHeadMember',  // 🔥 NAYA: Team Head ka naam backend se laane ke liye
            'associateMember'  // 🔥 NAYA: Associate Member ka naam laane ke liye
        ]);
        if ($context->is_god) {
            $query->withTrashed();
        }

        if (!$context->is_god) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                // 🔥 STRICT MATCH FIX 🔥 (No LIKE operator)
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                      ->orWhere('member_id', $context->profile_id);
                });
            }
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_id', 'LIKE', "%{$search}%")
                  ->orWhere('customer_code', 'LIKE', "%{$search}%")
                  ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
            });
        }

        // Fix Pagination Data Loss 
        $totalDataQuery = Customer::query();
        if ($context->is_god) $totalDataQuery->withTrashed();
        
        if (!$context->is_god) {
            if ($context->is_director) {
                $totalDataQuery->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $totalDataQuery->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                      ->orWhere('member_id', $context->profile_id);
                });
            }
        }
        
        $totalData = $totalDataQuery->count();
        $totalFiltered = $query->count();
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) $query->offset($start)->limit($length);

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->orderBy('id', 'desc')->get()
        ]);
    }

    // ==========================================
    // 🔥 NEW: TEAM HEAD & DECLARATION FORM LOGIC 🔥
    // ==========================================
    
 public function searchTeamHeads(Request $request)
    {
        $q = $request->q;
        $companyId = $request->company_id;
        $branchId = $request->branch_id; // 🔥 NAYA
        $contextProfileId = $request->profile_id;
        $contextRole = $request->role_level;

        $query = \App\Models\Member::with(['company'])->where('status', 'active');

        if (!empty($q)) {
            $query->where(function($sq) use ($q) {
                $sq->where('member_name', 'LIKE', "%{$q}%")
                   ->orWhere('member_id', 'LIKE', "%{$q}%");
            });
        }

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        // 🔥 NAYA: Sirf select ki hui branch ke team heads
        if (!empty($branchId)) {
            if (str_starts_with($branchId, 'HO_')) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $branchId);
            }
        }

        if ($contextRole === 'member' && !empty($contextProfileId)) {
            // Member ke liye sirf uske Upline ke log (Position >= 12) nikalenge
            $validUplineIds = $this->getValidUplineTeamHeads($contextProfileId);
            if (empty($validUplineIds)) {
                return response()->json(['status' => 'success', 'data' => []]);
            }
            $query->whereIn('member_id', $validUplineIds);
        } else {
            // Admin/Employee ke liye poori company ke Position >= 12
            $query->whereHas('designation', function($dq) {
                $dq->where('position', '>=', 12);
            });
        }

        $members = $query->limit(20)->get()->map(function($m) {
            $m->position = $m->designation_id ? (\App\Models\Designation::find($m->designation_id)->position ?? 12) : 12;
            return $m;
        });

        return response()->json(['status' => 'success', 'data' => $members]);
    }

    // 🔥 2. NAYA HELPER: Upline me aane wale saare MD, ED, FM (>= 12) nikalne ke liye 🔥
    private function getValidUplineTeamHeads($memberId)
    {
        $validIds = [];
        $currentMember = \App\Models\Member::where('member_id', $memberId)->first();
        $safetyCounter = 0;
        
        while ($currentMember && $safetyCounter < 100) {
            if (!empty($currentMember->designation_id)) {
                $designationObj = \App\Models\Designation::find($currentMember->designation_id);
                if ($designationObj) {
                    $pos = (int) $designationObj->position;
                    // Position >= 12 walo ko hi list me dalna hai
                    if ($pos >= 12 || stripos($designationObj->designation_name, 'marketing director') !== false) {
                        $validIds[] = $currentMember->member_id;
                    }
                }
            }
            
            if (empty($currentMember->sponsor_id) || $currentMember->sponsor_id == $currentMember->member_id) {
                break;
            }
            $currentMember = \App\Models\Member::where('member_id', $currentMember->sponsor_id)->first();
            $safetyCounter++;
        }
        return $validIds;
    }

    // 🔥 3. Auto-Fill Upline Team Head on Load 🔥
    public function getUplineTeamHead(Request $request)
    {
        $memberId = $request->member_id;
        if (!$memberId) return response()->json(['status' => 'error', 'message' => 'Missing Member ID']);

        $currentMember = \App\Models\Member::with(['company'])->where('member_id', $memberId)->first();
        $teamHead = null;
        $safetyCounter = 0;
        
        while ($currentMember && $safetyCounter < 50) {
            if (!empty($currentMember->designation_id)) {
                $designationObj = \App\Models\Designation::find($currentMember->designation_id);
                if ($designationObj) {
                    $pos = (int) $designationObj->position;
                    
                    if ($pos >= 12 || stripos($designationObj->designation_name, 'marketing director') !== false) {
                        $teamHead = $currentMember;
                        $teamHead->position = $pos;
                        break; 
                    }
                }
            }
            
            if (empty($currentMember->sponsor_id) || $currentMember->sponsor_id == $currentMember->member_id) {
                break;
            }
            
            $currentMember = \App\Models\Member::with(['company'])->where('member_id', $currentMember->sponsor_id)->first();
            $safetyCounter++;
        }

        if ($teamHead) {
            return response()->json([
                'status' => 'success', 
                'data' => [
                    'member_id' => $teamHead->member_id,
                    'member_name' => $teamHead->member_name,
                    'company_name' => $teamHead->company ? $teamHead->company->company_name : 'N/A',
                    'position' => $teamHead->position ?? 12
                ]
            ]);
        }
        return response()->json(['status' => 'error', 'message' => 'No Team Head found in upline.']);
    }

   // Fetch all active designations sorted by position (Filtered by Department & Company JSON)
    public function getAllDesignations(Request $request)
    {
        $context = $this->getGlobalContext();

        $query = \App\Models\Designation::where('status', 'active')
            ->whereHas('department', function ($q) use ($context) {
                // Sirf Associate/Marketing/Sales departments ke designations laaye
                $q->where(function($sub) {
                    $sub->where('department_name', 'LIKE', '%associate%')
                        ->orWhere('department_name', 'LIKE', '%marketing%')
                        ->orWhere('department_name', 'LIKE', '%sales%');
                });

                // JSON Company Scoping (Zero-Trust)
                if (!$context->is_god) {
                    $companyId = $context->company_id;
                    $q->where(function ($subQ) use ($companyId) {
                        $subQ->whereNull('company_ids')
                             ->orWhereJsonContains('company_ids', 'all')
                             ->orWhereJsonContains('company_ids', (string)$companyId)
                             ->orWhereJsonContains('company_ids', (int)$companyId);
                    });
                }
            });

        // Database se data lao
        $designations = $query->orderBy('position', 'desc')->get(['id', 'designation_name', 'position', 'plot_commission', 'construction_commission']);

        // Collection method se duplicates remove karo (designation_name ke aadhar par)
        $uniqueDesignations = $designations->unique('designation_name')->values();

        return response()->json(['status' => 'success', 'data' => $uniqueDesignations]);
    }

    // Downline fetch
    public function getDownlineMembers(Request $request)
    {
        $members = \App\Models\Member::where('sponsor_id', $request->sponsor_id)
            ->where('status', 'active')
            ->get(['member_id', 'member_name']);

        return response()->json(['status' => 'success', 'data' => $members]);
    }

// Save Form & Link to Customer (Without Deleting Old History)
 public function saveDeclarationForm(Request $request)
    {
        $context = $this->getGlobalContext();
        $token = 'DELF-' . rand(1000, 9999);

        $primaryCustId = null;
        $allCustIdsArray = [];

        // Check if customer_ids is present and handle '0' as valid string
        if ($request->has('customer_ids') && $request->customer_ids !== '') {
            if (is_string($request->customer_ids)) {
                $allCustIdsArray = explode(',', $request->customer_ids);
            } elseif (is_array($request->customer_ids)) {
                $allCustIdsArray = $request->customer_ids;
            }
        } elseif ($request->has('customer_id') && $request->customer_id !== '') {
            $allCustIdsArray = [$request->customer_id];
        }

        if (count($allCustIdsArray) > 0) {
            $primaryCustId = trim($allCustIdsArray[0]);
        }

        // 🔥 MAIN LOGIC: Agar ID '0' hai (Naya Customer), to Max ID + 1 nikalenge
        if ($primaryCustId === '0') {
            $primaryCustId = \App\Models\Customer::max('id') + 1;
        } elseif ($primaryCustId === null || $primaryCustId === '') {
            return response()->json(['status' => 'error', 'message' => 'No customer selected.']);
        }

        // Declaration Form create kar denge predicted ID ke sath
        \App\Models\DeclarationForm::create([
            'customer_id' => $primaryCustId, 
            'pb_no' => null,
            'declaration_form' => is_array($request->rows) ? json_encode($request->rows) : $request->rows, 
            'token_no' => $token,
            'created_by' => $context->profile_id ?? 'SYS'
        ]);

        $teamHeadId = $request->team_head_id ?? null;
        
        // 0 ko exclude karne ke liye filter karenge, taaki real customers update ho sakein
        $cleanIds = array_filter(array_map('intval', $allCustIdsArray), fn($id) => $id > 0);

        if (count($cleanIds) > 0) {
            if (!empty($teamHeadId)) {
                \App\Models\Customer::whereIn('id', $cleanIds)->update([
                    'declaration_token' => $token,
                    'team_head' => $teamHeadId
                ]);
            } else {
                \App\Models\Customer::whereIn('id', $cleanIds)->update([
                    'declaration_token' => $token
                ]);
            }
        }

        return response()->json(['status' => 'success', 'token_no' => $token]);
    }

    // ==========================================
    // 🔥 UPLINE & DOWNLINE HIERARCHY LOGIC 🔥
    // ==========================================

    // Helper: Recursively get all downline IDs
    private function getAllDownlineIds($sponsorId, &$allIds = []) {
        $children = \App\Models\Member::where('sponsor_id', $sponsorId)->pluck('member_id')->toArray();
        foreach ($children as $childId) {
            if (!in_array($childId, $allIds)) {
                $allIds[] = $childId;
                $this->getAllDownlineIds($childId, $allIds);
            }
        }
        return $allIds;
    }

    // API: Search Associate Member ONLY in Team Head's Downline
    public function searchAssociateMembers(Request $request)
{
    $q = $request->q;
    $companyId = $request->company_id;
    $teamHeadId = $request->team_head_id;

    // YAHAN SE 'strlen($q) < 3' WALI LINE HATA DI GAYI HAI
    $query = \App\Models\Member::with('company')->where('status', 'active');

    if ($companyId) {
        $query->where('company_id', $companyId);
    }

    if ($teamHeadId) {
        $downlineIds = [];
        $this->getAllDownlineIds($teamHeadId, $downlineIds);
        $downlineIds[] = $teamHeadId; 
        $query->whereIn('member_id', $downlineIds);
    }

    if (!empty($q)) {
        $query->where(function($sq) use ($q) {
            $sq->where('member_name', 'LIKE', "%{$q}%")
               ->orWhere('member_id', 'LIKE', "%{$q}%");
        });
    }

        $members = $query->limit(20)->get(['id', 'member_id', 'member_name', 'company_id']);
        return response()->json(['status' => 'success', 'data' => $members]);
    }

    // API: Member Login ke liye Upline Team Head Dhoondhna
    // public function getUplineTeamHead(Request $request)
    // {
    //     $memberId = $request->member_id;
    //     if (!$memberId) return response()->json(['status' => 'error', 'message' => 'Missing Member ID']);

    //     $currentMember = \App\Models\Member::with(['designation', 'company'])->where('member_id', $memberId)->first();
        
    //     $teamHead = null;
    //     $safetyCounter = 0; // Infinite loop se bachne ke liye
        
    //     while ($currentMember && $safetyCounter < 50) {
    //         if ($currentMember->designation) {
    //             $pos = (int) $currentMember->designation->position;
    //             $name = strtolower($currentMember->designation->designation_name);
                
    //             // Condition: Position 12 ya usse bada, YA Marketing Director ho
    //             if ($pos >= 12 || str_contains($name, 'marketing director')) {
    //                 $teamHead = $currentMember;
    //                 break;
    //             }
    //         }
            
    //         // Agar sponsor nahi hai ya root par aa gaye hain
    //         if (empty($currentMember->sponsor_id) || $currentMember->sponsor_id == $currentMember->member_id) {
    //             break;
    //         }
            
    //         // Upline me upar jao
    //         $currentMember = \App\Models\Member::with(['designation', 'company'])->where('member_id', $currentMember->sponsor_id)->first();
    //         $safetyCounter++;
    //     }

    //     if ($teamHead) {
    //         $compName = $teamHead->company ? $teamHead->company->company_name : 'N/A';
    //         return response()->json([
    //             'status' => 'success', 
    //             'data' => [
    //                 'member_id' => $teamHead->member_id,
    //                 'member_name' => $teamHead->member_name,
    //                 'company_name' => $compName
    //             ]
    //         ]);
    //     }

    //     return response()->json(['status' => 'error', 'message' => 'No Team Head found in upline.']);
    // }

    public function checkAadhar(Request $request)
{
    $request->validate([
        'aadhar_number' => 'required|string|max:12'
    ]);

    // Latest matching record nikalenge jisme saare zaroori relations hon
    $customer = Customer::with(['company', 'branch', 'teamHeadMember'])
        ->where('aadhar_number', $request->aadhar_number)
        ->orderBy('id', 'desc')
        ->first();

    if ($customer) {
        return response()->json([
            'status' => 'success',
            'exists' => true,
            'data' => $customer
        ]);
    }

    return response()->json([
        'status' => 'success',
        'exists' => false
    ]);
}




}