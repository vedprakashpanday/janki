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
        if ($action === 'add') {
            return in_array("customer_add_direct", $livePerms) || in_array("customer_add_request", $livePerms);
        }
        return in_array("customer_{$action}", $livePerms);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$this->checkPermission('view') && !$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $context = $this->getGlobalContext();
        $query = Customer::with(['branch.company'])->whereDate('created_at', now()->toDateString());

        if (!$context->is_god) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('created_by', 'LIKE', "%{$context->profile_id}%")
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

        $totalData = Customer::whereDate('created_at', now()->toDateString())->count();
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

    // 🔥 NAYA: Generate Credentials with -REG/ and -CUST/ Logic
    public function generateCredentials(Request $request)
    {
        $companyId = $request->company_id ?: 1;
        $company = Company::find($companyId);
        $companyPrefix = $company ? $company->company_code : 'CMP';
        
        // CUST ID (-REG/)
        $prefixId = "{$companyPrefix}-REG/";
        $lastCustomer = Customer::withTrashed()->where('customer_id', 'LIKE', $prefixId . '%')->orderBy('id', 'desc')->first();
        $nextSeqId = 1;
        if ($lastCustomer) {
            $parts = explode('/', $lastCustomer->customer_id);
            $nextSeqId = (int)end($parts) + 1;
        }
        $customerId = $prefixId . str_pad($nextSeqId, 3, '0', STR_PAD_LEFT);

        // CUST CODE (-CUST/)
        $prefixCode = "{$companyPrefix}-CUST/";
        $lastCodeCust = Customer::withTrashed()->where('customer_code', 'LIKE', $prefixCode . '%')->orderBy('id', 'desc')->first();
        $nextSeqCode = 1;
        if ($lastCodeCust) {
            $parts = explode('/', $lastCodeCust->customer_code);
            $nextSeqCode = (int)end($parts) + 1;
        }
        $customerCode = $prefixCode . str_pad($nextSeqCode, 2, '0', STR_PAD_LEFT);

        return response()->json([
            'status' => 'success', 
            'customer_id' => $customerId,
            'customer_code' => $customerCode
        ]);
    }

    public function store(Request $request)
    {
        if (!$this->checkPermission('add')) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        $request->validate(['customer_name' => 'required', 'customer_mobile' => 'required', 'registration_date' => 'required|date']);

        $context = $this->getGlobalContext();
        $user = auth()->user();
        $livePerms = self::getLiveActivePermissions($user);

        // member_id, team_head, declaration_token sab save hone do
        $data = $request->except(['_token', 'is_old_customer', 'old_customer_code']);

        $data['company_id'] = $request->company_id ?: ($context->company_id ?: ($user->company_id ?? 1));
        $data['branch_id'] = $request->branch_id ?: ($context->branch_id ?: ($user->branch_id ?? null));

        if (!empty($data['branch_id'])) {
            $branch = Branch::with('company')->find($data['branch_id']);
            $data['company_id'] = $branch ? $branch->company_id : $data['company_id'];
        }

       try {
            DB::beginTransaction();

            $lockedCompany = \App\Models\Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            if ($request->is_old_customer == 'true' || $request->is_old_customer == 1) {
                $existingCustomer = Customer::where('customer_id', $request->customer_id)->first();
                if ($existingCustomer) {
                    if (empty($existingCustomer->customer_code)) {
                        $maxCustCodeSeq = 0;
                        $allCustCodes = Customer::withTrashed()->where('company_id', $data['company_id'])->whereNotNull('customer_code')->pluck('customer_code');
                        foreach ($allCustCodes as $ccode) {
                            if(str_contains($ccode, '-CUST/')){
                                $parts = explode('/', $ccode);
                                $seqPart = end($parts);
                                if (is_numeric($seqPart) && (int)$seqPart > $maxCustCodeSeq) $maxCustCodeSeq = (int)$seqPart;
                            }
                        }
                        $nextCustCodeSeq = str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
                        $existingCustomer->customer_code = "{$companyCode}-CUST/{$nextCustCodeSeq}";
                    }

                    $existingCustomer->update([
                        'company_id' => $data['company_id'],
                        'branch_id'  => $data['branch_id'],
                        'member_id'  => $request->member_id,
                        'team_head'  => $request->team_head,
                        'declaration_token' => $request->declaration_token,
                        'customer_code' => $existingCustomer->customer_code
                    ]);

                    $this->syncCustomerRecord($existingCustomer, $request->member_id);
                    DB::commit();
                    return response()->json(['status' => 'success', 'message' => "Old Customer mapped successfully! ID: {$existingCustomer->customer_id}"]);
                }
            }

            // A. Generate CUSTOMER ID (-REG/001)
            $maxCustIdSeq = 0;
            $allCustIds = Customer::withTrashed()->where('company_id', $data['company_id'])->pluck('customer_id');
            foreach ($allCustIds as $cid) {
                if(str_contains($cid, '-REG/')){
                    $parts = explode('/', $cid);
                    $seqPart = end($parts);
                    if (is_numeric($seqPart) && (int)$seqPart > $maxCustIdSeq) $maxCustIdSeq = (int)$seqPart;
                }
            }
            $nextCustIdSeq = str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);
            $data['customer_id'] = "{$companyCode}-REG/{$nextCustIdSeq}";

            // B. Generate CUSTOMER CODE (-CUST/01)
            $maxCustCodeSeq = 0;
            $allCustCodes = Customer::withTrashed()->where('company_id', $data['company_id'])->whereNotNull('customer_code')->pluck('customer_code');
            foreach ($allCustCodes as $ccode) {
                if(str_contains($ccode, '-CUST/')){
                    $parts = explode('/', $ccode);
                    $seqPart = end($parts);
                    if (is_numeric($seqPart) && (int)$seqPart > $maxCustCodeSeq) $maxCustCodeSeq = (int)$seqPart;
                }
            }
            $nextCustCodeSeq = str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
            $data['customer_code'] = "{$companyCode}-CUST/{$nextCustCodeSeq}";

            $fileFields = ['aadharcard', 'pancard', 'bank_passbook_pdf', 'drivinglicense', 'passport', 'passport_photo', 'tenthmarksheet', 'twelvethmarksheet', 'graduationcertificate', 'pgcertificate', 'otherdoc', 'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_drivinglicense', 'nom_passport', 'nom_passport_photo', 'nom_tenthmarksheet', 'nom_twelvethmarksheet', 'nom_graduationcertificate', 'nom_pgcertificate', 'nom_otherdoc'];
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/customers'), $filename);
                    $data[$field] = 'uploads/customers/' . $filename;
                }
            }

            $data['created_by'] = $context->profile_id ?? 'SYS';
            $data['status'] = ($context->is_god || in_array('customer_add_direct', $livePerms)) ? 'active' : 'pending';

            $newCustomer = Customer::create($data);
            $this->syncCustomerRecord($newCustomer, $request->member_id);

           // 🔥 UPDATE: Return exact customer data so Booking UI can auto-select it 🔥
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
        $query = Customer::with(['branch.company']);
        if ($context->is_god) $query->withTrashed();

        $customer = $query->findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $customer]);
    }

    public function update(Request $request, $id)
    {
        if (!$this->checkPermission('edit')) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);

        $context = $this->getGlobalContext();
        $customer = $context->is_god ? Customer::withTrashed()->findOrFail($id) : Customer::findOrFail($id);

        $data = $request->except(['_token', '_method', 'old_customer_code']);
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

            // Backfill Customer Code
            if (empty($customer->customer_code) || !str_contains($customer->customer_code, '-CUST/')) {
                $maxCustCodeSeq = 0;
                $allCustCodes = Customer::withTrashed()->where('company_id', $companyIdForLock)->whereNotNull('customer_code')->pluck('customer_code');
                foreach ($allCustCodes as $ccode) {
                    if(str_contains($ccode, '-CUST/')){
                        $parts = explode('/', $ccode);
                        $seqPart = end($parts);
                        if (is_numeric($seqPart) && (int)$seqPart > $maxCustCodeSeq) $maxCustCodeSeq = (int)$seqPart;
                    }
                }
                $nextCustCodeSeq = str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
                $data['customer_code'] = "{$companyCode}-CUST/{$nextCustCodeSeq}";
            }

            // Backfill Customer ID
            if (empty($customer->customer_id) || !str_contains($customer->customer_id, '-REG/')) {
                $maxCustIdSeq = 0;
                $allCustIds = Customer::withTrashed()->where('company_id', $companyIdForLock)->pluck('customer_id');
                foreach ($allCustIds as $cid) {
                    if(str_contains($cid, '-REG/')){
                        $parts = explode('/', $cid);
                        $seqPart = end($parts);
                        if (is_numeric($seqPart) && (int)$seqPart > $maxCustIdSeq) $maxCustIdSeq = (int)$seqPart;
                    }
                }
                $nextCustIdSeq = str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);
                $data['customer_id'] = "{$companyCode}-REG/{$nextCustIdSeq}";
            }

            $customer->update($data);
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

        $query = Customer::with(['branch.company']);
        if ($context->is_god) {
            $query->withTrashed();
        }

        if (!$context->is_god) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('created_by', 'LIKE', "%{$context->profile_id}%")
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

        $totalData = Customer::count();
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
    
 // 🔥 1. Search Team Heads (Strict Upline For Members) 🔥
    public function searchTeamHeads(Request $request)
    {
        $q = $request->q;
        $companyId = $request->company_id;
        $contextProfileId = $request->profile_id;
        $contextRole = $request->role_level;

        if (strlen($q) < 3) return response()->json(['status' => 'success', 'data' => []]);

        $query = \App\Models\Member::with(['company'])
            ->where('status', 'active')
            ->where(function($sq) use ($q) {
                $sq->where('member_name', 'LIKE', "%{$q}%")
                   ->orWhere('member_id', 'LIKE', "%{$q}%");
            });

        if ($companyId) {
            $query->where('company_id', $companyId);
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
        $designations = $query->orderBy('position', 'desc')->get(['id', 'designation_name', 'position']);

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

        // 🔥 FIX: Clean customer array from string 🔥
        $primaryCustId = null;
        $allCustIdsArray = [];

        if ($request->has('customer_ids') && !empty($request->customer_ids)) {
            if (is_string($request->customer_ids)) {
                $allCustIdsArray = explode(',', $request->customer_ids);
            } elseif (is_array($request->customer_ids)) {
                $allCustIdsArray = $request->customer_ids;
            }
        } elseif ($request->has('customer_id') && !empty($request->customer_id)) {
            $allCustIdsArray = [$request->customer_id];
        }

        if (count($allCustIdsArray) > 0) {
            $primaryCustId = trim($allCustIdsArray[0]);
        }

        if (!$primaryCustId) {
            return response()->json(['status' => 'error', 'message' => 'No customer selected.']);
        }

        \App\Models\DeclarationForm::create([
            'customer_id' => $primaryCustId, 
            'pb_no' => null,
            'declaration_form' => is_array($request->rows) ? json_encode($request->rows) : $request->rows, 
            'token_no' => $token,
            'created_by' => $context->profile_id ?? 'SYS'
        ]);

        // 🔥 FIX: Customer ko Team head aur Token assign karo 🔥
        $teamHeadId = $request->team_head_id ?? null;

        // Ensure array elements are integers for whereIn
        $cleanIds = array_map('intval', $allCustIdsArray);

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

        if (strlen($q) < 3) return response()->json(['status' => 'success', 'data' => []]);

        $query = \App\Models\Member::with('company')->where('status', 'active');

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        // 🔥 Sirf Team Head ki downline ko allow karein
        if ($teamHeadId) {
            $downlineIds = [];
            $this->getAllDownlineIds($teamHeadId, $downlineIds);
            $downlineIds[] = $teamHeadId; // Team head khud bhi apna associate ho sakta hai
            
            $query->whereIn('member_id', $downlineIds);
        }

        $query->where(function($sq) use ($q) {
            $sq->where('member_name', 'LIKE', "%{$q}%")
               ->orWhere('member_id', 'LIKE', "%{$q}%");
        });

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

}