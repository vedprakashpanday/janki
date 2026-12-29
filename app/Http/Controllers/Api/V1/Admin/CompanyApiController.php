<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use App\Services\MediaConverterService;

class CompanyApiController extends Controller
{
    public function index(Request $request)
    {
        $isDropdown = !$request->has('draw');
        $query = $isDropdown ? Company::query() : Company::with(['parent', 'directors', 'ceos']);

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $isMapReq = $this->isPropertyMapRequest($request);
        $isGodMode = $this->hasModuleAdminPower($context, 'company')
            || ($context && $context->can_select_all_companies);

        if (!$isMapReq && $context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
        } elseif (!$isMapReq && !$isGodMode && !in_array('company_view', $perms)) {
            $query->where('id', $context->company_id ?? 0);
        }



        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'LIKE', "%{$search}%")
                    ->orWhere('company_code', 'LIKE', "%{$search}%")
                    ->orWhere('state', 'LIKE', "%{$search}%")
                    ->orWhere('district', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Company::count();
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $start = $request->input('start', 0);
            $length = $request->input('length', 10);
            $query->offset($start)->limit($length);
        }

        $companies = $query->orderBy('id', 'desc')->get();

        $data = $companies->map(function ($c) {
            $directorList = $c->directors->map(function ($dir) {
                return $dir->full_name . ' <small class="text-muted">(' . $dir->pivot->role . ')</small>';
            })->toArray();

            $ceoList = $c->ceos->map(function ($ceo) {
                return $ceo->full_name . ' <small class="text-muted">(' . $ceo->pivot->role . ')</small>';
            })->toArray();

            $allBoard = array_merge($directorList, $ceoList);
            $directorsHtml = implode('<br>', $allBoard);

            return [
                'id'             => $c->id,
                'company_name'   => $c->company_name,
                'company_code'   => '<span class="badge bg-dark">' . $c->company_code . '</span>',
                'parent_name'    => $c->parent ? $c->parent->company_name : '<span class="badge bg-secondary">Master Company</span>',
                'directors_html' => $directorsHtml ?: 'No Board Member',
                'state'          => $c->state ?? '-',
                'district'       => $c->district ?? '-',
                'status'         => $c->status
            ];
        });

        $permissions = [
            'can_add_direct'  => $isGodMode || in_array('company_add_direct', $perms),
            'can_add_request' => $isGodMode || in_array('company_add_request', $perms),
            'can_edit'        => $isGodMode || in_array('company_edit', $perms),
            'can_delete'      => $isGodMode || in_array('company_delete', $perms),
            'can_print'       => $isGodMode || in_array('company_print', $perms),
            'can_export'      => $isGodMode || in_array('company_export', $perms),
        ];

