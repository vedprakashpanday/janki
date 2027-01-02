<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRecord;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Jobs\ProcessCustomerDocumentsJob;

class CustomerController extends Controller
{

    private function hasCustomerAdminPower($context = null): bool
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) return false;

        return $context->is_god
            || in_array($context->role_level, ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'])
            || $this->hasModuleAdminPower($context, 'customer')
            || $this->hasModuleAdminPower($context, 'customers')
            || $this->hasModuleAdminPower($context, 'cust_dir');
    }

    private function resolveDeletedByName($code)
    {
        if (empty($code)) return null;
        $code = trim((string) $code);

        $emp = \App\Models\Employee::where('member_id', $code)->first();
        if ($emp) return ($emp->full_name ?? 'N/A') . " ({$emp->member_id})";

        $ceo = \App\Models\SuperAdmin::where('ceo_id', $code)->first();
        if ($ceo) return ($ceo->full_name ?? 'N/A') . " ({$ceo->ceo_id})";

        $dir = \App\Models\Director::where('director_id', $code)->first();
        if ($dir) return ($dir->full_name ?? 'N/A') . " ({$dir->director_id})";

        if (is_numeric($code)) {
            $adminUser = \App\Models\User::find((int) $code);
            if ($adminUser) return ($adminUser->name ?? 'Admin') . " (Admin)";
        }

        return $code;
    }

    private function addressLabelMap(): array
    {
        return [
            'Ward No/House No.' => 'ward_no',
            'Mohalla/Village'   => 'mohalla',
            'Panchayat'         => 'panchayat',
            'Post Office'       => 'po',
            'Police Station'    => 'ps',
            'Block/Circle'      => 'block',
            'District'          => 'district',
            'State'             => 'state',
            'Pincode'           => 'pincode',
            'Landmark'          => 'landmark',
        ];
    }

    private function buildAddressString(Request $request, string $prefix): string
    {
        $arr = [];
        foreach ($this->addressLabelMap() as $lbl => $k) {
            $val = trim((string) $request->input("{$prefix}_{$k}"));
            $arr[] = "{$lbl} :- " . ($val !== '' ? $val : 'N/A');
        }
        return implode(', ', $arr);
    }

    private function buildAddressJson(Request $request, string $prefix): array
    {
        $obj = [];
        foreach ($this->addressLabelMap() as $lbl => $k) {
            $obj[$lbl] = trim((string) $request->input("{$prefix}_{$k}"));
        }
        return $obj;
    }

    private function customerFileFields(): array
    {
        return [
            'aadharcard',
            'pancard',
            'bank_passbook_pdf',
            'drivinglicense',
            'passport',
            'passport_photo',
            'signature_photo',
            'tenthmarksheet',
            'twelvethmarksheet',
            'graduationcertificate',
            'pgcertificate',
            'otherdoc',
            'kyc_pdf',
            'nom_aadharcard',
            'nom_pancard',
            'nom_bankpassbook',
            'nom_drivinglicense',
            'nom_passport',
            'nom_passport_photo',
            'nom_signature_photo',
            'nom_tenthmarksheet',
            'nom_twelvethmarksheet',
            'nom_graduationcertificate',
            'nom_pgcertificate',
            'nom_otherdoc',
        ];
    }


    private function syncBanks(Request $request, Customer $customer, $user = null): void
    {
        $banks = $request->input('banks', []);
        $bankKey = $customer->customer_code ?: $customer->customer_id;

        DB::table('tbl_bank_details')->where('member_id', $bankKey)->delete();
        $creatorCode = $user ? ($user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id) : '';

        foreach ($banks as $b) {
            if (!empty($b['account_no'])) {
                DB::table('tbl_bank_details')->insert([
                    'company_id'   => $customer->company_id ?? 1,
                    'branch_id'    => $customer->branch_id,
                    'member_id'    => $bankKey,
                    'account_name' => $b['account_name'] ?? null,
                    'account_no'   => $b['account_no'] ?? null,
                    'account_type' => $b['account_type'] ?? 'saving',
                    'bank_name'    => $b['bank_name'] ?? null,
                    'branch'       => $b['branch'] ?? null,
                    'ifsc_code'    => !empty($b['ifsc_code']) ? strtoupper($b['ifsc_code']) : null,
                    'created_by'   => $creatorCode,
                    'status'       => $customer->status === 'active' ? 'active' : 'pending',
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
    }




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
        if ($this->hasCustomerAdminPower($context)) return true;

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
        $isAdminPower = $this->hasCustomerAdminPower($context);

        $query = Customer::with([
            'branch.company',
            'company',
            'teamHeadMember',
            'associateMember',
        ])->whereDate('created_at', now()->toDateString());

        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if ($isAdminPower) {
            $query->withTrashed();
            if ($request->filled('company_id')) {
                $query->where('company_id', $request->company_id);
            }
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) {
                    $query->whereNull('branch_id');
                } else {
                    $query->where('branch_id', $bVal);
                }
            }
        } else {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee) {
                $query->where('created_by', $context->profile_id);
            } elseif ($context->is_member) {
                $downlineIds = [];
                $this->getAllDownlineIds($context->profile_id, $downlineIds);
                $downlineIds[] = $context->profile_id;
                $query->where(function ($q) use ($context, $downlineIds) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhereIn('member_id', $downlineIds)
                        ->orWhere('team_head', $context->profile_id);
                });
            }
        }


        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('branch_id')) {
            $bVal = (string) $request->branch_id;
            if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $bVal);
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

        $totalDataQuery = Customer::whereDate('created_at', now()->toDateString());
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $totalDataQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if ($isAdminPower) {
            $totalDataQuery->withTrashed();
        } else {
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
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $rows = $query->orderBy('id', 'desc')->get();
        $rows->transform(function ($c) {
            $c->deleted_by_name = $this->resolveDeletedByName($c->deleted_by);
            return $c;
        });

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $rows,
        ]);
    }

    public function searchOldCustomer(Request $request)
    {
        $query = Customer::query();
        $context = $this->getGlobalContext();
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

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
        $allCodes = Customer::withoutGlobalScope('tenant_company_scope')->withTrashed()->whereNotNull('customer_code')->pluck('customer_code');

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
        if (!$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $isDraft = $request->boolean('is_draft');

        if ($isDraft) {
            $request->validate([
                'company_id'      => 'required|exists:companies,id',
                'customer_name'   => 'required|string|max:255',
                'customer_mobile' => 'required|digits:10',
                'aadhar_number'   => 'required|digits:12',
            ]);
        } else {
            $rules = $this->applyQuickAddRules($request, [
                'company_id'           => 'required|exists:companies,id',
                'team_head'            => 'required',
                'registration_date'    => 'required|date',
                'customer_name'        => 'required|string|max:255',
                'father_name'          => 'required|string|max:255',
                'gender'               => 'required',
                'marital_status'       => 'required|in:Married,Unmarried,Other',
                'dob'                  => 'required|date',
                'customer_mobile'      => 'required|digits:10',
                'aadhar_number'        => 'required|digits:12',
                'pan_number'           => 'required|string|max:10',
                'comm_ward_no'         => 'required',
                'comm_mohalla'         => 'required',
                'comm_panchayat'       => 'required',
                'comm_po'              => 'required',
                'comm_ps'              => 'required',
                'comm_block'           => 'required',
                'comm_district'        => 'required',
                'comm_state'           => 'required',
                'comm_pincode'         => 'required|digits:6',
                'comm_landmark'        => 'required',
                'corr_ward_no'         => 'required',
                'corr_mohalla'         => 'required',
                'corr_panchayat'       => 'required',
                'corr_po'              => 'required',
                'corr_ps'              => 'required',
                'corr_block'           => 'required',
                'corr_district'        => 'required',
                'corr_state'           => 'required',
                'corr_pincode'         => 'required|digits:6',
                'corr_landmark'        => 'required',
                'banks'                => 'nullable|array',
                'nominee_name'         => 'required|string|max:255',
                'nominee_relation'     => 'required|string|max:100',
                'nominee_father_name'  => 'nullable|string|max:255',
                'nominee_mobile'       => 'required|digits:10',
                'nominee_aadhar'       => 'nullable|digits:12',
                'aadharcard'           => 'required_without:old_aadharcard|file|mimes:pdf|max:5120',
                'pancard'              => 'required_without:old_pancard|file|mimes:pdf|max:5120',
                'bank_passbook_pdf'    => 'required_without:old_bank_passbook_pdf|file|mimes:pdf|max:5120',
                'passport_photo'       => 'required_without:old_passport_photo|image|max:5120',
                'nom_aadharcard'       => 'nullable|file|mimes:pdf|max:5120',
            ]);
            $request->validate($rules);
        }



        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasCustomerAdminPower($context);
        $user = auth()->user();
        $livePerms = self::getLiveActivePermissions($user);

        $data = $request->except([
            '_token',
            'is_old_customer',
            'old_customer_code',
            '_method',
            'quick_add',
            'banks',
            'is_draft',
            'comm_ward_no',
            'comm_mohalla',
            'comm_panchayat',
            'comm_po',
            'comm_ps',
            'comm_block',
            'comm_district',
            'comm_state',
            'comm_pincode',
            'comm_landmark',
            'corr_ward_no',
            'corr_mohalla',
            'corr_panchayat',
            'corr_po',
            'corr_ps',
            'corr_block',
            'corr_district',
            'corr_state',
            'corr_pincode',
            'corr_landmark',
            'nom_comm_ward_no',
            'nom_comm_mohalla',
            'nom_comm_panchayat',
            'nom_comm_po',
            'nom_comm_ps',
            'nom_comm_block',
            'nom_comm_district',
            'nom_comm_state',
            'nom_comm_pincode',
            'nom_comm_landmark',
            'nom_corr_ward_no',
            'nom_corr_mohalla',
            'nom_corr_panchayat',
            'nom_corr_po',
            'nom_corr_ps',
            'nom_corr_block',
            'nom_corr_district',
            'nom_corr_state',
            'nom_corr_pincode',
            'nom_corr_landmark',
        ]);

        $data['company_id'] = $request->company_id ?: ($context->company_id ?: ($user->company_id ?? 1));
        $branchIdRaw = (string) $request->branch_id;
        $isHO = empty($branchIdRaw) || $branchIdRaw === 'null' || str_starts_with($branchIdRaw, 'HO_');

        if (!$isHO) {
            $branch = Branch::with('company')->find($branchIdRaw);
            $data['branch_id']  = $branch ? $branch->id : null;
            $data['company_id'] = $branch ? $branch->company_id : $data['company_id'];
        } else {
            $data['branch_id'] = null;
            if (str_starts_with($branchIdRaw, 'HO_')) {
                $data['company_id'] = str_replace('HO_', '', $branchIdRaw);
            }
        }

        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $data['company_id'])) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }


        // Marital status rules
        if ($request->marital_status === 'Unmarried') {
            $data['spouse_name'] = null;
            $data['date_of_anniversary'] = null;
        } elseif ($request->marital_status === 'Other') {
            $data['date_of_anniversary'] = null;
        }

        $data['pan_number'] = strtoupper($request->pan_number);
        $data['communication_address']  = $this->buildAddressString($request, 'comm');
        $data['correspondence_address'] = $this->buildAddressString($request, 'corr');
        $data['nominee_address_json']   = [
            'communication_address'  => $this->buildAddressJson($request, 'nom_comm'),
            'correspondence_address' => $this->buildAddressJson($request, 'nom_corr'),
        ];
        $data['nominee_address'] = $this->buildAddressString($request, 'nom_comm');

        // Legacy first bank sync
        $banks = $request->input('banks', []);
        if (!empty($banks[0])) {
            $data['account_name'] = $banks[0]['account_name'] ?? null;
            $data['account_no']   = $banks[0]['account_no'] ?? null;
            $data['account_type'] = $banks[0]['account_type'] ?? null;
            $data['bank_name']    = $banks[0]['bank_name'] ?? null;
            $data['branch']       = $banks[0]['branch'] ?? null;
            $data['ifsc_code']    = !empty($banks[0]['ifsc_code']) ? strtoupper($banks[0]['ifsc_code']) : null;
        }

        try {
            DB::beginTransaction();

            $lockedCompany = Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $companyCode   = $lockedCompany ? $lockedCompany->company_code : 'CMP';
            Company::where('id', 1)->lockForUpdate()->first();

            $existingCustomer = Customer::withoutGlobalScope('tenant_company_scope')->where('aadhar_number', $request->aadhar_number)->orderBy('id', 'desc')->first();


            $allIds = Customer::withTrashed()->where('company_id', $data['company_id'])->pluck('customer_id');
            $maxCustIdSeq = 0;
            foreach ($allIds as $cid) {
                if (preg_match('/(\d+)$/', $cid, $matches)) {
                    $num = (int) $matches[1];
                    if ($num > $maxCustIdSeq) $maxCustIdSeq = $num;
                }
            }
            $data['customer_id'] = "{$companyCode}-REG/" . str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);

            if ($existingCustomer && !empty($existingCustomer->customer_code)) {
                $data['customer_code'] = $existingCustomer->customer_code;
            } else {
                $allCodes = Customer::withoutGlobalScope('tenant_company_scope')->withTrashed()->whereNotNull('customer_code')->pluck('customer_code');

                $maxCustCodeSeq = 0;
                foreach ($allCodes as $ccode) {
                    if (preg_match('/(\d+)$/', $ccode, $matches)) {
                        $num = (int) $matches[1];
                        if ($num > $maxCustCodeSeq) $maxCustCodeSeq = $num;
                    }
                }
                $data['customer_code'] = "ABDPL-CUST/" . str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
            }

            // Stage uploaded files for ProcessCustomerDocumentsJob
            $stagedFiles = [];
            $tempDir = storage_path('app/temp_customer_docs');
            if (!is_dir($tempDir)) mkdir($tempDir, 0775, true);

            foreach ($this->customerFileFields() as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $tempName = time() . '_' . uniqid() . '_' . $field . '.' . $file->getClientOriginalExtension();
                    $file->move($tempDir, $tempName);
                    $stagedFiles[$field] = $tempDir . DIRECTORY_SEPARATOR . $tempName;
                    unset($data[$field]);
                } elseif ($request->filled('old_' . $field)) {
                    $data[$field] = $request->input('old_' . $field);
                } elseif ($existingCustomer && !empty($existingCustomer->$field)) {
                    $data[$field] = $existingCustomer->$field;
                }
                unset($data['old_' . $field]);
            }

            $data['created_by'] = $context->profile_id ?? 'SYS';
            $canDirect = $isAdminPower
                || in_array('customer_add_direct', $livePerms)
                || in_array('cust_dir_add_direct', $livePerms);

            if ($isDraft) {
                $data['status'] = 'pending';
            } else {
                $data['status'] = $canDirect ? 'active' : 'pending';
                if ($canDirect) {
                    $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
                }
            }


            $data = array_filter($data, fn($k) => !str_starts_with((string) $k, 'old_'), ARRAY_FILTER_USE_KEY);
            $newCustomer = Customer::create($data);

            $this->syncBanks($request, $newCustomer, $user);

            if ($request->filled('declaration_token')) {
                \App\Models\DeclarationForm::where('token_no', $request->declaration_token)
                    ->update(['customer_id' => $newCustomer->id]);
            }

            $this->syncCustomerRecord($newCustomer, $request->member_id);

            DB::commit();

            if (!empty($stagedFiles)) {
                ProcessCustomerDocumentsJob::dispatch($newCustomer->id, $stagedFiles);
            }

            return response()->json([
                'status'  => 'success',
                'message' => "Customer saved successfully! ID: {$newCustomer->customer_id}",
                'data'    => [
                    'id'              => $newCustomer->id,
                    'customer_name'   => $newCustomer->customer_name,
                    'customer_id'     => $newCustomer->customer_id,
                    'customer_mobile' => $newCustomer->customer_mobile,
                ],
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

        if ($this->hasCustomerAdminPower($context)) {
            $query->withTrashed();
        }

        $customer = $query->find($id);
        if ($customer && $context && $context->is_director && !$this->isCompanyAllowed($context, $customer->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        if ($customer) {
            $bankKey = $customer->customer_code ?: $customer->customer_id;
            $customer->banks = DB::table('tbl_bank_details')
                ->where('member_id', $bankKey)
                ->get();
        }

        return response()->json(['data' => $customer]);
    }

    public function update(Request $request, $id)
    {
        if (!$this->checkPermission('edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasCustomerAdminPower($context);
        $customer = $isAdminPower ? Customer::withTrashed()->findOrFail($id) : Customer::findOrFail($id);

        if ($context && $context->is_director) {
            $targetCompId = $request->filled('company_id') ? $request->company_id : $customer->company_id;
            if (!$this->isCompanyAllowed($context, $customer->company_id) || !$this->isCompanyAllowed($context, $targetCompId)) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
            }
        }


        $data = $request->except([
            '_token',

            'is_old_customer',
            'old_customer_code',
            '_method',
            'banks',
            'is_draft',
            'comm_ward_no',
            'comm_mohalla',
            'comm_panchayat',
            'comm_po',
            'comm_ps',
            'comm_block',
            'comm_district',
            'comm_state',
            'comm_pincode',
            'comm_landmark',
            'corr_ward_no',
            'corr_mohalla',
            'corr_panchayat',
            'corr_po',
            'corr_ps',
            'corr_block',
            'corr_district',
            'corr_state',
            'corr_pincode',
            'corr_landmark',
            'nom_comm_ward_no',
            'nom_comm_mohalla',
            'nom_comm_panchayat',
            'nom_comm_po',
            'nom_comm_ps',
            'nom_comm_block',
            'nom_comm_district',
            'nom_comm_state',
            'nom_comm_pincode',
            'nom_comm_landmark',
            'nom_corr_ward_no',
            'nom_corr_mohalla',
            'nom_corr_panchayat',
            'nom_corr_po',
            'nom_corr_ps',
            'nom_corr_block',
            'nom_corr_district',
            'nom_corr_state',
            'nom_corr_pincode',
            'nom_corr_landmark',
        ]);

        unset($data['created_by']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $branchIdRaw = (string) $request->branch_id;
        if (empty($branchIdRaw) || $branchIdRaw === 'null' || str_starts_with($branchIdRaw, 'HO_')) {
            $data['branch_id'] = null;
        }

        if ($request->marital_status === 'Unmarried') {
            $data['spouse_name'] = null;
            $data['date_of_anniversary'] = null;
        } elseif ($request->marital_status === 'Other') {
            $data['date_of_anniversary'] = null;
        }

        if ($request->filled('pan_number')) {
            $data['pan_number'] = strtoupper($request->pan_number);
        }

        $data['communication_address']  = $this->buildAddressString($request, 'comm');
        $data['correspondence_address'] = $this->buildAddressString($request, 'corr');
        $data['nominee_address_json']   = [
            'communication_address'  => $this->buildAddressJson($request, 'nom_comm'),
            'correspondence_address' => $this->buildAddressJson($request, 'nom_corr'),
        ];
        if ($request->filled('nom_comm_mohalla') || $request->filled('nom_comm_ward_no')) {
            $data['nominee_address'] = $this->buildAddressString($request, 'nom_comm');
        }

        // Legacy first bank sync
        $banks = $request->input('banks', []);
        if (!empty($banks[0])) {
            $data['account_name'] = $banks[0]['account_name'] ?? null;
            $data['account_no']   = $banks[0]['account_no'] ?? null;
            $data['account_type'] = $banks[0]['account_type'] ?? null;
            $data['bank_name']    = $banks[0]['bank_name'] ?? null;
            $data['branch']       = $banks[0]['branch'] ?? null;
            $data['ifsc_code']    = !empty($banks[0]['ifsc_code']) ? strtoupper($banks[0]['ifsc_code']) : null;
        }

        // Stage uploaded files for background job
        $stagedFiles = [];
        $tempDir = storage_path('app/temp_customer_docs');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        foreach ($this->customerFileFields() as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $tempName = time() . '_' . uniqid() . '_' . $field . '.' . $file->getClientOriginalExtension();
                $file->move($tempDir, $tempName);
                $stagedFiles[$field] = $tempDir . DIRECTORY_SEPARATOR . $tempName;
            }
            unset($data['old_' . $field]);
        }

        $data = array_filter($data, fn($k) => !str_starts_with((string) $k, 'old_'), ARRAY_FILTER_USE_KEY);

        try {
            DB::beginTransaction();

            $companyIdForLock = $data['company_id'] ?? $customer->company_id;
            $lockedCompany = Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // Backfill Customer Code - Hamesha ABDPL-CUST/
            if (empty($customer->customer_code) || !str_contains($customer->customer_code, 'ABDPL-CUST/')) {
                Company::where('id', 1)->lockForUpdate()->first();
                $prefixCode = "ABDPL-CUST/";
                $allCodes = Customer::withoutGlobalScope('tenant_company_scope')->withTrashed()->where('customer_code', 'LIKE', $prefixCode . '%')->pluck('customer_code');

                $maxCustCodeSeq = 0;
                foreach ($allCodes as $ccode) {
                    $parts = explode('/', $ccode);
                    $num = (int) end($parts);
                    if ($num > $maxCustCodeSeq) $maxCustCodeSeq = $num;
                }
                $data['customer_code'] = $prefixCode . str_pad($maxCustCodeSeq + 1, 2, '0', STR_PAD_LEFT);
            }

            // Backfill Customer ID
            if (empty($customer->customer_id) || !str_contains($customer->customer_id, '-REG/')) {
                $prefixId = "{$companyCode}-REG/";
                $allIds = Customer::withTrashed()->where('customer_id', 'LIKE', $prefixId . '%')->pluck('customer_id');
                $maxCustIdSeq = 0;
                foreach ($allIds as $cid) {
                    $parts = explode('/', $cid);
                    $num = (int) end($parts);
                    if ($num > $maxCustIdSeq) $maxCustIdSeq = $num;
                }
                $data['customer_id'] = $prefixId . str_pad($maxCustIdSeq + 1, 3, '0', STR_PAD_LEFT);
            }

            $isDraft = $request->boolean('is_draft');
            if ($isDraft) {
                $data['status'] = 'draft';
            } elseif ($customer->status === 'draft') {
                $user = auth()->user();
                $livePerms = self::getLiveActivePermissions($user);
                $canDirect = $isAdminPower
                    || in_array('customer_add_direct', $livePerms)
                    || in_array('cust_dir_add_direct', $livePerms);

                $data['status'] = $canDirect ? 'active' : 'pending';
                if ($canDirect) {
                    $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
                }
            }

            $customer->update($data);
            $this->syncBanks($request, $customer, auth()->user());

            if ($request->filled('declaration_token')) {
                \App\Models\DeclarationForm::where('token_no', $request->declaration_token)
                    ->update(['customer_id' => $customer->id]);
            }

            $this->syncCustomerRecord($customer, $request->member_id ?? $customer->member_id);

            DB::commit();

            if (!empty($stagedFiles)) {
                ProcessCustomerDocumentsJob::dispatch($customer->id, $stagedFiles);
            }

            return response()->json(['status' => 'success', 'message' => 'Customer updated successfully', 'data' => ['id' => $customer->id]]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        if (!$this->checkPermission('delete')) return response()->json(['message' => 'Unauthorized!'], 403);
        $user = auth()->user();
        $customer = Customer::findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $customer->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $customer->deleted_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
        $customer->save();
        $customer->delete();
        return response()->json(['status' => 'success', 'message' => 'Customer moved to trash (Soft Deleted).']);
    }

    public function bulkDelete(Request $request)
    {
        if (!$this->checkPermission('delete')) return response()->json(['message' => 'Unauthorized!'], 403);
        $request->validate(['ids' => 'required|array']);
        $user = auth()->user();
        $deletedBy = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');

        $dirCtx = $this->getGlobalContext();
        $q = Customer::whereIn('id', $request->ids);
        if ($dirCtx && $dirCtx->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($dirCtx);
            $q->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $rows = $q->get();

        foreach ($rows as $c) {
            $c->deleted_by = $deletedBy;
            $c->save();
            $c->delete();
        }
        return response()->json(['status' => 'success', 'message' => count($rows) . ' Customers Soft Deleted.']);
    }

    public function bulkDeletePermanent(Request $request)
    {
        if (!$this->hasCustomerAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete.'], 403);
        }
        $ids = $request->ids ?? [];
        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No customers selected!'], 400);

        $dirCtx = $this->getGlobalContext();
        $q = Customer::withTrashed()->whereIn('id', $ids);
        if ($dirCtx && $dirCtx->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($dirCtx);
            $q->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $rows = $q->get();

        foreach ($rows as $c) {
            DB::table('tbl_bank_details')->where('member_id', $c->customer_code)->delete();
            $c->forceDelete();
        }
        return response()->json(['status' => 'success', 'message' => 'Selected customers permanently deleted!']);
    }

    public function restore($id)
    {
        if (!$this->hasCustomerAdminPower() && !$this->checkPermission('restore')) {
            return response()->json(['message' => 'Unauthorized Access!'], 403);
        }
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $customer->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $customer->deleted_by = null;
        $customer->save();
        $customer->restore();
        return response()->json(['status' => 'success', 'message' => 'Customer Restored Successfully!']);
    }

    public function updateStatus(Request $request, $id)
    {
        $customer = Customer::withTrashed()->findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $customer->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $user = auth()->user();
        $isAdminPower = $this->hasCustomerAdminPower();

        // Support both Toggle ('status') and Approve/Reject ('action')
        $targetStatus = $request->input('status');
        if (!$targetStatus && $request->filled('action')) {
            $targetStatus = $request->action === 'approve' ? 'active' : 'inactive';
        }

        if (!in_array($targetStatus, ['active', 'pending', 'inactive'])) {
            return response()->json(['message' => 'Invalid status!'], 422);
        }

        $canChange = $isAdminPower
            || $this->checkPermission('appr')
            || $this->checkPermission('rej');

        if (!$canChange) {
            return response()->json(['message' => 'Unauthorized!'], 403);
        }

        $customer->status = $targetStatus;
        if ($targetStatus === 'active') {
            $customer->approved_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
        }
        $customer->save();

        return response()->json(['status' => 'success', 'message' => 'Customer status updated to ' . ucfirst($targetStatus) . '!']);
    }

    public function exportExcel(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasCustomerAdminPower($context);
        $viewType = $request->input('type', 'daily');

        $query = Customer::with(['company', 'branch', 'teamHeadMember', 'associateMember']);
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$isAdminPower && $context) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('member_id', $context->profile_id);
                });
            }
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($viewType === 'daily') $query->whereDate('created_at', now()->toDateString());
            if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) $query->whereNull('branch_id');
                else $query->where('branch_id', $bVal);
            }
        }

        $customers = $query->orderBy('id', 'desc')->get();
        $fileName = 'Customers_Export_' . date('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($customers) {
            if (ob_get_level() > 0) ob_clean();
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Sl No', 'Customer ID', 'Customer Code', 'Name', 'Mobile', 'Company', 'Branch', 'Team Head', 'Associate', 'Status']);
            $i = 1;
            foreach ($customers as $c) {
                $th = $c->teamHeadMember ? "{$c->teamHeadMember->member_name} ({$c->team_head})" : ($c->team_head ?? 'N/A');
                $am = $c->associateMember ? "{$c->associateMember->member_name} ({$c->member_id})" : ($c->member_id ?? 'N/A');
                fputcsv($file, [
                    $i++,
                    $c->customer_id ?? 'N/A',
                    $c->customer_code ?? 'N/A',
                    $c->customer_name ?? 'N/A',
                    $c->customer_mobile ?? 'N/A',
                    $c->company->company_name ?? 'N/A',
                    ($c->relationLoaded('branch') && $c->getRelation('branch')) ? $c->getRelation('branch')->branch_name : 'Head Office',
                    $th,
                    $am,
                    ucfirst($c->status ?? 'pending'),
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

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasCustomerAdminPower($context);
        if (!$isAdminPower && !$this->checkPermission('print')) {
            abort(403, 'Unauthorized! You do not have print permission.');
        }
        $viewType = $request->input('type', 'daily');

        $query = Customer::with(['company', 'branch', 'teamHeadMember', 'associateMember']);
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$isAdminPower && $context) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('member_id', $context->profile_id);
                });
            }
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($viewType === 'daily') $query->whereDate('created_at', now()->toDateString());
            if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) $query->whereNull('branch_id');
                else $query->where('branch_id', $bVal);
            }
        }

        $customers = $query->orderBy('id', 'desc')->get();
        $userCompany = Company::find($request->company_id ?? ($customers->first()->company_id ?? 1));

        return view('admin.customers.print_list', compact('customers', 'viewType', 'userCompany'));
    }

    public function directory(Request $request)
    {
        $user = auth()->user();
        $livePerms = self::getLiveActivePermissions($user);
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasCustomerAdminPower($context);

        if (!in_array('cust_dir_view', $livePerms) && !$isAdminPower) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $query = Customer::with([
            'branch.company',
            'company',
            'teamHeadMember',
            'associateMember',
        ]);

        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if ($isAdminPower) {
            $query->withTrashed();
        } else {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee || $context->is_member) {
                $query->where(function ($q) use ($context) {
                    $q->where('created_by', $context->profile_id)
                        ->orWhere('member_id', $context->profile_id);
                });
            }
        }

        if ($isAdminPower) {
            if ($request->filled('company_id')) {
                $query->where('company_id', $request->company_id);
            }
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) {
                    $query->whereNull('branch_id');
                } else {
                    $query->where('branch_id', $bVal);
                }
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

        $totalDataQuery = Customer::query();
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $totalDataQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if ($isAdminPower) {
            $totalDataQuery->withTrashed();
        } else {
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
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $rows = $query->orderBy('id', 'desc')->get();
        $rows->transform(function ($c) {
            $c->deleted_by_name = $this->resolveDeletedByName($c->deleted_by);
            return $c;
        });

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $rows,
        ]);
    }

    // ==========================================
    // 🔥 NEW: TEAM HEAD & DECLARATION FORM LOGIC 🔥
    // ==========================================

    public function searchTeamHeads(Request $request)
    {
        $context = $this->getGlobalContext();
        $q = $request->q;
        $companyId = $request->company_id;
        $branchId = $request->branch_id;

        $isMember = ($context && $context->is_member) || ($request->role_level === 'member');
        $memberProfileId = ($context && $context->is_member) ? $context->profile_id : $request->profile_id;

        $query = \App\Models\Member::with(['company'])->where('status', 'active');

        if (!empty($q)) {
            $query->where(function ($sq) use ($q) {
                $sq->where('member_name', 'LIKE', "%{$q}%")
                    ->orWhere('member_id', 'LIKE', "%{$q}%");
            });
        }

        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if (!empty($branchId)) {
            if (str_starts_with($branchId, 'HO_')) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $branchId);
            }
        }

        if ($isMember && !empty($memberProfileId)) {
            // Member login ke case me sirf uska apna Team Head dikhega
            $validUplineIds = $this->getValidUplineTeamHeads($memberProfileId);
            if (empty($validUplineIds)) {
                return response()->json(['status' => 'success', 'data' => []]);
            }
            $query->whereIn('member_id', $validUplineIds);
        } else {
            // Admin / Employee / Director ke liye poori company ke Position >= 12
            $query->whereHas('designation', function ($dq) {
                $dq->where('position', '>=', 12);
            });
        }

        $members = $query->limit(20)->get()->map(function ($m) {
            $m->position = $m->designation_id ? (\App\Models\Designation::find($m->designation_id)->position ?? 12) : 12;
            return $m;
        });

        return response()->json(['status' => 'success', 'data' => $members]);
    }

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
                    if ($pos >= 12 || stripos($designationObj->designation_name, 'marketing director') !== false) {
                        $validIds[] = $currentMember->member_id;
                        break; // Sirf apna immediate Team Head hi return karega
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
                $q->where(function ($sub) {
                    $sub->where('department_name', 'LIKE', '%associate%')
                        ->orWhere('department_name', 'LIKE', '%marketing%')
                        ->orWhere('department_name', 'LIKE', '%sales%');
                });

                // JSON Company Scoping (Zero-Trust)
                if (!$context->is_god) {
                    $allowedIds = $this->getAllowedCompanyIds($context);
                    $q->where(function ($subQ) use ($allowedIds) {
                        $subQ->whereNull('company_ids')
                            ->orWhereJsonContains('company_ids', 'all');
                        foreach ($allowedIds as $cid) {
                            $subQ->orWhereJsonContains('company_ids', (string) $cid)
                                ->orWhereJsonContains('company_ids', (int) $cid);
                        }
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
    // Downline fetch (all_downline=1 par direct + indirect sabhi members aayenge)
    public function getDownlineMembers(Request $request)
    {
        $context = $this->getGlobalContext();
        $sponsorId = $request->sponsor_id;

        if ($context && $context->is_member && !empty($context->profile_id)) {
            $sponsorId = $context->profile_id;
        }

        if (empty($sponsorId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        if ($request->boolean('all_downline')) {
            $downlineIds = [];
            $this->getAllDownlineIds($sponsorId, $downlineIds);

            $members = \App\Models\Member::whereIn('member_id', $downlineIds)
                ->where('status', 'active')
                ->orderBy('member_name', 'asc')
                ->get(['member_id', 'member_name']);
        } else {
            $members = \App\Models\Member::where('sponsor_id', $sponsorId)
                ->where('status', 'active')
                ->get(['member_id', 'member_name']);
        }

        return response()->json(['status' => 'success', 'data' => $members]);
    }

    public function saveDeclarationForm(Request $request)
    {
        $context     = $this->getGlobalContext();
        $syncService = app(\App\Services\BookingCadreSyncService::class);

        $primaryCustId   = null;
        $allCustIdsArray = [];

        if ($request->has('customer_ids') && $request->customer_ids !== '') {
            $allCustIdsArray = is_string($request->customer_ids)
                ? explode(',', $request->customer_ids)
                : (is_array($request->customer_ids) ? $request->customer_ids : []);
        } elseif ($request->has('customer_id') && $request->customer_id !== '') {
            $allCustIdsArray = [$request->customer_id];
        }

        if (count($allCustIdsArray) > 0) {
            $primaryCustId = trim((string) $allCustIdsArray[0]);
        }

        $isPreCustomerFlow = ($primaryCustId === '0');
        if ($isPreCustomerFlow) {
            $primaryCustId = (\App\Models\Customer::max('id') ?? 0) + 1;
        } elseif ($primaryCustId === null || $primaryCustId === '') {
            return response()->json(['status' => 'error', 'message' => 'No customer selected.'], 422);
        }

        $rawRows = is_string($request->rows) ? json_decode($request->rows, true) : ($request->rows ?? []);
        if (!is_array($rawRows) || empty($rawRows)) {
            return response()->json(['status' => 'error', 'message' => 'At least one declaration row is required.'], 422);
        }

        $allDesigs   = \App\Models\Designation::where('status', 'active')->get()->keyBy('id');
        $desigPosMap = $allDesigs->pluck('position', 'id')->toArray();

        // Member strict validation: apne position se upar aur cross-chain block
        if ($context && !$context->is_god && $context->is_member && !empty($context->profile_id)) {
            $myId  = (string) $context->profile_id;
            $myMem = \App\Models\Member::where('member_id', $myId)->first();
            $myPos = ($myMem && !empty($myMem->designation_id) && isset($desigPosMap[$myMem->designation_id]))
                ? min(12, (int) $desigPosMap[$myMem->designation_id])
                : 12;

            $downlineIds = [];
            $this->getAllDownlineIds($myId, $downlineIds);
            $allowedMembers = array_unique(array_merge([$myId], $downlineIds));

            foreach ($rawRows as $idx => $r) {
                $rowNum   = $idx + 1;
                $mId      = trim((string) ($r['member_id'] ?? ''));
                $isDirect = ($mId === '' || strtoupper($mId) === 'DIRECT');
                $fPos     = (int) ($desigPosMap[$r['designation_from'] ?? 0] ?? 0);
                $tPos     = (int) ($desigPosMap[$r['designation_to'] ?? 0] ?? 0);

                if (!$isDirect && !in_array($mId, $allowedMembers, true)) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Row #{$rowNum}: Aap cross-chain ya apne upline member ({$mId}) ko add nahi kar sakte!",
                    ], 422);
                }
                if ($fPos > $myPos || $tPos > $myPos) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Row #{$rowNum}: Aap apne designation (Pos {$myPos}) se upar ka designation nahi bhar sakte!",
                    ], 422);
                }
            }
        }

        $formattedCommissions = [];
        $cadreDiscountEntries = [];
        $totalFlatAmount      = 0.0;

        foreach ($rawRows as $idx => $row) {
            $rawMemId = trim((string) ($row['member_id'] ?? ''));
            $isDirect = ($rawMemId === '' || strtoupper($rawMemId) === 'DIRECT');
            $memberId = $isDirect ? '' : $rawMemId;

            $fromId = $row['designation_from'] ?? null;
            $toId   = $row['designation_to'] ?? null;
            $type   = strtolower(trim((string) ($row['discount_type'] ?? 'both')));
            if (!in_array($type, ['plot', 'construction', 'both'], true)) {
                $type = 'both';
            }

            $hasSacrifice = $isDirect || filter_var($row['cadre_sacrifice'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $sacFromId    = $hasSacrifice ? (($row['sacrifice_from'] ?? null) ?: ($isDirect ? $fromId : null)) : null;
            $sacToId      = $hasSacrifice ? (($row['sacrifice_to'] ?? null) ?: ($isDirect ? ($toId ?: $sacFromId) : $sacFromId)) : null;
            $sacAmt       = ($hasSacrifice && isset($row['cadre_discount_amount']) && $row['cadre_discount_amount'] !== '')
                ? round((float) $row['cadre_discount_amount'], 2)
                : 0.0;

            if ($sacAmt < 0) {
                return response()->json(['status' => 'error', 'message' => 'Row #' . ($idx + 1) . ': Cadre Discount Amount negative nahi ho sakta.'], 422);
            }

            if ($hasSacrifice && (empty($sacFromId) || empty($sacToId))) {
                $hasSacrifice = false;
                $sacFromId    = null;
                $sacToId      = null;
                $sacAmt       = 0.0;
            }

            $commCalc = $isDirect
                ? ['plot' => 0, 'construction' => 0]
                : $syncService->calculateRangePercentages($fromId, $toId, $type, $allDesigs);

            $formattedCommissions[] = [
                'member_id'             => $memberId,
                'is_direct_sacrifice'   => $isDirect,
                'designation_from'      => $fromId,
                'designation_to'        => $toId,
                'discount_type'         => $type,
                'commission'            => [
                    'plot'         => $commCalc['plot'],
                    'construction' => $commCalc['construction'],
                ],
                'cadre_sacrifice'       => $hasSacrifice,
                'sacrifice_from'        => $sacFromId,
                'sacrifice_to'          => $sacToId,
                'cadre_discount_amount' => $sacAmt,
            ];

            if ($hasSacrifice && !empty($sacFromId) && !empty($sacToId)) {
                $discCalc = $syncService->calculateRangePercentages($sacFromId, $sacToId, $type, $allDesigs);
                $totalFlatAmount += $sacAmt;

                $cadreDiscountEntries[] = [
                    'member_id'           => $memberId,
                    'from_designation_id' => $sacFromId,
                    'to_designation_id'   => $sacToId,
                    'discount_type'       => $type,
                    'discount_amount'     => $sacAmt,
                    'discount'            => [
                        'plot'         => $discCalc['plot'],
                        'construction' => $discCalc['construction'],
                    ],
                ];
            }
        }

        $totalFlatAmount = round($totalFlatAmount, 2);
        $cleanIds        = array_filter(array_map('intval', $allCustIdsArray), fn($id) => $id > 0);
        $customerObj     = (!$isPreCustomerFlow && !empty($cleanIds)) ? Customer::find(reset($cleanIds)) : null;

        $companyId = $request->filled('company_id')
            ? (int) $request->company_id
            : ($customerObj->company_id ?? ($context->company_id ?? null));

        $rawBranch = $request->input('branch_id', '');
        $branchId  = ($rawBranch === '' || $rawBranch === 'null' || $rawBranch === 'HO')
            ? ($customerObj->branch_id ?? null)
            : (int) $rawBranch;

        $teamHeadId = trim((string) ($request->input('team_head_id') ?: $request->input('team_head') ?: ($customerObj->team_head ?? '')));
        $teamHeadId = $teamHeadId !== '' ? $teamHeadId : null;

        $targetBookingId = (int) $request->input('booking_id', 0);

        $existingForm = null;
        if ($request->filled('declaration_id')) {
            $existingForm = \App\Models\DeclarationForm::find((int) $request->declaration_id);
        } elseif ($targetBookingId > 0) {
            $linkedDeclId = \App\Models\Booking::where('id', $targetBookingId)->value('declaration_form_id');
            if ($linkedDeclId) {
                $existingForm = \App\Models\DeclarationForm::find((int) $linkedDeclId);
            }
        }
        if (!$existingForm && $request->filled('token_no')) {
            $existingForm = \App\Models\DeclarationForm::where('token_no', $request->token_no)->latest('id')->first();
        }

        DB::beginTransaction();
        try {
            if ($existingForm) {
                $existingPayload                   = $existingForm->structured_payload;
                $existingPayload['commissions']    = $formattedCommissions;
                $existingPayload['cadre_discount'] = $cadreDiscountEntries;

                $existingForm->update([
                    'company_id'            => $companyId ?: $existingForm->company_id,
                    'branch_id'             => $branchId,
                    'team_head'             => $teamHeadId ?: $existingForm->team_head,
                    'cadre_discount_amount' => $totalFlatAmount,
                    'declaration_form'      => $existingPayload,
                ]);
                $form  = $existingForm;
                $token = $existingForm->token_no;
            } else {
                $token = 'DELF-' . rand(1000, 9999);
                $rawPb = trim((string) $request->input('pb_no', ''));
                $pbNo  = $rawPb !== '' ? $rawPb : null;

                $form = \App\Models\DeclarationForm::create([
                    'company_id'            => $companyId,
                    'branch_id'             => $branchId,
                    'customer_id'           => $primaryCustId,
                    'team_head'             => $teamHeadId,
                    'pb_no'                 => $pbNo ?: null,
                    'cadre_discount_amount' => $totalFlatAmount,
                    'declaration_form'      => [
                        'commissions'    => $formattedCommissions,
                        'cadre_discount' => $cadreDiscountEntries,
                        'site_visit'     => null,
                    ],
                    'token_no'              => $token,
                    'status'                => ($context && $context->is_member && !$context->is_god) ? 'pending' : 'active',
                    'created_by'            => (string) ($context->profile_id ?? auth()->id() ?? 'SYS'),
                ]);
            }

            if (count($cleanIds) > 0) {
                $updateFields = ['declaration_token' => $token];
                if (!empty($teamHeadId)) {
                    $updateFields['team_head'] = $teamHeadId;
                }
                Customer::whereIn('id', $cleanIds)->update($updateFields);
            }

          // 1-to-1 Booking Link & Atomic Sync
            $bookingSync   = null;
            $activeBooking = null;

            if (!$isPreCustomerFlow) {
                if ($targetBookingId > 0) {
                    $activeBooking = \App\Models\Booking::where('id', $targetBookingId)
                        ->where('status', '!=', 'cancelled')
                        ->first();
                } elseif (!empty($cleanIds)) {
                    $bkgQuery = \App\Models\Booking::whereIn('customer_id', $cleanIds)
                        ->where('status', '!=', 'cancelled');

                    // Priority 1: Already 1-to-1 linked booking
                    $activeBooking = (clone $bkgQuery)->where('declaration_form_id', $form->id)->latest('id')->first();

                    // Priority 2: Same passbook_no booking
                    if (!$activeBooking && !empty($form->pb_no)) {
                        $activeBooking = (clone $bkgQuery)->where('passbook_no', $form->pb_no)->latest('id')->first();
                    }

                    // Priority 3: Unlinked & unallotted booking (bina passbook aur bina declaration_form_id)
                    if (!$activeBooking && empty($form->pb_no)) {
                        $activeBooking = (clone $bkgQuery)
                            ->whereNull('declaration_form_id')
                            ->where(function ($q) {
                                $q->whereNull('passbook_no')->orWhere('passbook_no', '');
                            })
                            ->latest('id')
                            ->first();
                    }
                }

                if ($activeBooking) {
                    $activeBooking->update([
                        'declaration_form_id' => $form->id,
                        'declaration_token'   => $token,
                    ]);

                    // Agar booking par passbook already allotted hai aur form par pb_no blank hai to sync karein
                    if (empty($form->pb_no) && !empty($activeBooking->passbook_no)) {
                        $form->update(['pb_no' => $activeBooking->passbook_no]);
                    }

                    if ($request->boolean('sync_existing_booking', true)) {
                        $bookingSync = $syncService->syncBookingFromDeclaration($activeBooking, $form, $cadreDiscountEntries);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status'                => 'success',
                'token_no'              => $token,
                'declaration_id'        => $form->id,
                'cadre_discount_amount' => $totalFlatAmount,
                'cadre_discounts'       => $cadreDiscountEntries,
                'booking_sync'          => $bookingSync,
            ]);
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 🔥 UPLINE & DOWNLINE HIERARCHY LOGIC 🔥
    // ==========================================

    // Helper: Recursively get all downline IDs
    private function getAllDownlineIds($sponsorId, &$allIds = [])
    {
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
    // API: Search Associate Member (Member login par sirf self + direct/indirect downline)
    public function searchAssociateMembers(Request $request)
    {
        $context = $this->getGlobalContext();
        $q = $request->q;
        $companyId = $request->company_id;
        $teamHeadId = $request->team_head_id;

        $query = \App\Models\Member::with('company')->where('status', 'active');

        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }




        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($context && $context->is_member && !empty($context->profile_id)) {
            // Member ko sirf khud + uske direct/indirect downline hi dikhenge
            $myDownlineIds = [];
            $this->getAllDownlineIds($context->profile_id, $myDownlineIds);
            $myDownlineIds[] = $context->profile_id;
            $query->whereIn('member_id', $myDownlineIds);
        } elseif ($teamHeadId) {
            // Admin / Employee / Director ke liye selected Team Head ke downline
            $downlineIds = [];
            $this->getAllDownlineIds($teamHeadId, $downlineIds);
            $downlineIds[] = $teamHeadId;
            $query->whereIn('member_id', $downlineIds);
        }

        if (!empty($q)) {
            $query->where(function ($sq) use ($q) {
                $sq->where('member_name', 'LIKE', "%{$q}%")
                    ->orWhere('member_id', 'LIKE', "%{$q}%");
            });
        }

        $members = $query->limit(50)->get(['id', 'member_id', 'member_name', 'company_id']);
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
            'aadhar_number' => 'required|string|max:12',
        ]);

        $customer = Customer::with(['company', 'branch', 'teamHeadMember'])
            ->where('aadhar_number', $request->aadhar_number)
            ->orderBy('id', 'desc')
            ->first();

        if ($customer) {
            $bankKey = $customer->customer_code ?: $customer->customer_id;
            $data = $customer->toArray();
            $data['banks'] = DB::table('tbl_bank_details')
                ->where('member_id', $bankKey)
                ->get()
                ->toArray();

            return response()->json([
                'status' => 'success',
                'exists' => true,
                'data'   => $data,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'exists' => false,
        ]);
    }

    // ==========================================
    // CUSTOMER APPLICATION / KYC PRINT VIEW
    // ==========================================
    public function kycView(Request $request, $id)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) {
                auth()->login($accessToken->tokenable);
            }
        }

        $context = $this->getGlobalContext();
        if (!$this->hasCustomerAdminPower($context)) {
            return response("Unauthorized Access! Only Admins can view/download Customer KYC.", 401);
        }

        $customer = Customer::withTrashed()
            ->with(['company', 'teamHeadMember', 'associateMember'])
            ->findOrFail($id);

        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $customer->company_id)) {
            return response("Unauthorized Company Scope!", 403);
        }


        $bankKey = $customer->customer_code ?: $customer->customer_id;
        $customer->banks = DB::table('tbl_bank_details')
            ->where('member_id', $bankKey)
            ->get();

        return view('customers.kyc', compact('customer'));
    }
}
