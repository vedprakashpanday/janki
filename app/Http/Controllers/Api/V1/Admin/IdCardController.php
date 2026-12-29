<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Company;
use App\Models\SuperAdmin;

class IdCardController extends Controller
{
    private function pickColumn(string $table, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (Schema::hasColumn($table, $col)) {
                return $col;
            }
        }
        return null;
    }

    private function formatCamelText(?string $value): string
    {
        $val = trim((string) $value);
        if ($val === '' || in_array(strtolower($val), ['n/a', 'na', 'null', '-'])) {
            return 'N/A';
        }
        return mb_convert_case(mb_strtolower($val, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    private function formatBloodGroup(?string $value): string
    {
        $val = trim((string) $value);
        if ($val === '' || in_array(strtolower($val), ['n/a', 'na', 'null', '-'])) {
            return 'N/A';
        }
        if (preg_match('/^(a|b|ab|o)\s*[+-]$/i', $val)) {
            return strtoupper(preg_replace('/\s+/', '', $val));
        }
        return mb_convert_case(mb_strtolower($val, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }


    // ==========================================
    // 1. FILTERED STAFF LIST API (CEO, Director, Employee, Member, Vendor)
    // ==========================================
    public function getStaffList(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isGodMode = $user && (
            in_array($user->email ?? '', $developerEmails) ||
            class_basename($user) === 'SuperAdmin' ||
            ($context && $context->is_god)
        );

        $hasDeptOrDesigFilter = $request->filled('department_id') || $request->filled('designation_id');
        $staff = collect();

        // 1. EMPLOYEES (adm_regist)
        $empQuery = DB::table('adm_regist')
            ->select('member_id as id', 'full_name as name', DB::raw("'Employee' as type"))
            ->where('emp_status', 'active');

        // 2. MEMBERS (members)
        $memQuery = DB::table('members')
            ->select('member_id as id', 'member_name as name', DB::raw("'Member' as type"))
            ->where('status', 'active');

        if ($request->filled('company_id')) {
            $empQuery->where('company_id', $request->company_id);
            $memQuery->where('company_id', $request->company_id);
        }
        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO') {
                $empQuery->where(function ($q) {
                    $q->whereNull('branch_id')->orWhere('branch_id', '');
                });
                $memQuery->where(function ($q) {
                    $q->whereNull('branch_id')->orWhere('branch_id', '');
                });
            } else {
                $empQuery->where('branch_id', $request->branch_id);
                $memQuery->where('branch_id', $request->branch_id);
            }
        }
        if ($request->filled('department_id')) {
            $empQuery->where('department_id', $request->department_id);
            $memQuery->where('department_id', $request->department_id);
        }
        if ($request->filled('designation_id')) {
            $empQuery->where('designation_id', $request->designation_id);
            $memQuery->where('designation_id', $request->designation_id);
        }

        if (!$isGodMode && $context) {
            $empQuery->where('company_id', $context->company_id);
            $memQuery->where('company_id', $context->company_id);
            if (!$context->is_director && !empty($context->branch_id)) {
                $empQuery->where('branch_id', $context->branch_id);
                $memQuery->where('branch_id', $context->branch_id);
            }
        }

        $staff = $staff->merge($empQuery->get())->merge($memQuery->get());

        // Jab Department/Designation filter na laga ho tab CEO, Directors, Vendors bhi include karein
        if (!$hasDeptOrDesigFilter) {
            // 3. CEO / SUPER ADMINS
            if ($isGodMode && Schema::hasTable('super_admins')) {
                $idCol = $this->pickColumn('super_admins', ['ceo_id', 'member_id', 'id']);
                $nameCol = $this->pickColumn('super_admins', ['full_name', 'name']);
                if ($idCol && $nameCol) {
                    $ceoQuery = DB::table('super_admins')
                        ->select(DB::raw("{$idCol} as id"), DB::raw("{$nameCol} as name"), DB::raw("'CEO' as type"));
                    if (Schema::hasColumn('super_admins', 'status')) {
                        $ceoQuery->where('status', 'active');
                    }
                    $staff = $staff->merge($ceoQuery->get());
                }
            }

            // 4. DIRECTORS
            if (Schema::hasTable('directors')) {
                $idCol = $this->pickColumn('directors', ['director_id', 'member_id', 'id']);
                $nameCol = $this->pickColumn('directors', ['full_name', 'director_name', 'name']);
                if ($idCol && $nameCol) {
                    $dirQuery = DB::table('directors')
                        ->select(DB::raw("{$idCol} as id"), DB::raw("{$nameCol} as name"), DB::raw("'Director' as type"));
                    if (Schema::hasColumn('directors', 'status')) {
                        $dirQuery->where('status', 'active');
                    }
                    if ($request->filled('company_id') && Schema::hasColumn('directors', 'company_id')) {
                        $dirQuery->where('company_id', $request->company_id);
                    }
                    if (!$isGodMode && $context && Schema::hasColumn('directors', 'company_id')) {
                        $dirQuery->where('company_id', $context->company_id);
                    }
                    $staff = $staff->merge($dirQuery->get());
                }
            }

            // 5. VENDORS
            if (Schema::hasTable('vendors')) {
                $idCol = $this->pickColumn('vendors', ['vendor_id', 'member_id', 'id']);
                $nameCol = $this->pickColumn('vendors', ['vendor_name', 'full_name', 'name']);
                if ($idCol && $nameCol) {
                    $venQuery = DB::table('vendors')
                        ->select(DB::raw("{$idCol} as id"), DB::raw("{$nameCol} as name"), DB::raw("'Vendor' as type"));
                    if (Schema::hasColumn('vendors', 'status')) {
                        $venQuery->where('status', 'active');
                    }
                    if ($request->filled('company_id') && Schema::hasColumn('vendors', 'company_id')) {
                        $venQuery->where('company_id', $request->company_id);
                    }
                    if ($request->filled('branch_id') && Schema::hasColumn('vendors', 'branch_id')) {
                        if ($request->branch_id === 'HO') {
                            $venQuery->where(function ($q) {
                                $q->whereNull('branch_id')->orWhere('branch_id', '');
                            });
                        } else {
                            $venQuery->where('branch_id', $request->branch_id);
                        }
                    }
                    if (!$isGodMode && $context && Schema::hasColumn('vendors', 'company_id')) {
                        $venQuery->where('company_id', $context->company_id);
                        if (!$context->is_director && !empty($context->branch_id) && Schema::hasColumn('vendors', 'branch_id')) {
                            $venQuery->where('branch_id', $context->branch_id);
                        }
                    }
                    $staff = $staff->merge($venQuery->get());
                }
            }
        }

        $staff = $staff
            ->filter(fn($row) => !empty($row->id))
            ->unique(fn($row) => $row->type . ':' . $row->id)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json(['status' => 'success', 'data' => $staff]);
    }

    // ==========================================
    // 2. DYNAMIC PRINT PREVIEW RENDERER
    // ==========================================
    public function printPreview(Request $request, $type)
    {
        if (!auth()->check() && $request->filled('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->query('token'));
            if ($accessToken) {
                auth()->login($accessToken->tokenable);
            }
        }

        $id = trim((string)$request->query('member_id'));
        if (!$id) abort(404, 'ID is missing in the request!');

        $record = null;
        $entityType = null; // Employee | Member | CEO | Director | Vendor

        // 1. adm_regist (Employee)
        $record = DB::table('adm_regist')->where('member_id', $id)->first();
        if ($record) $entityType = 'Employee';

        // 2. members (Member)
        if (!$record) {
            $record = DB::table('members')->where('member_id', $id)->first();
            if ($record) $entityType = 'Member';
        }

        // 3. super_admins (CEO)
        if (!$record && Schema::hasTable('super_admins')) {
            $idCol = $this->pickColumn('super_admins', ['ceo_id', 'member_id', 'id']);
            if ($idCol) {
                $record = DB::table('super_admins')->where($idCol, $id)->first();
                if ($record) $entityType = 'CEO';
            }
        }

        // 4. directors (Director)
        if (!$record && Schema::hasTable('directors')) {
            $idCol = $this->pickColumn('directors', ['director_id', 'member_id', 'id']);
            if ($idCol) {
                $record = DB::table('directors')->where($idCol, $id)->first();
                if ($record) $entityType = 'Director';
            }
        }

        // 5. vendors (Vendor)
        if (!$record && Schema::hasTable('vendors')) {
            $idCol = $this->pickColumn('vendors', ['vendor_id', 'member_id', 'id']);
            if ($idCol) {
                $record = DB::table('vendors')->where($idCol, $id)->first();
                if ($record) $entityType = 'Vendor';
            }
        }

        if (!$record) abort(404, 'Staff Member Not Found!');

        // SECURITY & OWNERSHIP CHECK
        $authUser = auth('sanctum')->user() ?? auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isGodMode = $authUser && (
            in_array($authUser->email ?? '', $developerEmails) ||
            class_basename($authUser) === 'SuperAdmin'
        );
        if (!$isGodMode && $authUser && method_exists($authUser, 'hasRole') && !$authUser->hasRole(['CEO', 'Director'])) {
            if (isset($record->company_id) && $record->company_id != $authUser->company_id) {
                abort(403, 'Strict Security: You are not authorized to view or print Cards for other Companies.');
            }
        }

        $userArr = (array)$record;
        $isMember = ($entityType === 'Member');

        // COMPANY DATA (Head Office)
        $company = Company::find($userArr['company_id'] ?? 1) ?: Company::first();

        // CEO SIGNATURE
        $superAdmin = SuperAdmin::where('status', 'active')->first();
        $ceoSignature = $superAdmin ? $superAdmin->signature_photo : null;

        // MEMBER KO CHHODKAR BAAKI SABHI (CEO, Director, Employee, Vendor) -> Emp ID
        $codeLabel = $isMember ? 'MEMBER CODE' : 'EMP ID';
        $typeText  = $entityType;

        // DESIGNATION
        $defaultDesigMap = [
            'CEO'      => 'Chief Executive Officer',
            'Director' => 'Director',
            'Vendor'   => 'Vendor',
            'Employee' => 'Employee',
            'Member'   => 'Member',
        ];
        $designationName = $defaultDesigMap[$entityType] ?? 'Employee';

        if (!empty($userArr['designation_id'])) {
            $fetchedDesignation = DB::table('designations')->where('id', $userArr['designation_id'])->value('designation_name');
            if ($fetchedDesignation) {
                $designationName = $fetchedDesignation;
            }
        } elseif (!empty($userArr['designation'])) {
            $designationName = $userArr['designation'];
        }

        // RELATION LABEL (Sirf Female + Married par Spouse's Name, baaki sab me Father's Name)
        $gender = strtolower(trim((string) ($userArr['gender'] ?? '')));
        $maritalStatus = strtolower(trim((string) ($userArr['marital_status'] ?? '')));

        $relationLabel = "Father's Name";
        $relationName = $userArr['father_name']
            ?? $userArr['father_spouse_name']
            ?? $userArr['so_do_name']
            ?? '';

        if (in_array($gender, ['female', 'f']) && $maritalStatus === 'married') {
            $relationLabel = "Spouse's Name";
            $relationName = !empty($userArr['spouse_name'])
                ? $userArr['spouse_name']
                : ($userArr['father_spouse_name'] ?? '');
        }


        $photoPath = $userArr['passport_photo']
            ?? $userArr['photo']
            ?? $userArr['profile_photo']
            ?? null;

        $rawDob = $userArr['dob'] ?? $userArr['date_of_birth'] ?? '';

        $companyId = $company ? $company->id : 1;
        $savedSettings = Schema::hasTable('id_card_settings')
            ? DB::table('id_card_settings')->where('company_id', $companyId)->first()
            : null;

        $originalCompanyLogo = ($company && $company->company_logo)
            ? asset($company->company_logo)
            : asset('uploads/harihomes1-logo.png');

        $effectiveCompanyLogo = $originalCompanyLogo;
        if ($savedSettings && !empty($savedSettings->custom_logo_path) && file_exists(public_path($savedSettings->custom_logo_path))) {
            $effectiveCompanyLogo = asset($savedSettings->custom_logo_path);
        }


        // H.O. & B.O. ADDRESS LOGIC (companies.is_head ke hisaab se)
        $hasIsHeadCol = Schema::hasColumn('companies', 'is_head');
        $isSelectedHead = $company && $hasIsHeadCol && ((int) ($company->is_head ?? 0) === 1);
        $headCompany = $isSelectedHead
            ? $company
            : ($hasIsHeadCol ? Company::where('is_head', 1)->first() : null);

        $selectedAddrRaw = trim((string) ($company->address ?? ''));
        $headAddrRaw = trim((string) ($headCompany->address ?? ''));

        if ($isSelectedHead || !$headCompany) {
            // Selected company is_head = 1 hai -> sirf H.O. me uska address
            $hoAddress = $selectedAddrRaw !== '' ? $this->formatCamelText($selectedAddrRaw) : '';
            $boAddress = '';
        } else {
            // Selected company is_head = 0 hai -> H.O. me is_head=1 ka, B.O. me selected company ka address
            $hoAddress = $headAddrRaw !== '' ? $this->formatCamelText($headAddrRaw) : '';
            $boAddress = $selectedAddrRaw !== '' ? $this->formatCamelText($selectedAddrRaw) : '';
        }

        // CONDITIONAL ISO & CIN (Blank / N/A hone par empty bhejenge)
        $rawIso = trim((string) ($company->iso_no ?? ''));
        $isoNo = ($rawIso === '' || in_array(strtolower($rawIso), ['n/a', 'na', 'null', 'iso_no', '-'])) ? '' : $rawIso;

        $rawCin = trim((string) ($company->cin_no ?? ''));
        $cinNo = ($rawCin === '' || in_array(strtolower($rawCin), ['n/a', 'na', 'null', '-'])) ? '' : strtoupper($rawCin);

        $rawName = $userArr['full_name'] ?? $userArr['member_name'] ?? $userArr['vendor_name'] ?? $userArr['director_name'] ?? $userArr['name'] ?? '';

        $data = [
            'id'                    => $id,
            'name'                  => $this->formatCamelText($rawName),
            'relation_label'        => $this->formatCamelText($relationLabel),
            'father_name'           => $this->formatCamelText($relationName),
            'designation'           => $this->formatCamelText($designationName),
            'dob'                   => ($rawDob && $rawDob != '0000-00-00') ? date('d-m-Y', strtotime($rawDob)) : '-',
            'aadhar'                => $userArr['aadhar_no'] ?? $userArr['aadhar_number'] ?? $userArr['aadhar'] ?? 'N/A',
            'blood_group'           => $this->formatBloodGroup($userArr['blood_group'] ?? ''),
            'photo'                 => $photoPath,
            'photo_url'             => !empty($photoPath) ? asset($photoPath) : asset('image/default-user.png'),
            'mobile'                => $userArr['contact_no'] ?? $userArr['mobile'] ?? $userArr['m_num'] ?? $userArr['phone'] ?? '',
            'email'                 => $userArr['email'] ?? $userArr['m_email'] ?? '',
            'type_text'             => $typeText,
            'code_label'            => $codeLabel,
            'company_name'          => $company ? $company->company_name : 'N/A',
            'company_id'            => $companyId,
            'company_logo'          => $effectiveCompanyLogo,
            'original_company_logo' => $originalCompanyLogo,
            'saved_settings'        => [
                'logo_width_cm'  => (float) ($savedSettings->logo_width_cm ?? 4.00),
                'logo_height_cm' => (float) ($savedSettings->logo_height_cm ?? 1.25),
                'logo_fit_mode'  => $savedSettings->logo_fit_mode ?? 'cover',
                'card_width_cm'  => (float) ($savedSettings->card_width_cm ?? 5.50),
                'card_height_cm' => (float) ($savedSettings->card_height_cm ?? 8.60),
                'card_border_cm' => (float) ($savedSettings->card_border_cm ?? 0.040),
                'font_family'    => $savedSettings->font_family ?? 'Segoe UI',
                'text_case'      => $savedSettings->text_case ?? 'default',
                'text_scale'     => (int) ($savedSettings->text_scale ?? 100),
            ],
            'cin_no'                => $cinNo,
            'iso_no'                => $isoNo,
            'company_address'       => $hoAddress ?: ($selectedAddrRaw !== '' ? $this->formatCamelText($selectedAddrRaw) : ''),
            'ho_address'            => $hoAddress,
            'bo_address'            => $boAddress,
            'is_head_company'       => $isSelectedHead,
            'company_phone'         => $company ? $company->phone : '',
            'company_email'         => $company ? $company->email : 'N/A',
            'is_ho'                 => $isSelectedHead,
            'branch_address'        => $boAddress ?: ($selectedAddrRaw !== '' ? $this->formatCamelText($selectedAddrRaw) : ''),
            'signature'             => $ceoSignature ? asset($ceoSignature) : null,
        ];


        $data['first_letter'] = !empty($data['name']) ? strtoupper(substr(trim($data['name']), 0, 1)) : 'A';

        if ($type === 'id_card') return view('admin.prints.id_cards', compact('data'));
        if ($type === 'visiting_normal') return view('admin.prints.visiting_normal', compact('data'));
        if ($type === 'visiting_premium') return view('admin.prints.visiting_card2', compact('data'));

        abort(404);
    }

    // ==========================================
    // 3. SAVE COMPANY LOGO & CARD LAYOUT SETTINGS (GLOBAL / CROSS-USER)
    // ==========================================
    public function saveCardSettings(Request $request)
    {
        $request->validate([
            'company_id'     => 'required|integer',
            'logo_base64'    => 'nullable|string',
            'logo_width_cm'  => 'nullable|numeric|min:1.5|max:6.0',
            'logo_height_cm' => 'nullable|numeric|min:0.5|max:3.0',
            'logo_fit_mode'  => 'nullable|in:cover,contain,fill',
            'card_width_cm'  => 'nullable|numeric|min:5.5|max:9.0',
            'card_height_cm' => 'nullable|numeric|min:8.6|max:13.0',

            'card_border_cm' => 'nullable|numeric|min:0|max:0.25',
            'font_family'    => 'nullable|string|max:100',
            'text_case'      => 'nullable|in:default,uppercase,lowercase,title,camel,snake',
            'text_scale'     => 'nullable|integer|min:70|max:150',
        ]);

        $companyId = (int) $request->company_id;
        $user = auth()->user();
        $updatedBy = $user ? ($user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id) : 'SYS';

        $existing = DB::table('id_card_settings')->where('company_id', $companyId)->first();
        $logoPath = $existing->custom_logo_path ?? null;

        // Agar naya cropped/resized logo bheja gaya hai to directly public/uploads/id_card_logos me save karo
        if ($request->filled('logo_base64') && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $request->logo_base64, $matches)) {
            $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
            $rawData = substr($request->logo_base64, strpos($request->logo_base64, ',') + 1);
            $decoded = base64_decode($rawData);

            if ($decoded !== false) {
                $dir = public_path('uploads/id_card_logos');
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }

                $fileName = 'company_' . $companyId . '_' . time() . '.' . $ext;
                $fullPath = $dir . DIRECTORY_SEPARATOR . $fileName;
                file_put_contents($fullPath, $decoded);

                // Purana custom logo file clean kar do
                if ($logoPath && str_starts_with($logoPath, 'uploads/id_card_logos/') && file_exists(public_path($logoPath))) {
                    @unlink(public_path($logoPath));
                }

                $logoPath = 'uploads/id_card_logos/' . $fileName;
            }
        }

        $payload = [
            'custom_logo_path' => $logoPath,
            'logo_width_cm'    => $request->input('logo_width_cm', $existing->logo_width_cm ?? 4.00),
            'logo_height_cm'   => $request->input('logo_height_cm', $existing->logo_height_cm ?? 1.25),
            'logo_fit_mode'    => $request->input('logo_fit_mode', $existing->logo_fit_mode ?? 'cover'),
            'card_width_cm'    => $request->input('card_width_cm', $existing->card_width_cm ?? 5.50),
            'card_height_cm'   => $request->input('card_height_cm', $existing->card_height_cm ?? 8.60),
            'card_border_cm'   => $request->input('card_border_cm', $existing->card_border_cm ?? 0.040),
            'font_family'      => $request->input('font_family', $existing->font_family ?? 'Segoe UI'),
            'text_case'        => $request->input('text_case', $existing->text_case ?? 'default'),
            'text_scale'       => $request->input('text_scale', $existing->text_scale ?? 100),
            'updated_by'       => $updatedBy,
            'updated_at'       => now(),
        ];

        if ($existing) {
            DB::table('id_card_settings')->where('company_id', $companyId)->update($payload);
        } else {
            $payload['company_id'] = $companyId;
            $payload['created_at'] = now();
            DB::table('id_card_settings')->insert($payload);
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Company logo & card settings permanently saved!',
            'logo_url' => $logoPath ? asset($logoPath) : null,
            'settings' => $payload,
        ]);
    }

    // ==========================================
    // 4. RESET COMPANY LOGO & SETTINGS TO DEFAULT
    // ==========================================
    public function resetCardSettings(Request $request)
    {
        $request->validate(['company_id' => 'required|integer']);
        $companyId = (int) $request->company_id;

        $existing = DB::table('id_card_settings')->where('company_id', $companyId)->first();
        if ($existing) {
            if (!empty($existing->custom_logo_path) && str_starts_with($existing->custom_logo_path, 'uploads/id_card_logos/')) {
                $oldFile = public_path($existing->custom_logo_path);
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }
            DB::table('id_card_settings')->where('company_id', $companyId)->delete();
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Company logo & settings reset to default!',
        ]);
    }
}