        return response()->json([
            "draw"            => intval($request->input('draw', 0)),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $data,
            "permissions"     => $permissions
        ]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $isGodMode = $this->hasModuleAdminPower($context, 'company')
            || ($context && $context->can_select_all_companies);

        if (!$isGodMode && !in_array('company_add_direct', $perms) && !in_array('company_add_request', $perms)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized! You do not have permission to add or request a company.'
            ], 403);
        }

        $request->validate([
            'company_name' => 'required|string|max:255',
            'company_code' => 'required|string|max:10|unique:companies,company_code',
            'cin_no'       => 'required|string|max:255',
            'company_logo' => 'nullable|mimes:jpeg,png,jpg,gif,webp,bmp|max:5120'
        ]);

        $logoPath = null;
        if ($request->hasFile('company_logo')) {
            $converter = new MediaConverterService();
            $media = $converter->uploadAndConvert($request->file('company_logo'));
            if ($media) {
                $logoPath = $media->file_path;
            }
        }

        $finalStatus = $request->status ?? 'active';
        if (!$isGodMode && !in_array('company_add_direct', $perms) && in_array('company_add_request', $perms)) {
            $finalStatus = 'pending';
        }

        $mapData = $this->extractLatLng($request->map_url);

        $isHead = ($request->has('is_head') && $request->is_head == '1') ? 1 : 0;
        if ($isHead == 1) {
            Company::query()->update(['is_head' => 0]);
        }

        $company = Company::create([
            'company_name' => $request->company_name,
            'company_code' => strtoupper($request->company_code),
            'company_logo' => $logoPath,
            'cin_no'       => strtoupper($request->cin_no),
            'iso_no'       => $request->iso_no,
            'trademark'    => $request->trademark,
            'logo_reg_no'  => $request->logo_reg_no,
            'parent_id'    => $request->parent_id ?: null,
            'is_head'      => $isHead,
            'phone'        => $request->phone,
            'whatsapp_no'  => $request->whatsapp_no,
            'email'        => $request->email,
            'state'        => $request->state,
            'district'     => $request->district,
            'address'      => $request->address,
            'gst_no'       => $request->gst_no,
            'status'       => $finalStatus,
            'map_url'      => $request->map_url,
            'latitude'     => $mapData['latitude'],
            'longitude'    => $mapData['longitude']
        ]);

        if ($request->has('board_assignments')) {
            $boardData = json_decode($request->board_assignments, true);
            $insertData = [];
            if (is_array($boardData)) {
                foreach ($boardData as $board) {
                    $insertData[] = [
                        'company_id'  => $company->id,
                        'director_id' => $board['director_id'] ?? null,
                        'ceo_id'      => $board['ceo_id'] ?? null,
                        'role'        => $board['role'],
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ];

                    if (!empty($board['director_id']) && $board['role'] === 'Director') {
                        \App\Models\Director::where('id', $board['director_id'])
                            ->update(['company_id' => $company->id]);
                    }
                }
            }
            if (!empty($insertData)) {
                DB::table('company_director')->insert($insertData);
            }
        }

        // Multiple Bank Details Save
        $this->syncCompanyBankDetails(
            $company->id,
            $request->bank_details,
            $finalStatus === 'pending' ? 'pending' : 'active'
        );

        $message = $finalStatus === 'pending'
            ? 'Company Request Submitted Successfully!'
            : 'Company Created Successfully!';

        return response()->json(['status' => 'success', 'message' => $message]);
    }

    public function show($id)
    {
        $company = Company::with(['parent', 'directors', 'ceos'])->find($id);

        if (!$company) {
            return response()->json(['status' => 'error', 'message' => 'Company not found'], 404);
        }

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $isGodMode = $this->hasModuleAdminPower($context, 'company')
            || ($context && $context->can_select_all_companies);

        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $company->id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized Scope! You can only access your assigned companies.'
            ], 403);
        }


        if (!$isGodMode && !in_array('company_view', $perms)) {
            if ($company->id != ($context->company_id ?? 0)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Unauthorized Scope! You can only access your own company details.'
                ], 403);
            }
        }

        // Fetch Company Bank Details
        $company->bank_details = DB::table('tbl_bank_details')
            ->where('company_id', $company->id)
            ->where('member_id', (string) $company->id)
            ->whereNull('branch_id')
            ->get();

        return response()->json(['status' => 'success', 'data' => $company]);
    }

    public function update(Request $request, $id)
    {
        $company = Company::find($id);

        if (!$company) {
            return response()->json(['status' => 'error', 'message' => 'Company not found'], 404);
        }

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $isGodMode = $this->hasModuleAdminPower($context, 'company')
            || ($context && $context->can_select_all_companies);

        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $company->id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized Scope! You can only update your assigned companies.'
            ], 403);
        }


        if (!$isGodMode && !in_array('company_edit', $perms)) {
            if ($company->id != ($context->company_id ?? 0)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Unauthorized Scope! You can only access your own company.'
                ], 403);
            }
        }

        $request->validate([
            'company_name' => 'required|string|max:255',
            'company_code' => 'required|string|max:10|unique:companies,company_code,' . $id,
            'cin_no'       => 'required|string|max:255',
            'company_logo' => 'nullable|mimes:jpeg,png,jpg,gif,webp,bmp|max:5120'
        ]);

        if ($request->parent_id == $id) {
            return response()->json(['status' => 'error', 'message' => 'A company cannot be its own parent!'], 400);
        }

        $logoPath = $company->company_logo;

        if ($request->hasFile('company_logo')) {
            $converter = new MediaConverterService();
            $media = $converter->uploadAndConvert($request->file('company_logo'));

            if ($media) {
                if ($logoPath && File::exists(public_path($logoPath))) {
                    File::delete(public_path($logoPath));
                }
                $logoPath = $media->file_path;
            }
        } elseif ($request->remove_logo_flag == '1') {
            if ($logoPath && File::exists(public_path($logoPath))) {
                File::delete(public_path($logoPath));
            }
            $logoPath = null;
        }

        $oldStatus = $company->status;
        $newStatus = $request->status ?? 'active';

        $mapData = $this->extractLatLng($request->map_url);
        $isHead = ($request->has('is_head') && $request->is_head == '1') ? 1 : 0;
        if ($isHead == 1) {
            Company::where('id', '!=', $id)->update(['is_head' => 0]);
        }

        $company->update([
            'company_name' => $request->company_name,
            'company_code' => strtoupper($request->company_code),
            'cin_no'       => strtoupper($request->cin_no),
            'iso_no'       => $request->iso_no,
            'trademark'    => $request->trademark,
            'logo_reg_no'  => $request->logo_reg_no,
            'parent_id'    => $request->parent_id ?: null,
            'is_head'      => $isHead,
            'phone'        => $request->phone,
            'whatsapp_no'  => $request->whatsapp_no,
            'email'        => $request->email,
            'state'        => $request->state,
            'district'     => $request->district,
            'address'      => $request->address,
            'gst_no'       => $request->gst_no,
            'status'       => $newStatus,
            'company_logo' => $logoPath,
            'map_url'      => $request->map_url,
            'latitude'     => $mapData['latitude'],
            'longitude'    => $mapData['longitude']
        ]);

        if ($request->has('board_assignments')) {
            $boardData = json_decode($request->board_assignments, true);
            DB::table('company_director')->where('company_id', $company->id)->delete();

            $insertData = [];
            if (is_array($boardData)) {
                foreach ($boardData as $board) {
                    $insertData[] = [
                        'company_id'  => $company->id,
                        'director_id' => $board['director_id'] ?? null,
                        'ceo_id'      => $board['ceo_id'] ?? null,
                        'role'        => $board['role'],
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ];

                    if (!empty($board['director_id']) && $board['role'] === 'Director') {
                        \App\Models\Director::where('id', $board['director_id'])
                            ->update(['company_id' => $company->id]);
                    }
                }
            }

            if (!empty($insertData)) {
                DB::table('company_director')->insert($insertData);
            }
        }

        // Multiple Bank Details Update
        $this->syncCompanyBankDetails(
            $company->id,
            $request->bank_details,
            $newStatus === 'active' ? 'active' : 'inactive'
        );

        if ($oldStatus === 'active' && $newStatus === 'inactive') {
            Company::where('parent_id', $id)->update(['status' => 'inactive']);
            \App\Models\Branch::where('company_id', $id)->update(['branch_status' => 'inactive']);
        }

        return response()->json(['status' => 'success', 'message' => 'Company Updated Successfully!']);
    }

    public function destroy($id)
    {
        $company = Company::find($id);

        if (!$company) {
            return response()->json(['status' => 'error', 'message' => 'Company not found'], 404);
        }

        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];
        $isGodMode = $this->hasModuleAdminPower($context, 'company')
            || ($context && $context->can_select_all_companies);

        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $company->id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized Scope! You can only delete your assigned companies.'
            ], 403);
        }


        if (!$isGodMode && !in_array('company_delete', $perms)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized! You do not have permission to delete companies.'
            ], 403);
        }

        DB::table('tbl_bank_details')
            ->where('company_id', $id)
            ->where('member_id', (string) $id)
            ->whereNull('branch_id')
            ->delete();

        Company::destroy($id);

        return response()->json(['status' => 'success', 'message' => 'Company Deleted Successfully']);
    }

    private function isPropertyMapRequest(Request $request): bool
    {
        if ($request->boolean('all_companies') || $request->boolean('for_map')) {
            return true;
        }
        $referer = strtolower((string) $request->headers->get('referer', ''));
        return str_contains($referer, 'master-map-viewer')
            || str_contains($referer, 'master-map-print')
            || str_contains($referer, 'map-entities')
            || str_contains($referer, 'property-map')
            || str_contains($referer, 'property_map')
            || str_contains($referer, 'plot-map')
            || str_contains($referer, 'map-viewer');
    }

    public function getActiveCompanies(Request $request)
    {
        $query = Company::where('status', 'active');
        $context = $this->getGlobalContext();

        if (!$this->isPropertyMapRequest($request) && (!$context || !$context->can_select_all_companies)) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        return response()->json(['status' => 'success', 'data' => $query->get()]);
    }

    public function searchDynamic(Request $request)
    {
        $q = $request->q;
        $query = Company::where('status', 'active');
        $context = $this->getGlobalContext();

        if (!$this->isPropertyMapRequest($request) && (!$context || !$context->can_select_all_companies)) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if (!empty($q) && strlen($q) >= 1) {
            $query->where(function ($sub) use ($q) {
                $sub->where('company_name', 'LIKE', "%{$q}%")
                    ->orWhere('company_code', 'LIKE', "%{$q}%");
            });
        }

        $companies = $query->limit(20)->get(['id', 'company_name', 'company_code']);
        return response()->json(['status' => 'success', 'data' => $companies]);
    }

    // Helper: Sync Company Bank Details into tbl_bank_details
    private function syncCompanyBankDetails($companyId, $bankDetailsJson, $status = 'active')
    {
        if ($bankDetailsJson === null) {
            return;
        }

        $bankData = json_decode($bankDetailsJson, true);
        $createdBy = auth()->user()->emp_id ?? auth()->user()->id ?? null;

        DB::table('tbl_bank_details')
            ->where('company_id', $companyId)
            ->where('member_id', (string) $companyId)
            ->whereNull('branch_id')
            ->delete();

        if (!is_array($bankData) || empty($bankData)) {
            return;
        }

        $insertRows = [];
        $seenAccounts = [];

        foreach ($bankData as $bank) {
            $bankName = trim($bank['bank_name'] ?? '');
            $accountNo = trim($bank['account_no'] ?? '');

            if ($bankName === '' && $accountNo === '') {
                continue;
            }

            if ($accountNo !== '' && in_array($accountNo, $seenAccounts, true)) {
                continue;
            }
            if ($accountNo !== '') {
                $seenAccounts[] = $accountNo;
            }

            $insertRows[] = [
                'company_id'   => $companyId,
                'branch_id'    => null,
                'member_id'    => (string) $companyId,
                'bank_name'    => $bankName ?: null,
                'account_type' => $bank['account_type'] ?? 'current',
                'account_name' => trim($bank['account_name'] ?? '') ?: null,
                'account_no'   => $accountNo ?: null,
                'ifsc_code'    => !empty($bank['ifsc_code']) ? strtoupper(trim($bank['ifsc_code'])) : null,
                'branch'       => trim($bank['branch'] ?? '') ?: null,
                'created_by'   => $createdBy,
                'status'       => $status,
                'created_at'   => now(),
                'updated_at'   => now(),
            ];
        }

        if (!empty($insertRows)) {
            DB::table('tbl_bank_details')->insert($insertRows);
        }
    }

    private function extractLatLng($mapString)
    {
        if (empty($mapString)) {
            return ['latitude' => null, 'longitude' => null];
        }

        if (strpos($mapString, '<iframe') !== false || strpos($mapString, 'pb=') !== false) {
            preg_match('/!3d([-0-9.]+)/', $mapString, $latMatch);
            preg_match('/![24]d([-0-9.]+)/', $mapString, $lngMatch);

            if (isset($latMatch[1]) && isset($lngMatch[1])) {
                return ['latitude' => $latMatch[1], 'longitude' => $lngMatch[1]];
            }
        }

        if (preg_match('/@([-0-9.]+),([-0-9.]+)/', $mapString, $matches)) {
            return ['latitude' => $matches[1], 'longitude' => $matches[2]];
        }

        if (preg_match('/[?&]q=([-0-9.]+),([-0-9.]+)/', $mapString, $matches)) {
            return ['latitude' => $matches[1], 'longitude' => $matches[2]];
        }

        return ['latitude' => null, 'longitude' => null];
    }
}
