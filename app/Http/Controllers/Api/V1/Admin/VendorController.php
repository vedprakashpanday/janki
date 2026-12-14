<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VendorController extends Controller
{
    private function hasVendorAdminPower($context = null)
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) return false;

        return $context->is_god
            || in_array($context->role_level, ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'])
            || $this->hasModuleAdminPower($context, 'vendor')
            || $this->hasModuleAdminPower($context, 'vendors')
            || $this->hasModuleAdminPower($context, 'vendor_dir');
    }

    private function applyCreatorFilter($query, $user): void
    {
        if (!$user) {
            $query->whereRaw('1 = 0');
            return;
        }
        $userClass = get_class($user);
        $query->where('vendors.created_by', $user->id)
            ->where(function ($q) use ($userClass) {
                $q->where('vendors.created_by_type', $userClass);
                if ($userClass === \App\Models\Employee::class) {
                    $q->orWhereNull('vendors.created_by_type');
                }
            });
    }

    private function isCreatedByCurrentUser(Vendor $vendor, $user): bool
    {
        if (!$user) return false;
        $userClass = get_class($user);
        $typeMatch = ($vendor->created_by_type === $userClass)
            || (empty($vendor->created_by_type) && $userClass === \App\Models\Employee::class);

        return (string) $vendor->created_by === (string) $user->id && $typeMatch;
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

    private function generateNextVendorCode($companyId, $branchId = null): string
    {
        $company = Company::find($companyId);
        $companyCode = ($company && !empty($company->company_code))
            ? strtoupper(trim($company->company_code))
            : 'CMP';

        if (!empty($branchId)) {
            $branch = Branch::find($branchId);
            $branchCode = $branch ? ($branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3))) : 'BR';
            $prefix = "{$companyCode}-{$branchCode}-VD/";
        } else {
            $prefix = "{$companyCode}-H-VD/";
        }

        $maxSeq = 0;
        $allVendors = Vendor::withTrashed()->where('company_id', $companyId)->pluck('vendor_id');
        foreach ($allVendors as $vId) {
            if ($vId && (str_contains($vId, '-VD/') || str_contains($vId, '-H-VD/'))) {
                $parts = explode('/', $vId);
                $seqPart = end($parts);
                if (is_numeric($seqPart) && (int) $seqPart > $maxSeq) {
                    $maxSeq = (int) $seqPart;
                }
            }
        }

        $nextSeq = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);
        return $prefix . $nextSeq;
    }

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();

        $query = $isAdminPower
            ? Vendor::withTrashed()->with(['branch.company', 'company'])
            : Vendor::with(['branch.company', 'company']);

        if (!$isAdminPower) {
            $this->applyCreatorFilter($query, $user);
        }

        if ($request->input('type') === 'daily') {
            $query->whereDate('vendors.created_at', now()->toDateString());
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
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('vendor_id', 'LIKE', "%{$search}%")
                    ->orWhere('vendor_type', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%");
            });
        }

        $totalData = $isAdminPower ? Vendor::withTrashed()->count() : Vendor::count();
        $totalFiltered = $query->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $vendors = $query->orderBy('vendors.id', 'desc')->get();
        $vendors->transform(function ($v) {
            $v->deleted_by_name = $this->resolveDeletedByName($v->deleted_by);
            return $v;
        });

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $vendors,
        ]);
    }

    public function checkAadhar(Request $request)
    {
        $raw = preg_replace('/\D/', '', (string) ($request->input('identifier') ?? $request->input('aadhar') ?? ''));

        if (strlen($raw) !== 10 && strlen($raw) !== 12) {
            return response()->json(['status' => 'error', 'message' => 'Enter a valid 10-digit Mobile or 12-digit Aadhar number.'], 422);
        }

        $matchedColumn = (strlen($raw) === 12) ? 'aadhar_no' : 'contact_no';

        $vendor = Vendor::withTrashed()->with(['branch.company', 'company'])
            ->where($matchedColumn, $raw)
            ->latest('id')
            ->first();

        if ($vendor) {
            $data = $vendor->toArray();
            $data['banks'] = DB::table('tbl_bank_details')
                ->where('member_id', $vendor->vendor_id)
                ->get()
                ->toArray();

            return response()->json([
                'status'     => 'success',
                'matched_by' => $matchedColumn,
                'data'       => $data,
            ]);
        }

        return response()->json([
            'status'     => 'not_found',
            'matched_by' => $matchedColumn,
            'data'       => null,
        ]);
    }

    public function store(Request $request)
    {
        $branchRaw = (string) $request->branch_id;
        $isHO = empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_');

        $rules = [
            'vendor_type'    => 'required|string|max:255',
            'company_id'     => 'required|exists:companies,id',
            'full_name'      => 'required|string|max:255',
            'father_name'    => 'required|string|max:255',
            'gender'         => 'required',
            'marital_status' => 'nullable|in:Married,Unmarried,Other',
            'dob'            => 'nullable|date',
            'contact_no'     => 'nullable|digits:10|required_without:aadhar_no',
            'aadhar_no'      => 'nullable|digits:12|required_without:contact_no',
            'comm_ward_no'   => 'nullable',
            'comm_mohalla'   => 'nullable',
            'comm_panchayat' => 'nullable',
            'comm_po'        => 'nullable',
            'comm_ps'        => 'nullable',
            'comm_block'     => 'nullable',
            'comm_district'  => 'nullable',
            'comm_state'     => 'nullable',
            'comm_pincode'   => 'nullable|digits:6',
            'comm_landmark'  => 'nullable',
            'corr_ward_no'   => 'nullable',
            'corr_mohalla'   => 'nullable',
            'corr_panchayat' => 'nullable',
            'corr_po'        => 'nullable',
            'corr_ps'        => 'nullable',
            'corr_block'     => 'nullable',
            'corr_district'  => 'nullable',
            'corr_state'     => 'nullable',
            'corr_pincode'   => 'nullable|digits:6',
            'corr_landmark'  => 'nullable',
            'banks'                => 'required|array|min:1',
            'banks.*.account_name' => 'required|string|max:255',
            'banks.*.account_no'   => 'required|string|max:255',
            'banks.*.account_type' => 'required|string|max:50',
            'banks.*.bank_name'    => 'required|string|max:255',
            'banks.*.branch'       => 'required|string|max:255',
            'banks.*.ifsc_code'    => 'required|string|max:20',
        ];
        if (!$isHO) {
            $rules['branch_id'] = 'required|exists:branches,id';
        }
        $request->validate($rules);

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        $livePerms = $user ? self::getLiveActivePermissions($user) : [];

        $canDirect = $isAdminPower
            || in_array('vendor_add_direct', $livePerms)
            || in_array('vendor_dir_add_direct', $livePerms);
        $canRequest = in_array('vendor_add_request', $livePerms)
            || in_array('vendor_dir_add_request', $livePerms);

        if (!$canDirect && !$canRequest) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to add or request.'], 403);
        }

        $finalStatus = $canDirect ? 'active' : 'pending';

        $data = $request->except([
            '_token',
            '_method',
            'quick',
            'smart_identifier',
            'banks',
            'vendor_id',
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

        $data['created_by'] = $user->id ?? null;
        $data['created_by_type'] = $user ? get_class($user) : null;
        $data['communication_address']  = $this->buildAddressString($request, 'comm');
        $data['correspondence_address'] = $this->buildAddressString($request, 'corr');
        $data['nominee_address_json']   = [
            'communication_address'  => $this->buildAddressJson($request, 'nom_comm'),
            'correspondence_address' => $this->buildAddressJson($request, 'nom_corr'),
        ];
        $data['nominee_address'] = $request->filled('nom_comm_mohalla') || $request->filled('nom_comm_ward_no')
            ? $this->buildAddressString($request, 'nom_comm')
            : ($request->nominee_address ?? null);

        // Marital status rules: Married -> spouse + anniversary; Other -> spouse only; Unmarried -> neither
        if ($request->marital_status === 'Unmarried') {
            $data['spouse_name'] = null;
            $data['anniversary_date'] = null;
        } elseif ($request->marital_status === 'Other') {
            $data['anniversary_date'] = null;
        }

        try {
            DB::beginTransaction();

            $branch = null;
            if (!$isHO) {
                $branch = Branch::with('company')->findOrFail($request->branch_id);
                if (!$isAdminPower && !empty($context->branch_id) && $branch->id != $context->branch_id) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized! You can only add vendors to your own branch.'], 403);
                }
                $data['company_id'] = $branch->company_id;
                $data['branch_id']  = $branch->id;
            } else {
                $data['company_id'] = $request->company_id;
                $data['branch_id']  = null;
            }

            // FIFO Lock on Company row
            Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $data['vendor_id'] = $this->generateNextVendorCode($data['company_id'], $data['branch_id']);

            if (empty($request->password)) {
                $firstName = explode(' ', trim($request->full_name))[0];
                $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
                $idDigits = preg_replace('/\D/', '', (string) ($request->aadhar_no ?: ($request->contact_no ?: '0000')));
                $aadharPart = substr($idDigits, -4);
                $data['password'] = $namePart . '@' . str_pad($aadharPart, 4, '0', STR_PAD_LEFT);
            } else {
                $data['password'] = $request->password;
            }

            $fileFields  = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_other_pdf'];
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
                unset($data['old_' . $field]);
            }

            $data['vendor_status'] = $finalStatus;
            if ($finalStatus === 'active') {
                $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
                $data['d_o_l'] = null;
                $data['leaving_remarks'] = null;
            }

            $vendor = Vendor::create($data);
            $this->syncBanks($request, $vendor, $user);

            DB::commit();
            $msg = $finalStatus === 'pending' ? 'Vendor Request Submitted Successfully!' : "Vendor saved! ID: {$vendor->vendor_id}";
            return response()->json([
                'status'  => 'success',
                'message' => $msg,
                'data'    => ['id' => $vendor->id, 'vendor_id' => $vendor->vendor_id, 'full_name' => $vendor->full_name]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $vendor = Vendor::withTrashed()->with(['branch.company', 'company'])->findOrFail($id);

        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        if (!$isAdminPower && !$this->isCreatedByCurrentUser($vendor, $user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }
        $vendor->banks = DB::table('tbl_bank_details')
            ->where('member_id', $vendor->vendor_id)
            ->get();

        return response()->json(['status' => 'success', 'data' => $vendor]);
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $vendor = Vendor::withTrashed()->findOrFail($id);

        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        if (!$isAdminPower && !$this->isCreatedByCurrentUser($vendor, $user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $data = $request->except([
            '_token',
            '_method',
            'quick',
            'smart_identifier',
            'vendor_id',
            'banks',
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

        if (empty($data['password'])) unset($data['password']);

        $branchRaw = (string) $request->branch_id;
        if (empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_')) {
            $data['branch_id'] = null;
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

        if ($request->marital_status === 'Unmarried') {
            $data['spouse_name'] = null;
            $data['anniversary_date'] = null;
        } elseif ($request->marital_status === 'Other') {
            $data['anniversary_date'] = null;
        }

        $fileFields  = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_other_pdf'];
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
            unset($data['old_' . $field]);
        }

        if (($data['vendor_status'] ?? 'active') === 'active') {
            $data['d_o_l'] = null;
            $data['leaving_remarks'] = null;
        }

        try {
            DB::beginTransaction();

            $companyIdForLock = $data['company_id'] ?? $vendor->company_id;
            $branchIdForLock  = array_key_exists('branch_id', $data) ? $data['branch_id'] : $vendor->branch_id;

            Company::where('id', $companyIdForLock)->lockForUpdate()->first();

            $isCompanyChanged = $companyIdForLock != $vendor->company_id;
            $isBranchChanged  = $branchIdForLock != $vendor->branch_id;
            $isIdEmpty        = empty($vendor->vendor_id) || (str_contains($vendor->vendor_id, '/VD/') && !str_contains($vendor->vendor_id, '-VD/'));

            if ($isIdEmpty || $isCompanyChanged || $isBranchChanged) {
                $data['vendor_id'] = $this->generateNextVendorCode($companyIdForLock, $branchIdForLock);
            }

            $oldVendorId = $vendor->vendor_id;
            $banks = $request->input('banks', []);
            if (!empty($banks[0])) {
                $data['account_name'] = $banks[0]['account_name'] ?? null;
                $data['account_no']   = $banks[0]['account_no'] ?? null;
                $data['account_type'] = $banks[0]['account_type'] ?? null;
                $data['bank_name']    = $banks[0]['bank_name'] ?? null;
                $data['bank_branch']  = $banks[0]['branch'] ?? null;
                $data['ifsc_code']    = !empty($banks[0]['ifsc_code']) ? strtoupper($banks[0]['ifsc_code']) : null;
            }

            $vendor->update($data);
            if (!empty($data['vendor_id']) && $oldVendorId && $oldVendorId !== $data['vendor_id']) {
                DB::table('tbl_bank_details')->where('member_id', $oldVendorId)->delete();
            }
            $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
            $this->syncBanks($request, $vendor, $user);
            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Vendor updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        $vendor = Vendor::findOrFail($id);

        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        if (!$isAdminPower && !$this->isCreatedByCurrentUser($vendor, $user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $vendor->deleted_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
        $vendor->save();
        $vendor->delete();

        return response()->json(['status' => 'success', 'message' => 'Vendor moved to trash!']);
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        $livePerms = $user ? self::getLiveActivePermissions($user) : [];

        $canDelete = $isAdminPower
            || in_array('vendor_delete', $livePerms)
            || in_array('vendor_dir_delete', $livePerms);

        if (!$canDelete) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have delete permission.'], 403);
        }

        $deletedBy = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');

        DB::beginTransaction();
        try {
            $query = Vendor::query();
            if (!$isAdminPower) {
                $this->applyCreatorFilter($query, auth('sanctum')->user() ?? request()->user() ?? auth()->user());
            }
            if ($request->type === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
            }

            if ($request->full_database === 'true' || $request->full_database === true) {
                if ($request->filled('search')) {
                    $search = $request->search;
                    $query->where(function ($q) use ($search) {
                        $q->where('full_name', 'LIKE', "%{$search}%")
                            ->orWhere('vendor_id', 'LIKE', "%{$search}%")
                            ->orWhere('contact_no', 'LIKE', "%{$search}%");
                    });
                }
                $rows = $query->get();
            } else {
                if (empty($request->ids)) {
                    return response()->json(['status' => 'error', 'message' => 'No items selected!'], 400);
                }
                $rows = $query->whereIn('id', $request->ids)->get();
            }

            foreach ($rows as $v) {
                $v->deleted_by = $deletedBy;
                $v->save();
                $v->delete();
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected vendors moved to trash!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkDeletePermanent(Request $request)
    {
        if (!$this->hasVendorAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete.'], 403);
        }

        $ids = $request->ids ?? [];
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No vendors selected!'], 400);
        }

        $rows = Vendor::withTrashed()->whereIn('id', $ids)->get();
        foreach ($rows as $v) {
            DB::table('tbl_bank_details')->where('member_id', $v->vendor_id)->delete();
            $v->forceDelete();
        }
        return response()->json(['status' => 'success', 'message' => 'Selected vendors permanently deleted!']);
    }

    public function restore($id)
    {
        if (!$this->hasVendorAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can restore.'], 403);
        }

        $vendor = Vendor::withTrashed()->findOrFail($id);
        $vendor->deleted_by = null;
        $vendor->save();
        $vendor->restore();

        return response()->json(['status' => 'success', 'message' => 'Vendor restored successfully!']);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:active,pending,inactive',
        ]);

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        $livePerms = $user ? self::getLiveActivePermissions($user) : [];

        $canToggle = $isAdminPower
            || in_array('vendor_appr', $livePerms)
            || in_array('vendor_dir_appr', $livePerms)
            || in_array('vendor_rej', $livePerms)
            || in_array('vendor_dir_rej', $livePerms);

        if (!$canToggle) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to change status.'], 403);
        }

        $vendor = Vendor::withTrashed()->findOrFail($id);
        $vendor->vendor_status = $request->status;

        if ($request->status === 'active') {
            $vendor->approved_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? '');
            $vendor->d_o_l = null;
            $vendor->leaving_remarks = null;
        }
        $vendor->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Vendor status updated to ' . ucfirst($request->status) . '!',
        ]);
    }

    public function approve($id)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        $livePerms = $user ? self::getLiveActivePermissions($user) : [];

        if (!$isAdminPower && !in_array('vendor_appr', $livePerms) && !in_array('vendor_dir_appr', $livePerms)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $vendor = Vendor::withTrashed()->findOrFail($id);
        $vendor->update([
            'vendor_status'   => 'active',
            'approved_by'     => $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) ($user->id ?? ''),
            'd_o_l'           => null,
            'leaving_remarks' => null,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Approved Successfully!']);
    }

    public function reject($id)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $user = auth('sanctum')->user() ?? request()->user() ?? auth()->user();
        $livePerms = $user ? self::getLiveActivePermissions($user) : [];

        if (!$isAdminPower && !in_array('vendor_rej', $livePerms) && !in_array('vendor_dir_rej', $livePerms)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $vendor = Vendor::withTrashed()->findOrFail($id);
        $vendor->update(['vendor_status' => 'inactive']);

        return response()->json(['status' => 'success', 'message' => 'Rejected Successfully!']);
    }

    public function getNextVendorId(Request $request)
    {
        $companyId = $request->company_id;
        if (!$companyId) {
            return response()->json(['status' => 'error', 'message' => 'Company required']);
        }
        return response()->json([
            'status'  => 'success',
            'next_id' => $this->generateNextVendorCode($companyId, $request->branch_id),
        ]);
    }

    public function exportExcel(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasVendorAdminPower($context);
        $viewType = $request->input('type', 'daily');

        $query = Vendor::with(['branch', 'company']);
        if (!$isAdminPower) {
            $this->applyCreatorFilter($query, auth('sanctum')->user() ?? request()->user() ?? auth()->user());
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($viewType === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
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
        }

        $vendors = $query->orderBy('id', 'desc')->get();
        $fileName = 'Vendors_Export_' . date('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($vendors) {
            if (ob_get_level() > 0) ob_clean();
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Sl No', 'Vendor ID', 'Company', 'Branch', 'Vendor Name', 'Vendor Type', 'Mobile', 'Status']);
            $i = 1;
            foreach ($vendors as $v) {
                $compName = $v->company ? $v->company->company_name : ($v->branch && $v->branch->company ? $v->branch->company->company_name : 'N/A');
                $branchName = $v->branch ? $v->branch->branch_name : 'Head Office';
                fputcsv($file, [
                    $i++,
                    $v->vendor_id ?? 'N/A',
                    $compName,
                    $branchName,
                    $v->full_name ?? 'N/A',
                    $v->vendor_type ?? 'N/A',
                    $v->contact_no ?? 'N/A',
                    ucfirst($v->vendor_status ?? 'pending'),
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
        $isAdminPower = $this->hasVendorAdminPower($context);
        $viewType = $request->input('type', 'daily');

        $query = Vendor::with(['branch', 'company']);
        if (!$isAdminPower) {
            $this->applyCreatorFilter($query, auth('sanctum')->user() ?? request()->user() ?? auth()->user());
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($viewType === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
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
        }

        $vendors = $query->orderBy('id', 'desc')->get();
        $userCompany = Company::find($request->company_id ?? ($vendors->first()->company_id ?? 1));

        return view('admin.vendors.print_list', compact('vendors', 'viewType', 'userCompany'));
    }

    private function syncBanks(Request $request, Vendor $vendor, $user = null): void
    {
        $banks = $request->input('banks', []);
        DB::table('tbl_bank_details')->where('member_id', $vendor->vendor_id)->delete();

        $creatorCode = $user ? ($user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id) : '';

        foreach ($banks as $b) {
            if (!empty($b['account_no'])) {
                DB::table('tbl_bank_details')->insert([
                    'company_id'   => $vendor->company_id ?? 1,
                    'branch_id'    => $vendor->branch_id,
                    'member_id'    => $vendor->vendor_id,
                    'account_name' => $b['account_name'] ?? null,
                    'account_no'   => $b['account_no'] ?? null,
                    'account_type' => $b['account_type'] ?? 'saving',
                    'bank_name'    => $b['bank_name'] ?? null,
                    'branch'       => $b['branch'] ?? null,
                    'ifsc_code'    => !empty($b['ifsc_code']) ? strtoupper($b['ifsc_code']) : null,
                    'created_by'   => $creatorCode,
                    'status'       => $vendor->vendor_status === 'active' ? 'active' : 'pending',
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
    }
}
