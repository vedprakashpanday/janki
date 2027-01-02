<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Branch;
use App\Models\MemberServiceRecord;
use App\Models\MemberHealthInsurance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\MediaConverterService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class MemberController extends Controller
{



    private function getPrimaryCreatorIdentifier($context = null): string
    {
        $user = auth()->user();
        $context = $context ?? $this->getGlobalContext();

        if ($user) {
            if (!empty($user->member_id))   return (string) $user->member_id;
            if (!empty($user->ceo_id))      return (string) $user->ceo_id;
            if (!empty($user->director_id)) return (string) $user->director_id;
        }
        if ($context && !empty($context->profile_id)) return (string) $context->profile_id;
        return (string) (auth()->id() ?? '');
    }

    private function getCurrentCreatorKeys($context = null): array
    {
        $user = auth()->user();
        $context = $context ?? $this->getGlobalContext();
        $keys = [];

        if ($user) {
            foreach (['member_id', 'ceo_id', 'director_id'] as $col) {
                if (!empty($user->$col)) $keys[] = (string) $user->$col;
            }
            if (!empty($user->id)) $keys[] = (string) $user->id;
        }
        if ($context && !empty($context->profile_id)) $keys[] = (string) $context->profile_id;

        return array_values(array_unique(array_filter($keys, fn($v) => $v !== '')));
    }


    private function hasMemberAdminPower($context = null): bool
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) return false;

        return $context->is_god
            || in_array($context->role_level, ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'])
            || $this->hasModuleAdminPower($context, 'member')
            || $this->hasModuleAdminPower($context, 'members')
            || $this->hasModuleAdminPower($context, 'mem_dir');
    }

    private function applyCreatorFilter($query, $user): void
    {
        $userClass = get_class($user);
        $query->where('members.created_by', $user->id)
            ->where(function ($q) use ($userClass) {
                $q->where('members.created_by_type', $userClass);
                // Purane records (jisme created_by_type null hai) sirf Employee ke liye match honge
                if ($userClass === \App\Models\Employee::class) {
                    $q->orWhereNull('members.created_by_type');
                }
            });
    }

    private function applyMemberReadScope($query, $context): void
    {
        if ($this->hasMemberAdminPower($context)) return;

        $user = auth()->user();
        if ($context && $context->is_member) {
            $memberId = $user->member_id ?? $context->profile_id;
            $query->where('members.sponsor_id', $memberId);
        } elseif ($context && $context->is_employee && $user) {
            $this->applyCreatorFilter($query, $user);
        } else {
            $query->whereRaw('1 = 0');
        }
    }


    private function checkPermission($action)
    {
        $user = auth()->user();
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if ($this->hasModuleAdminPower($context, 'member') || $this->hasModuleAdminPower($context, 'members')) {
            return true;
        }

        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if (in_array($user->email, $developerEmails) || (method_exists($user, 'hasRole') && $user->hasRole('Super Admin'))) {
            return true;
        }

        $livePerms = self::getLiveActivePermissions($user);

        if ($action === 'add') {
            return in_array("member_add_direct", $livePerms) || in_array("member_add_request", $livePerms);
        }
        return in_array("member_{$action}", $livePerms) || in_array("mem_dir_{$action}", $livePerms);
    }

    private function resolveDeletedByName($deletedByCode)
    {
        if (empty($deletedByCode)) return null;
        $code = trim((string) $deletedByCode);

        $emp = \App\Models\Employee::where('member_id', $code)->first();
        if ($emp) return ($emp->full_name ?? 'N/A') . " ({$emp->member_id})";

        $mem = Member::withTrashed()->where('member_id', $code)->first();
        if ($mem) return ($mem->member_name ?? 'N/A') . " ({$mem->member_id})";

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

    // 🔥 HELPER: Master HO Employee ko full scope dene ke liye
    private function hasFullScope($user)
    {
        if (!$user) return false;
        $context = $this->getGlobalContext();
        if ($this->hasModuleAdminPower($context, 'member') || $this->hasModuleAdminPower($context, 'members')) {
            return true;
        }

        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if ($user->hasRole(['CEO', 'Director', 'Branch Manager', 'super_admin', 'Developer']) || in_array(strtolower($user->email ?? ''), $developerEmails)) {
            return true;
        }

        // Agar branch_id null hai aur parent_id null hai, toh Master HO
        if (empty($user->branch_id) && !empty($user->company_id)) {
            $comp = \App\Models\Company::find($user->company_id);
            if ($comp && empty($comp->parent_id)) {
                return true;
            }
        }
        return false;
    }

        private function healthInsuranceFields(): array
    {
        return [
            'insurance_company',
            'insurance_date',
            'policy_no',
            'policy_type',
            'sum_insured',
            'premium_amount',
            'premium_term',
            'premium_due_date',
            'renewal_date',
            'health_card_no',
            'tpa_name',
            'policy_status',
            'has_tpa_claim',
            'claim_no',
            'hospital_name',
            'admission_date',
            'discharge_date',
            'claim_amount',
            'approved_amount',
            'settlement_amount',
        ];
    }

    private function saveMemberHealthInsurance(Member $member, Request $request): void
    {
        $scalarFields = [
            'insurance_company',
            'insurance_date',
            'policy_no',
            'policy_type',
            'sum_insured',
            'premium_amount',
            'premium_term',
            'premium_due_date',
            'renewal_date',
            'health_card_no',
            'tpa_name',
            'policy_status',
        ];

        $hasAnyInput = false;
        foreach ($scalarFields as $f) {
            if (trim((string) $request->input($f, '')) !== '') {
                $hasAnyInput = true;
                break;
            }
        }

        // Multiple TPA Claims array build karein
        $hasClaimFlag = $request->boolean('has_tpa_claim');
        $claimsList = [];

        if ($hasClaimFlag) {
            $claimNos   = (array) $request->input('claim_no', []);
            $hospitals  = (array) $request->input('hospital_name', []);
            $admDates   = (array) $request->input('admission_date', []);
            $disDates   = (array) $request->input('discharge_date', []);
            $claimAmts  = (array) $request->input('claim_amount', []);
            $apprAmts   = (array) $request->input('approved_amount', []);
            $settleAmts = (array) $request->input('settlement_amount', []);

            $maxRows = max(
                count($claimNos),
                count($hospitals),
                count($admDates),
                count($disDates),
                count($claimAmts),
                count($apprAmts),
                count($settleAmts)
            );

            for ($i = 0; $i < $maxRows; $i++) {
                $row = [
                    'claim_no'          => trim((string) ($claimNos[$i] ?? '')) ?: null,
                    'hospital_name'     => trim((string) ($hospitals[$i] ?? '')) ?: null,
                    'admission_date'    => !empty($admDates[$i]) ? $admDates[$i] : null,
                    'discharge_date'    => !empty($disDates[$i]) ? $disDates[$i] : null,
                    'claim_amount'      => (isset($claimAmts[$i]) && $claimAmts[$i] !== '') ? (float) $claimAmts[$i] : null,
                    'approved_amount'   => (isset($apprAmts[$i]) && $apprAmts[$i] !== '') ? (float) $apprAmts[$i] : null,
                    'settlement_amount' => (isset($settleAmts[$i]) && $settleAmts[$i] !== '') ? (float) $settleAmts[$i] : null,
                ];

                $hasRowValue = collect($row)->contains(fn($v) => $v !== null && $v !== '');
                if ($hasRowValue) {
                    $claimsList[] = $row;
                }
            }

            if (count($claimsList) > 0) {
                $hasAnyInput = true;
            }
        }

        $existing = MemberHealthInsurance::where('member_id_ref', $member->id)->first();

        if (!$hasAnyInput && !$existing) {
            return;
        }

        $hasClaim = $hasClaimFlag && count($claimsList) > 0;
        $firstClaim = $claimsList[0] ?? null;

        $payload = [
            'member_id'         => $member->member_id,
            'company_id'        => $member->company_id,
            'insurance_company' => trim((string) $request->input('insurance_company', '')) ?: null,
            'insurance_date'    => $request->input('insurance_date') ?: null,
            'policy_no'         => trim((string) $request->input('policy_no', '')) ?: null,
            'policy_type'       => trim((string) $request->input('policy_type', '')) ?: null,
            'sum_insured'       => $request->filled('sum_insured') ? $request->input('sum_insured') : null,
            'premium_amount'    => $request->filled('premium_amount') ? $request->input('premium_amount') : null,
            'premium_term'      => trim((string) $request->input('premium_term', '')) ?: null,
            'premium_due_date'  => $request->input('premium_due_date') ?: null,
            'renewal_date'      => $request->input('renewal_date') ?: null,
            'health_card_no'    => trim((string) $request->input('health_card_no', '')) ?: null,
            'tpa_name'          => trim((string) $request->input('tpa_name', '')) ?: null,
            'policy_status'     => trim((string) $request->input('policy_status', '')) ?: null,
            'has_tpa_claim'     => $hasClaim,
            'tpa_claims'        => $hasClaim ? $claimsList : [],
            'claim_no'          => $hasClaim ? ($firstClaim['claim_no'] ?? null) : null,
            'hospital_name'     => $hasClaim ? ($firstClaim['hospital_name'] ?? null) : null,
            'admission_date'    => $hasClaim ? ($firstClaim['admission_date'] ?? null) : null,
            'discharge_date'    => $hasClaim ? ($firstClaim['discharge_date'] ?? null) : null,
            'claim_amount'      => $hasClaim ? ($firstClaim['claim_amount'] ?? null) : null,
            'approved_amount'   => $hasClaim ? ($firstClaim['approved_amount'] ?? null) : null,
            'settlement_amount' => $hasClaim ? ($firstClaim['settlement_amount'] ?? null) : null,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            $payload['member_id_ref'] = $member->id;
            $payload['created_by']    = $this->getPrimaryCreatorIdentifier();
            MemberHealthInsurance::create($payload);
        }
    }

    // Select2 Insurance Company Grouped Suggestion API (Blank par koi suggestion nahi dikhega)
    public function searchInsuranceCompanies(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $companies = MemberHealthInsurance::whereNotNull('insurance_company')
            ->where('insurance_company', '!=', '')
            ->where('insurance_company', 'LIKE', "%{$q}%")
            ->select('insurance_company')
            ->groupBy('insurance_company')
            ->orderBy('insurance_company')
            ->limit(20)
            ->pluck('insurance_company');

        return response()->json([
            'status' => 'success',
            'data'   => $companies,
        ]);
    }


    public function getTransferredMembers(Request $request)
    {
        $companyId = $request->company_id;

        // 1. Fetch from Members Table
        $memberQuery = Member::where(function ($q) {
            $q->where('mem_status', 'Transferred')
                ->orWhere('mem_status', 'transferred');
        });

        if ($companyId) {
            $memberQuery->where('company_id', $companyId);
        }

        $transferredMembers = $memberQuery->get()->map(function ($m) {
            $m->source_type = 'member';
            return $m;
        });

        // 2. Fetch from Employee (adm_regist) Table
        $employeeQuery = \App\Models\Employee::where(function ($q) {
            $q->where('employment_stage', 'Transferred')
                ->orWhere('employment_stage', 'transferred');
        });

        if ($companyId) {
            $employeeQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere('transferred_to_company', $companyId);
            });
        }

        $transferredEmployees = $employeeQuery->get()->map(function ($e) {
            $e->source_type = 'employee';
            $e->member_name = $e->name ?? $e->member_name ?? $e->full_name;
            $e->member_id = $e->emp_id ?? $e->member_id ?? 'EMP-' . $e->id;
            return $e;
        });

        $allTransferred = $transferredMembers->concat($transferredEmployees);

        return response()->json(['status' => 'success', 'data' => $allTransferred]);
    }

    public function index(Request $request)
    {
        $hasView = $this->checkPermission('view');

        // 1. Global Context लायें ताकि पता चले लॉगिन किसने किया है
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $isSuperUser = $this->hasMemberAdminPower($context);

        if (!$hasView && !$isSuperUser) {
            return response()->json([
                "draw" => intval($request->input('draw')),
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => []
            ]);
        }

        $query = $isSuperUser
            ? Member::withTrashed()->with(['company', 'branch.company', 'designation'])
            : Member::with(['company', 'branch.company', 'designation']);


        $canViewDrafts = $isSuperUser || $this->checkPermission('appr');
        if (!$canViewDrafts && $user) {
            $query->where(function ($q) use ($user) {
                $q->where('members.status', '!=', 'draft')
                    ->orWhere(function ($sub) use ($user) {
                        $this->applyCreatorFilter($sub, $user);
                    });
            });
        }

        $this->applyMemberReadScope($query, $context);

        if (!$isSuperUser) {
            $query->whereDate('members.created_at', Carbon::today());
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

        // --- (बाकी पुराने फिल्टर्स वैसे ही रहेंगे) ---
        if ($request->filled('company_ids')) {
            $query->whereIn('company_id', explode(',', $request->company_ids));
        }

        if ($request->filled('branch_ids')) {
            $branchIds = explode(',', $request->branch_ids);
            $hoCompanyIds = [];
            $normalBranchIds = [];

            foreach ($branchIds as $bId) {
                if (str_starts_with($bId, 'HO_')) {
                    $hoCompanyIds[] = str_replace('HO_', '', $bId);
                } else {
                    $normalBranchIds[] = $bId;
                }
            }

            $query->where(function ($q) use ($normalBranchIds, $hoCompanyIds) {
                if (count($normalBranchIds) > 0) $q->whereIn('branch_id', $normalBranchIds);
                if (count($hoCompanyIds) > 0) {
                    $q->orWhere(function ($subQ) use ($hoCompanyIds) {
                        $subQ->whereIn('company_id', $hoCompanyIds)->whereNull('branch_id');
                    });
                }
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

                if ($request->filled('designation')) {
            $query->where('designation', $request->designation);
        }


        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('member_name', 'LIKE', "%{$search}%")
                    ->orWhere('member_id', 'LIKE', "%{$search}%")
                    ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Member::count();
        $totalFiltered = $query->count();
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) $query->offset($start)->limit($length);
        // MySQL ki string function se '/' ke baad wala hissa nikal kar number me convert kar rahe hain
        $members = $query->orderByRaw("CAST(SUBSTRING_INDEX(member_id, '/', -1) AS UNSIGNED) DESC")->get();
        $desigPositions = \App\Models\Designation::pluck('position', 'id');

        $members->transform(function ($m) use ($desigPositions) {
            $m->deleted_by_name = $this->resolveDeletedByName($m->deleted_by);
            $m->designation_position = $m->designation_id ? (int) ($desigPositions[$m->designation_id] ?? 0) : 0;
            $m->exec_comm_start_mode = $m->exec_comm_start_mode ?: 'dob';
            return $m;
        });


        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $members
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nom_signature_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nom_signature_photo.image' => 'Nominee signature sirf image format me hona chahiye.',
            'nom_signature_photo.max'   => 'Nominee signature maximum 2 MB tak allow hai.',
        ]);
        if (!$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $branchIdRaw = (string) $request->branch_id;
        $isHO = empty($branchIdRaw) || $branchIdRaw === 'null' || str_starts_with($branchIdRaw, 'HO_');

        $isDraft = filter_var($request->input('is_draft', false), FILTER_VALIDATE_BOOLEAN);

        if ($isDraft) {
            $rules = [
                'company_id'  => 'required',
                'member_name' => 'required',
                'mobile'      => 'required',
            ];
            if (!$isHO) $rules['branch_id'] = 'required|exists:branches,id';
        } else {
            $rules = [
                'company_id'          => 'required',
                'department_id'       => 'required',
                'aadhar_number'       => 'required|digits:12',
                'member_name'         => 'required',
                'father_name'         => 'required',
                'designation'         => 'required',
                'grade'               => 'required',
                'gender'              => 'required',
                'marital_status'      => 'required',
                'dob'                 => 'required|date',
                'doj'                 => 'required|date',
                'mobile'              => 'required|digits:10',
                'alternate_mobile'    => 'required|digits:10',
                'comm_mohalla'        => 'required',
                'comm_district'       => 'required',
                'comm_state'          => 'required',
                'comm_pincode'        => 'required|digits:6',
                'banks'               => 'required|array|min:1',
                'banks.*.account_name' => 'required',
                'banks.*.account_no'  => 'required',
                'banks.*.account_type' => 'required',
                'banks.*.bank_name'   => 'required',
                'banks.*.branch'      => 'required',
                'banks.*.ifsc_code'   => 'required',
                'nominee_name'        => 'required',
                'nominee_father_name' => 'required',
                'nominee_mobile'      => 'required|digits:10',
                'nominee_aadhar'      => 'required|digits:12',
                'comm_ward_no'        => 'required',
                'comm_mohalla'        => 'required',
                'comm_panchayat'      => 'required',
                'comm_po'             => 'required',
                'comm_ps'             => 'required',
                'comm_block'          => 'required',
                'comm_district'       => 'required',
                'comm_state'          => 'required',
                'comm_pincode'        => 'required|digits:6',
                'comm_landmark'       => 'required',
                'corr_ward_no'        => 'required',
                'corr_mohalla'        => 'required',
                'corr_panchayat'      => 'required',
                'corr_po'             => 'required',
                'corr_ps'             => 'required',
                'corr_block'          => 'required',
                'corr_district'       => 'required',
                'corr_state'          => 'required',
                'corr_pincode'        => 'required|digits:6',
                'corr_landmark'       => 'required',
                'nom_comm_ward_no'    => 'required',
                'nom_comm_mohalla'    => 'required',
                'nom_comm_panchayat'  => 'required',
                'nom_comm_po'         => 'required',
                'nom_comm_ps'         => 'required',
                'nom_comm_block'      => 'required',
                'nom_comm_district'   => 'required',
                'nom_comm_state'      => 'required',
                'nom_comm_pincode'    => 'required|digits:6',
                'nom_comm_landmark'   => 'required',
                'nom_corr_ward_no'    => 'required',
                'nom_corr_mohalla'    => 'required',
                'nom_corr_panchayat'  => 'required',
                'nom_corr_po'         => 'required',
                'nom_corr_ps'         => 'required',
                'nom_corr_block'      => 'required',
                'nom_corr_district'   => 'required',
                'nom_corr_state'      => 'required',
                'nom_corr_pincode'    => 'required|digits:6',
                'nom_corr_landmark'   => 'required',
            ];
            if (!$isHO) $rules['branch_id'] = 'required|exists:branches,id';
        }
        $rules = $this->applyQuickAddRules($request, $rules);
        $request->validate($rules);

        // 1. service_code को except में डाल दें ताकि 1054 Error न आए
        $data = $request->except(array_merge([
            '_token',
            '_method',
            'manual_series',
            'member_id',
            'banks',
            'quick_add',
            'is_transfer',
            'transfer_old_id',
            'transfer_source_type',
            'service_code',
            'is_draft',
            'existing_docs',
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
        ], $this->healthInsuranceFields()));
        $user = auth()->user();


        // 🔥 NAYA: created_by को लॉगिन करने वाले की ID से सेव करें
        $data['created_by'] = $user->id;
        $data['created_by_type'] = get_class($user);

        // 🔥 FIX: SMART MANUAL SERIES DETECTION 🔥
        // Agar user ne 'Member ID' me khud se 001 type kiya hai, toh usey pakad lo
        $manualSeries = $request->manual_series;
        if (empty($manualSeries) && !empty($request->member_id)) {
            $parts = explode('/', $request->member_id);
            $lastPart = end($parts);
            if (is_numeric($lastPart) && (int)$lastPart >= 1 && (int)$lastPart <= 7) {
                $manualSeries = (int)$lastPart;
            }
        }

        if ($isDraft) {
            $data['status'] = 'draft';
        } else {
            $livePerms = self::getLiveActivePermissions($user);
            $hasDirectAdd = in_array("member_add_direct", $livePerms) || $this->hasFullScope($user);
            $data['status'] = $hasDirectAdd ? 'active' : 'pending';
        }

        $branch = null;
        $companyCode = 'CMP';

        if (!$isHO) {
            $branch = Branch::with('company')->findOrFail($request->branch_id);
            $data['branch_id'] = $branch->id;
            $data['company_id'] = $branch->company_id;
            $companyCode = $branch->company ? $branch->company->company_code : 'CMP';
        } else {
            $data['branch_id'] = null;
            $company = \App\Models\Company::find($request->company_id);
            $companyCode = $company ? $company->company_code : 'CMP';
        }

        // Dynamic Default Sponsor (CompanyCode-M/001)
        $defaultSponsorId = "{$companyCode}-M/001";

        if (!$this->hasFullScope($user)) {
            if (!$isHO && $branch->id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
            $data['sponsor_id'] = $user->member_id;
            $data['sponsor_name'] = $user->name;
        } else {
            if (empty($request->sponsor_id) || strtoupper($request->sponsor_name) === 'SYSTEM ROOT') {
                // 🔥 FIX: 001, 002 aur 003 teeno ko System Root banaya gaya hai
                if ($manualSeries >= 1 && $manualSeries <= 3) {
                    $seqStr = str_pad($manualSeries, 3, '0', STR_PAD_LEFT);
                    $data['sponsor_id'] = "{$companyCode}-M/{$seqStr}";
                    $data['sponsor_name'] = 'System Root';
                } else {
                    // Agar 004+ entry ho rahi hai aur sponsor nahi hai, to by default 001 ko sponsor manega
                    $defaultSponsorId = "{$companyCode}-M/001";
                    $sponsor = Member::where('member_id', $defaultSponsorId)->first();
                    $data['sponsor_id'] = $defaultSponsorId;
                    $data['sponsor_name'] = $sponsor ? $sponsor->member_name : 'System Root';
                }
            } else {
                $sponsor = Member::where('member_id', $request->sponsor_id)->first();
                if ($sponsor) {
                    $data['sponsor_id'] = $sponsor->member_id;
                    $data['sponsor_name'] = $sponsor->member_name;
                } else {
                    $data['sponsor_id'] = $request->sponsor_id;
                    $data['sponsor_name'] = 'Unknown';
                }
            }
        }

        $designationObj = \App\Models\Designation::where('designation_name', $request->designation)->first();
        $data['designation_id'] = $designationObj ? $designationObj->id : null;
        $desigCode = $designationObj ? strtoupper($designationObj->designation_code) : 'MB';

        $data['mem_status'] = $request->mem_status ?? 'On Board';
        $data['grade'] = $request->grade ?? null;

        // 🔥 NAYA: Add default Weekly Off and Marital status check
        $data['weekly_off_day'] = 'Tuesday';
        if ($request->marital_status !== 'Married') {
            $data['date_of_anniversary'] = null;
            $data['spouse_name'] = null;
        }

        $firstName = explode(' ', $request->member_name)[0];
        $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
        $aadharPart = substr(preg_replace('/\D/', '', $request->aadhar_number ?? '0000'), -4);
        $data['password'] = $namePart . '@' . str_pad($aadharPart, 4, '0', STR_PAD_LEFT);

        $fileFields = [
            'aadharcard',
            'pancard',
            'bankpassbook',
            'drivinglicense',
            'passport',
            'passport_photo',
            'sign',
            'tenthmarksheet',
            'twelvethmarksheet',
            'graduationcertificate',
            'pgcertificate',
            'otherdoc',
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
            'nom_otherdoc'
        ];
        $converter = new MediaConverterService();
        $convertibleExtensions = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'mp4', 'mov', 'avi', 'mkv', 'webm'];

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = strtolower($file->getClientOriginalExtension());

                if (in_array($extension, $convertibleExtensions)) {
                    $media = $converter->uploadAndConvert($file);
                    if ($media && !empty($media->file_path)) {
                        $data[$field] = $media->file_path;
                    } else {
                        $filename = time() . '_' . uniqid() . '.' . $extension;
                        $file->move(public_path('uploads/members'), $filename);
                        $data[$field] = 'uploads/members/' . $filename;
                    }
                } else {
                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $file->move(public_path('uploads/members'), $filename);
                    $data[$field] = 'uploads/members/' . $filename;
                }
            }
        }

        // store() aur update() dono methods me is line ko update karein:


        // 1. Communication Address Build
        $commFields = [
            'Ward No/House No' => $request->comm_ward_no,
            'Mohalla/Village' => $request->comm_mohalla,
            'Panchayat' => $request->comm_panchayat,
            'Post Office' => $request->comm_po,
            'Police Station' => $request->comm_ps,
            'Block/Circle' => $request->comm_block,
            'District' => $request->comm_district,
            'State' => $request->comm_state,
            'Pincode' => $request->comm_pincode,
            'Landmark' => $request->comm_landmark,
        ];
        $commArr = [];
        foreach ($commFields as $label => $val) {
            $cleanVal = trim((string) $val);
            $commArr[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
        }
        $data['communication_address'] = implode(', ', $commArr);

        // 2. Correspondence Address Build
        $corrFields = [
            'Ward No/House No' => $request->corr_ward_no,
            'Mohalla/Village' => $request->corr_mohalla,
            'Panchayat' => $request->corr_panchayat,
            'Post Office' => $request->corr_po,
            'Police Station' => $request->corr_ps,
            'Block/Circle' => $request->corr_block,
            'District' => $request->corr_district,
            'State' => $request->corr_state,
            'Pincode' => $request->corr_pincode,
            'Landmark' => $request->corr_landmark,
        ];
        $corrArr = [];
        foreach ($corrFields as $label => $val) {
            $cleanVal = trim((string) $val);
            $corrArr[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
        }
        $data['correspondence_address'] = implode(', ', $corrArr);

        // 3. Nominee Communication & Correspondence Address (JSON)
        $data['nominee_address_json'] = [
            'communication_address' => [
                'Ward No/House No'          => trim((string) $request->nom_comm_ward_no),
                'Mohalla/Village'  => trim((string) $request->nom_comm_mohalla),
                'Panchayat' => trim((string) $request->nom_comm_panchayat),
                'Post Office'               => trim((string) $request->nom_comm_po),
                'Police Station'               => trim((string) $request->nom_comm_ps),
                'Block/Circle'            => trim((string) $request->nom_comm_block),
                'District'         => trim((string) $request->nom_comm_district),
                'State'            => trim((string) $request->nom_comm_state),
                'Pincode'          => trim((string) $request->nom_comm_pincode),
                'Landmark'         => trim((string) $request->nom_comm_landmark),
            ],
            'correspondence_address' => [
                'Ward No/House No'          => trim((string) $request->nom_corr_ward_no),
                'Mohalla/Village'  => trim((string) $request->nom_corr_mohalla),
                'Panchayat' => trim((string) $request->nom_corr_panchayat),
                'Post Office'               => trim((string) $request->nom_corr_po),
                'Police Station'               => trim((string) $request->nom_corr_ps),
                'Block/Circle'            => trim((string) $request->nom_corr_block),
                'District'         => trim((string) $request->nom_corr_district),
                'State'            => trim((string) $request->nom_corr_state),
                'Pincode'          => trim((string) $request->nom_corr_pincode),
                'Landmark'         => trim((string) $request->nom_corr_landmark),
            ],
        ];

        DB::beginTransaction();
        try {
            // 🔥 NAYA: Company Row par Lock lagana (FIFO/Mutex)
            // Isse jab tak ek transaction complete nahi hoga, dusra branch wait karega.
            $lockedCompany = \App\Models\Company::where('id', $data['company_id'])->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // ========================================== 
            // 1. MEMBER ID GENERATION (Strictly Locked)
            // ==========================================
            // 🔥 NAYA: 1 se 6 tak manual series allow karenge
            if ($manualSeries >= 1 && $manualSeries <= 6) {
                // Zone A (Manual 001-006) ke liye frontend se aayi ID use karein
                $data['member_id'] = $request->member_id;
            } else {
                // Zone B (007+) ke liye naya Auto-Increment sequence nikalein

                $maxMemSeq = 6; // 🔥 NAYA FIX: Isko 6 par set kar diya, taaki lowest auto-id 007 bane

                $allMembers = Member::where('company_id', $data['company_id'])->get();
                foreach ($allMembers as $m) {
                    $parts = explode('/', $m->member_id);
                    $seqPart = end($parts);
                    if (is_numeric($seqPart)) {
                        $seq = (int)$seqPart;
                        if ($seq > $maxMemSeq) {
                            $maxMemSeq = $seq; // Agar 7 ya usse badi id hogi, tabhi update hoga
                        }
                    }
                }
                // Agar loop me 6 se bada koi nahi mila, to (6+1 = 7) yaani 007 generate hoga
                $nextMemSeq = str_pad($maxMemSeq + 1, 3, '0', STR_PAD_LEFT);
                $data['member_id'] = "{$companyCode}-M/{$nextMemSeq}";
            }

            // Member Record Create karein (Ab Duplicate ID nahi banegi)
            $member = Member::create($data);

            if ($request->filled('grade')) {
                $member->syncRoles([$request->grade]);
            }
            $finalMemberId = $member->member_id;

            // ==========================================
            // 2. SERVICE ID GENERATION (Strictly Locked & Transfer Handled)
            // ==========================================
            $oldServiceId = null;

            // Agar entry Transfer hoke aayi hai
            if ($request->is_transfer == '1' && $request->filled('transfer_old_id') && $request->filled('transfer_source_type')) {
                if ($request->transfer_source_type === 'employee') {
                    $oldRecord = \App\Models\Employee::find($request->transfer_old_id);
                    // Optionally update old record status
                    if ($oldRecord) {
                        $oldRecord->update(['emp_status' => 'transferred', 'transferred_to_company' => $data['company_id']]);
                    }
                } else {
                    $oldRecord = \App\Models\Member::find($request->transfer_old_id);
                    if ($oldRecord) {
                        $oldRecord->update(['mem_status' => 'Transferred']);
                    }
                }

                // Purani Service ID fetch kar lo
                if ($oldRecord && !empty($oldRecord->service_id)) {
                    $oldServiceId = $oldRecord->service_id;
                }
            }

            // Agar Transfer thi aur purani ID mil gayi, to wahi use karo. 
            // Varna fresh banegi.
            if (!empty($oldServiceId)) {
                $svcCode = $oldServiceId;
            } else {
                $maxSvcSeq = 0;
                $allSvcRecords = MemberServiceRecord::where('company_code', $companyCode)->get();
                foreach ($allSvcRecords as $record) {
                    $parts = explode('/', $record->service_code);
                    $lastPart = end($parts);
                    $seqStr = explode('-', $lastPart)[0];
                    if (is_numeric($seqStr)) {
                        $seq = (int)$seqStr;
                        if ($seq > $maxSvcSeq) {
                            $maxSvcSeq = $seq;
                        }
                    }
                }
                $nextSvcSeq = str_pad($maxSvcSeq + 1, 3, '0', STR_PAD_LEFT);
                $svcCode = "{$companyCode}-M/SVC/{$nextSvcSeq}";
            }

            // Update member's service_id
            $member->service_id = $svcCode;
            $member->save();

            // Service Record Table Entry
            MemberServiceRecord::create([
                'service_code' => $svcCode, // Carry forward hui ID yahan aayegi
                'member_id_ref' => $member->id,
                'company_code' => $companyCode,
                'action_type' => !empty($oldServiceId) ? 'Transfer/Onboarding' : 'Onboarding',
                'action_date' => $member->doj,
                'action_details' => ['designation' => $member->designation, 'branch_id' => $member->branch_id],
                'remarks' => !empty($oldServiceId) ? 'Associate Transferred to new Company' : 'Initial Onboarding / Associate Added'
            ]);
            // ==========================================

            // ==========================================
            // 3. BANK DETAILS SAVING
            // ==========================================
            $banks = $request->banks ?? [];
            foreach ($banks as $b) {
                if (!empty($b['account_no'])) {
                    \Illuminate\Support\Facades\DB::table('tbl_bank_details')->insert([
                        'member_id' => $member->member_id,
                        'account_name'  => $b['account_name'] ?? null,
                        'account_no'    => $b['account_no'] ?? null,
                        'account_type'  => $b['account_type'] ?? null,
                        'bank_name'     => $b['bank_name'] ?? null,
                        'branch'        => $b['branch'] ?? null,
                        'ifsc_code'     => $b['ifsc_code'] ?? null,
                    ]);
                }
            }

            $this->saveMemberHealthInsurance($member, $request);


            // Transaction Commit (Lock Release ho jayega)
            DB::commit();
            return response()->json(['status' => 'success', 'id' => $member->id, 'member_id' => $finalMemberId, 'message' => "Member saved! ID: {$finalMemberId}"]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function assignAndRearrangeId($newMember, $branch, $desigCode, $manualSeries = null)
    {
        $companyId = $newMember->company_id;
        $company = \App\Models\Company::find($companyId);
        $companyPrefix = $company ? $company->company_code : 'CMP';

        $isZoneA = ($manualSeries !== null && (int)$manualSeries >= 1 && (int)$manualSeries <= 7);

        // 🔥 UPDATE 1: Zone A (001-007) ke liye No Shuffling. Direct Assignment.
        if ($isZoneA) {
            $seqStr = str_pad($manualSeries, 3, '0', STR_PAD_LEFT);
            $generatedId = "{$companyPrefix}-M/{$seqStr}";

            // Check agar ye manual ID pehle se kisi aur ke paas toh nahi
            $exists = Member::where('company_id', $companyId)->where('member_id', $generatedId)->where('id', '!=', $newMember->id)->exists();
            if ($exists) {
                throw new \Exception("Ye Manual Series ({$generatedId}) is company mein pehle se kisi aur ko assigned hai.");
            }

            $newMember->member_id = $generatedId;
            $newMember->save();
            return $generatedId;
        }

        // Zone B Logic (008+): Yahan Shuffling hogi
        $allCompanyMembers = Member::where('company_id', $companyId)->where('id', '!=', $newMember->id)->get();

        $zoneBMembers = collect([]);
        foreach ($allCompanyMembers as $m) {
            if (str_starts_with($m->member_id, 'TEMP')) continue;
            $parts = explode('/', $m->member_id);
            $seqPart = end($parts);
            if (is_numeric($seqPart)) {
                $seq = (int)$seqPart;
                if ($seq >= 8) {
                    $zoneBMembers->push($m);
                }
            }
        }

        $zoneBMembers->push($newMember);
        $sortedMembers = $zoneBMembers->sortBy(function ($m) {
            return Carbon::parse($m->doj)->timestamp . '_' . $m->id;
        })->values();

        $startSeq = 8;

        // Two-Pass Trick
        foreach ($sortedMembers as $m) {
            $m->member_id = 'REARRANGE-' . uniqid() . '-' . $m->id;
            $m->save();
        }

        $finalIdForNewMember = '';
        foreach ($sortedMembers as $index => $m) {
            $newSeq = $startSeq + $index;
            $seqStr = str_pad($newSeq, 3, '0', STR_PAD_LEFT);
            $generatedId = "{$companyPrefix}-M/{$seqStr}";

            $m->member_id = $generatedId;
            $m->save();

            if ($m->id == $newMember->id) {
                $finalIdForNewMember = $generatedId;
            }
        }

        return $finalIdForNewMember;
    }


    public function show($id)
    {
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasMemberAdminPower($context);

        if (!$isAdminPower && !$this->checkPermission('view') && !$this->checkPermission('edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $query = $isAdminPower ? Member::withTrashed() : Member::query();
        $member = $query->with(['company', 'branch.company', 'department', 'healthInsurance'])->findOrFail($id);

        $user = auth()->user();

        if (!$isAdminPower && $user) {
            if ($context && $context->is_member) {
                $myId = $user->member_id ?? $context->profile_id;
                if ($member->sponsor_id !== $myId && $member->member_id !== $myId) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
                }
            } elseif ($context && $context->is_employee) {
                $isOwn = ((string) $member->created_by === (string) $user->id)
                    && (empty($member->created_by_type) || $member->created_by_type === get_class($user));
                if (!$isOwn) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
                }
            }
        }

        $member->banks = DB::table('tbl_bank_details')
            ->where('member_id', $member->member_id)
            ->get();

        // Service Record History (Admin & Privileged ke liye)
        if ($isAdminPower) {
            $svcQuery = MemberServiceRecord::query();
            if (!empty($member->service_id)) {
                $svcQuery->where(function ($q) use ($member) {
                    $q->where('service_code', $member->service_id)
                        ->orWhere('member_id_ref', $member->id);
                });
            } else {
                $svcQuery->where('member_id_ref', $member->id);
            }

            $records = $svcQuery->orderBy('id', 'desc')->get();
            $branchIds = $records->map(fn($r) => is_array($r->action_details) ? ($r->action_details['branch_id'] ?? null) : null)->filter()->unique()->values();
            $branchMap = $branchIds->isNotEmpty() ? Branch::whereIn('id', $branchIds)->pluck('branch_name', 'id') : collect();
            $companyMap = \App\Models\Company::pluck('company_name', 'company_code');

            $records->transform(function ($r) use ($branchMap, $companyMap) {
                $details = is_array($r->action_details) ? $r->action_details : (json_decode((string) $r->action_details, true) ?: []);
                $bId = $details['branch_id'] ?? null;
                $r->branch_name = $bId ? ($branchMap[$bId] ?? 'Branch #' . $bId) : 'Head Office';
                $r->company_name = $companyMap[$r->company_code] ?? ($r->company_code ?: 'N/A');
                $r->designation_label = $details['new_designation'] ?? $details['designation'] ?? 'N/A';
                return $r;
            });

            $member->service_history_data = $records;
        }

        // Pending Case Masking (Admin & Privileged ke alawa kisi ko nahi dikhega)
        if ($member->status === 'pending' && !$isAdminPower) {
            $member->member_id  = 'XXXXX';
            $member->service_id = 'XXXXX';
            $member->password   = 'XXXXX';
        }

        return response()->json(['status' => 'success', 'data' => $member]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nom_signature_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nom_signature_photo.image' => 'Nominee signature sirf image format me hona chahiye.',
            'nom_signature_photo.max'   => 'Nominee signature maximum 2 MB tak allow hai.',
        ]);
        if (!$this->checkPermission('edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $member = Member::findOrFail($id);
        $user = auth()->user();
        $branchIdRaw = (string) $request->branch_id;
        $isHO = empty($branchIdRaw) || $branchIdRaw === 'null' || str_starts_with($branchIdRaw, 'HO_');
        $branch = null;

        // 1. service_code को except में डाल दें
        $isDraft = filter_var($request->input('is_draft', false), FILTER_VALIDATE_BOOLEAN);

        $data = $request->except(array_merge([
            '_token',
            '_method',
            'manual_series',
            'member_id',
            'banks',
            'is_transfer',
            'transfer_old_id',
            'transfer_source_type',
            'service_code',
            'is_draft',
            'existing_docs',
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
        ], $this->healthInsuranceFields()));

        if (!$isDraft) {
            $updateRules = [
                'aadhar_number'       => 'required|digits:12',
                'member_name'         => 'required',
                'father_name'         => 'required',
                'designation'         => 'required',
                'grade'               => 'required',
                'gender'              => 'required',
                'marital_status'      => 'required',
                'dob'                 => 'required|date',
                'doj'                 => 'required|date',
                'mobile'              => 'required|digits:10',
                'alternate_mobile'    => 'required|digits:10',
                'comm_mohalla'        => 'required',
                'comm_district'       => 'required',
                'comm_state'          => 'required',
                'comm_pincode'        => 'required|digits:6',
                'banks'               => 'required|array|min:1',
                'banks.*.account_name' => 'required',
                'banks.*.account_no'  => 'required',
                'banks.*.account_type' => 'required',
                'banks.*.bank_name'   => 'required',
                'banks.*.branch'      => 'required',
                'banks.*.ifsc_code'   => 'required',
                'nominee_name'        => 'required',
                'nominee_father_name' => 'required',
                'nominee_mobile'      => 'required|digits:10',
                'nominee_aadhar'      => 'required|digits:12',
                'comm_ward_no'        => 'required',
                'comm_mohalla'        => 'required',
                'comm_panchayat'      => 'required',
                'comm_po'             => 'required',
                'comm_ps'             => 'required',
                'comm_block'          => 'required',
                'comm_district'       => 'required',
                'comm_state'          => 'required',
                'comm_pincode'        => 'required|digits:6',
                'comm_landmark'       => 'required',
                'corr_ward_no'        => 'required',
                'corr_mohalla'        => 'required',
                'corr_panchayat'      => 'required',
                'corr_po'             => 'required',
                'corr_ps'             => 'required',
                'corr_block'          => 'required',
                'corr_district'       => 'required',
                'corr_state'          => 'required',
                'corr_pincode'        => 'required|digits:6',
                'corr_landmark'       => 'required',
                'nom_comm_ward_no'    => 'required',
                'nom_comm_mohalla'    => 'required',
                'nom_comm_panchayat'  => 'required',
                'nom_comm_po'         => 'required',
                'nom_comm_ps'         => 'required',
                'nom_comm_block'      => 'required',
                'nom_comm_district'   => 'required',
                'nom_comm_state'      => 'required',
                'nom_comm_pincode'    => 'required|digits:6',
                'nom_comm_landmark'   => 'required',
                'nom_corr_ward_no'    => 'required',
                'nom_corr_mohalla'    => 'required',
                'nom_corr_panchayat'  => 'required',
                'nom_corr_po'         => 'required',
                'nom_corr_ps'         => 'required',
                'nom_corr_block'      => 'required',
                'nom_corr_district'   => 'required',
                'nom_corr_state'      => 'required',
                'nom_corr_pincode'    => 'required|digits:6',
                'nom_corr_landmark'   => 'required',
            ];
            $request->validate($updateRules);
        }

        // 2. अब service_code की वैल्यू को service_id में डाल दें
        if ($request->filled('service_code')) {
            $data['service_id'] = $request->service_code;
        }

        // Agar record abhi tak 'draft' tha aur user ne ab Final Submit (is_draft = false) kiya hai,
        // tabhi ise Approver ko 'pending' ya Direct Add wale ko 'active' dikhayein
        if ($isDraft) {
            if ($member->status === 'draft') {
                $data['status'] = 'draft';
            }
        } else {
            if ($member->status === 'draft') {
                $livePerms = self::getLiveActivePermissions($user);
                $hasDirectAdd = in_array("member_add_direct", $livePerms) || $this->hasFullScope($user);
                $data['status'] = $hasDirectAdd ? 'active' : 'pending';
            }
        }
        // 🔥 NAYA: Unmarried hone par clear data
        if ($request->marital_status !== 'Married') {
            $data['date_of_anniversary'] = null;
            $data['spouse_name'] = null;
        }

        if (!$isHO) {
            $request->validate(['branch_id' => 'required|exists:branches,id']);
            $branch = Branch::with('company')->findOrFail($request->branch_id);
            $data['branch_id'] = $branch->id;
            $data['company_id'] = $branch->company_id;
        } else {
            $data['branch_id'] = null;
        }

        if (!$this->hasFullScope($user)) {
            unset($data['sponsor_id']);
            unset($data['sponsor_name']);
        } else {
            if (empty($request->sponsor_id) || $request->sponsor_name === 'SYSTEM ROOT') {
                $data['sponsor_id'] = 'ABDPL-M/001';
                $data['sponsor_name'] = 'Amitabh Kumar';
            } else {
                $sponsor = Member::where('member_id', $request->sponsor_id)->first();
                if ($sponsor) {
                    $data['sponsor_id'] = $sponsor->member_id;
                    $data['sponsor_name'] = $sponsor->member_name;
                } else {
                    $data['sponsor_id'] = 'ABDPL-M/001';
                    $data['sponsor_name'] = 'Amitabh Kumar';
                }
            }
        }

        $designationObj = \App\Models\Designation::where('designation_name', $request->designation)->first();
        if ($designationObj) $data['designation_id'] = $designationObj->id;

        // 🔥 PLAIN TEXT SAVING (Hash hata diya)
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $fileFields = [
            'aadharcard',
            'pancard',
            'bankpassbook',
            'drivinglicense',
            'passport',
            'passport_photo',
            'sign',
            'tenthmarksheet',
            'twelvethmarksheet',
            'graduationcertificate',
            'pgcertificate',
            'otherdoc',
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
            'nom_otherdoc'
        ];
        $converter = new MediaConverterService();
        $convertibleExtensions = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'mp4', 'mov', 'avi', 'mkv', 'webm'];

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {

                // 🔥 NAYA: Purani file ko server se delete karein agar wo exist karti hai
                if (!empty($member->$field) && \Illuminate\Support\Facades\File::exists(public_path($member->$field))) {
                    \Illuminate\Support\Facades\File::delete(public_path($member->$field));
                }

                $file = $request->file($field);
                $extension = strtolower($file->getClientOriginalExtension());

                if (in_array($extension, $convertibleExtensions)) {
                    $media = $converter->uploadAndConvert($file);
                    if ($media && !empty($media->file_path)) {
                        $data[$field] = $media->file_path;
                    } else {
                        $filename = time() . '_' . uniqid() . '.' . $extension;
                        $file->move(public_path('uploads/members'), $filename);
                        $data[$field] = 'uploads/members/' . $filename;
                    }
                } else {
                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $file->move(public_path('uploads/members'), $filename);
                    $data[$field] = 'uploads/members/' . $filename;
                }
            }
        }



        // 1. Communication Address Build
        $commFields = [
            'Ward No/House No' => $request->comm_ward_no,
            'Mohalla/Village' => $request->comm_mohalla,
            'Panchayat' => $request->comm_panchayat,
            'Post Office' => $request->comm_po,
            'Police Station' => $request->comm_ps,
            'Block/Circle' => $request->comm_block,
            'District' => $request->comm_district,
            'State' => $request->comm_state,
            'Pincode' => $request->comm_pincode,
            'Landmark' => $request->comm_landmark,
        ];
        $commArr = [];
        foreach ($commFields as $label => $val) {
            $cleanVal = trim((string) $val);
            $commArr[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
        }
        $data['communication_address'] = implode(', ', $commArr);

        // 2. Correspondence Address Build
        $corrFields = [
            'Ward No/House No' => $request->corr_ward_no,
            'Mohalla/Village' => $request->corr_mohalla,
            'Panchayat' => $request->corr_panchayat,
            'Post Office' => $request->corr_po,
            'Police Station' => $request->corr_ps,
            'Block/Circle' => $request->corr_block,
            'District' => $request->corr_district,
            'State' => $request->corr_state,
            'Pincode' => $request->corr_pincode,
            'Landmark' => $request->corr_landmark,
        ];
        $corrArr = [];
        foreach ($corrFields as $label => $val) {
            $cleanVal = trim((string) $val);
            $corrArr[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
        }
        $data['correspondence_address'] = implode(', ', $corrArr);

        // 3. Nominee Communication & Correspondence Address (JSON)
        $data['nominee_address_json'] = [
            'communication_address' => [
                'Ward No/House No'          => trim((string) $request->nom_comm_ward_no),
                'Mohalla/Village'  => trim((string) $request->nom_comm_mohalla),
                'Panchayat' => trim((string) $request->nom_comm_panchayat),
                'Post Office'               => trim((string) $request->nom_comm_po),
                'Police Station'               => trim((string) $request->nom_comm_ps),
                'Block/Circle'            => trim((string) $request->nom_comm_block),
                'District'         => trim((string) $request->nom_comm_district),
                'State'            => trim((string) $request->nom_comm_state),
                'Pincode'          => trim((string) $request->nom_comm_pincode),
                'Landmark'         => trim((string) $request->nom_comm_landmark),
            ],
            'correspondence_address' => [
                'Ward No/House No'          => trim((string) $request->nom_corr_ward_no),
                'Mohalla/Village'  => trim((string) $request->nom_corr_mohalla),
                'Panchayat' => trim((string) $request->nom_corr_panchayat),
                'Post Office'               => trim((string) $request->nom_corr_po),
                'Police Station'               => trim((string) $request->nom_corr_ps),
                'Block/Circle'          => trim((string) $request->nom_corr_block),
                'District'         => trim((string) $request->nom_corr_district),
                'State'            => trim((string) $request->nom_corr_state),
                'Pincode'          => trim((string) $request->nom_corr_pincode),
                'Landmark'         => trim((string) $request->nom_corr_landmark),
            ],
        ];

        DB::beginTransaction();
        try {
            $oldDesignation = $member->designation;
            $oldStatus = $member->mem_status;

            // 🔥 NAYA: Update ke time bhi Company Row ko Lock karo 
            $companyIdForLock = $data['company_id'] ?? $member->company_id;
            $lockedCompany = \App\Models\Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'CMP';

            // ==========================================
            // 1. SERVICE ID BACKFILL (Strictly Locked)
            // ==========================================
            if (empty($member->service_id)) {
                $maxSvcSeq = 0;
                $allSvcRecords = MemberServiceRecord::where('company_code', $companyCode)->get();
                foreach ($allSvcRecords as $record) {
                    $parts = explode('/', $record->service_code);
                    $lastPart = end($parts);
                    $seqStr = explode('-', $lastPart)[0];
                    if (is_numeric($seqStr)) {
                        $seq = (int)$seqStr;
                        if ($seq > $maxSvcSeq) {
                            $maxSvcSeq = $seq;
                        }
                    }
                }

                $nextSvcSeq = str_pad($maxSvcSeq + 1, 3, '0', STR_PAD_LEFT);
                $newServiceId = "{$companyCode}-M/SVC/{$nextSvcSeq}";

                $data['service_id'] = $newServiceId;

                MemberServiceRecord::create([
                    'service_code' => $newServiceId,
                    'member_id_ref' => $member->id,
                    'company_code' => $companyCode,
                    'action_type' => 'Onboarding (Backfilled)',
                    'action_date' => $data['doj'] ?? $member->doj ?? date('Y-m-d'),
                    'action_details' => [
                        'designation' => $request->designation ?? $oldDesignation,
                        'branch_id' => $data['branch_id'] ?? $member->branch_id
                    ],
                    'remarks' => 'Initial Service ID backfilled via Profile Update'
                ]);
            }

            // Update the actual member data
            $member->update($data);

            if ($request->filled('grade')) {
                $member->syncRoles([$request->grade]);
            }

            // ==========================================
            // 2. MODIFICATION SERVICE RECORD (Strictly Locked)
            // ==========================================
            if ($oldDesignation != $request->designation || $oldStatus != $request->mem_status) {

                $maxSvcSeq2 = 0;
                $allSvcRecords2 = MemberServiceRecord::where('company_code', $companyCode)->get();
                foreach ($allSvcRecords2 as $record2) {
                    $parts = explode('/', $record2->service_code);
                    $lastPart = end($parts);
                    $seqStr = explode('-', $lastPart)[0];
                    if (is_numeric($seqStr)) {
                        $seq = (int)$seqStr;
                        if ($seq > $maxSvcSeq2) {
                            $maxSvcSeq2 = $seq;
                        }
                    }
                }

                $nextSvcSeq2 = str_pad($maxSvcSeq2 + 1, 3, '0', STR_PAD_LEFT);
                $svcCode2 = "{$companyCode}-M/SVC/{$nextSvcSeq2}-" . substr(uniqid(), -4);

                MemberServiceRecord::create([
                    'service_code' => $svcCode2,
                    'member_id_ref' => $member->id,
                    'company_code' => $companyCode,
                    'action_type' => 'Update/Modification',
                    'action_date' => date('Y-m-d'),
                    'action_details' => [
                        'old_designation' => $oldDesignation,
                        'new_designation' => $request->designation,
                        'old_status' => $oldStatus,
                        'new_status' => $request->mem_status
                    ],
                    'remarks' => 'Profile Updated via Admin'
                ]);
            }

            // ==========================================
            // 3. BANK DETAILS UPDATE
            // ==========================================
            $banks = $request->banks ?? [];
            \Illuminate\Support\Facades\DB::table('tbl_bank_details')->where('member_id', $member->member_id)->delete();

            foreach ($banks as $b) {
                if (!empty($b['account_no'])) {
                    \Illuminate\Support\Facades\DB::table('tbl_bank_details')->insert([
                        'member_id' => $member->member_id,
                        'account_name'  => $b['account_name'] ?? null,
                        'account_no'    => $b['account_no'] ?? null,
                        'account_type'  => $b['account_type'] ?? null,
                        'bank_name'     => $b['bank_name'] ?? null,
                        'branch'        => $b['branch'] ?? null,
                        'ifsc_code'     => $b['ifsc_code'] ?? null,
                    ]);
                }
            }

                        $this->saveMemberHealthInsurance($member, $request);


            // Transaction Commit (Lock Release ho jayega)
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Member updated successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    public function destroy($id)
    {
        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $member = Member::findOrFail($id);
        $user = auth()->user();

        if (!$this->hasFullScope($user)) {
            if ($member->branch_id != $user->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        $deletedBy = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
        $member->deleted_by = $deletedBy;
        $member->save();
        $member->delete(); // Soft delete

        return response()->json(['status' => 'success', 'message' => 'Member moved to trash!']);
    }

    public function getNextId(Request $request)
    {
        $companyId = $request->company_id;
        if (!$companyId) return response()->json(['next_id' => '']);

        $company = \App\Models\Company::find($companyId);
        $compCode = $company ? $company->company_code : 'CMP';

        $members = Member::where('company_id', $companyId)->get();

        $maxSeq = 6; // 🔥 NAYA FIX: Ab directly 6 se start karenge (1-6 skip karne ke liye)

        foreach ($members as $m) {
            $parts = explode('/', $m->member_id);
            $seqPart = end($parts);
            if (is_numeric($seqPart)) {
                $seq = (int)$seqPart;
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = str_pad($maxSeq + 1, 3, '0', STR_PAD_LEFT);
        return response()->json(['next_id' => "{$compCode}-M/{$nextSeq}"]);
    }

    public function bulkDelete(Request $request)
    {
        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $ids = $request->ids;
        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No members selected!'], 400);

        $user = auth()->user();
        $deletedBy = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;

        DB::beginTransaction();
        try {
            $query = Member::whereIn('id', $ids);

            if (!$this->hasFullScope($user)) {
                $query->where('branch_id', $user->branch_id);
            }

            $membersToDelete = $query->get();
            foreach ($membersToDelete as $m) {
                $m->deleted_by = $deletedBy;
                $m->save();
                $m->delete(); // Soft delete
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected members deleted (soft delete) successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to delete members: ' . $e->getMessage()], 500);
        }
    }

    public function bulkDeletePermanent(Request $request)
    {
        $context = $this->getGlobalContext();
        $isAdmin = $context && (
            $context->is_god ||
            $this->hasModuleAdminPower($context, 'member') ||
            $this->hasModuleAdminPower($context, 'members')
        );

        if (!$isAdmin) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete.'], 403);
        }

        $ids = $request->ids;
        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No members selected!'], 400);

        DB::beginTransaction();
        try {
                        $members = Member::withTrashed()->whereIn('id', $ids)->get();
            foreach ($members as $m) {
                DB::table('tbl_bank_details')->where('member_id', $m->member_id)->delete();
                MemberServiceRecord::where('member_id_ref', $m->id)->delete();
                MemberHealthInsurance::where('member_id_ref', $m->id)->delete();
                $m->forceDelete();
            }


            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected members permanently deleted!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Permanent delete failed: ' . $e->getMessage()], 500);
        }
    }

    public function restore($id)
    {
        $context = $this->getGlobalContext();
        $isAdmin = $context && (
            $context->is_god ||
            $this->hasModuleAdminPower($context, 'member') ||
            $this->hasModuleAdminPower($context, 'members')
        );

        if (!$isAdmin) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can restore.'], 403);
        }

        $member = Member::withTrashed()->findOrFail($id);
        $member->deleted_by = null;
        $member->save();
        $member->restore();

        return response()->json(['status' => 'success', 'message' => 'Member restored successfully!']);
    }

    public function getAvailableDesignations(Request $request)
    {
        $sponsorId = $request->sponsor_id;
        $departmentId = $request->department_id;
        $editingMemberId = $request->member_id;

        if (!$departmentId) return response()->json(['status' => 'success', 'data' => []]);

        $query = \App\Models\Designation::where('department_id', $departmentId)
            ->where('status', 'active');

        if (\App\Models\Member::count() == 0) {
            return response()->json(['status' => 'success', 'data' => $query->get()]);
        }

        // Agar edit hone wala member 001 se 004 hai, toh sab dikhao
        if ($editingMemberId) {
            $parts = explode('/', $editingMemberId);
            $seq = (int) end($parts);
            if ($seq >= 1 && $seq <= 4) {
                return response()->json(['status' => 'success', 'data' => $query->orderBy('position', 'asc')->get()]);
            }
        }

        // 🔥 YAHAN SE ROOT SPONSOR WALA BYPASS HATA DIYA GAYA HAI 🔥

        // Agar sponsor blank hai ya SYSTEM ROOT hai tabhi sab dikhega
        if (!$sponsorId || $sponsorId === 'SYSTEM ROOT' || str_starts_with($sponsorId, 'TEMP')) {
            return response()->json(['status' => 'success', 'data' => $query->orderBy('position', 'asc')->get()]);
        }

        // Normal Hierarchy Logic (Strict Downline)
        $sponsor = \App\Models\Member::where('member_id', $sponsorId)->first();
        if (!$sponsor || !$sponsor->designation_id) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $sponsorDesignation = \App\Models\Designation::find($sponsor->designation_id);
        if (!$sponsorDesignation || !isset($sponsorDesignation->position)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $sponsorPosition = (int) $sponsorDesignation->position;

        // 🔥 STRICT DOWNLINE LOGIC (Same position walo ko rokenge)
        $query->where('position', '<', $sponsorPosition);

        $filteredDesignations = $query->orderBy('position', 'asc')->get();

        return response()->json(['status' => 'success', 'data' => $filteredDesignations]);
    }
    // ====================================================================
    // 🔥 NAYA: APPROVE & REJECT LOGIC 🔥
    // ====================================================================
    public function approve($id)
    {
        if (!$this->checkPermission('appr')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }
        $user = auth()->user();
        $approverId = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;

        $member = Member::findOrFail($id);
        $member->update([
            'status'      => 'active',
            'approved_by' => $approverId,
        ]);
        return response()->json(['status' => 'success', 'message' => 'Member Approved & Activated!']);
    }

    public function reject($id)
    {
        if (!$this->checkPermission('rej')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }
        $member = Member::findOrFail($id);
        $member->update(['status' => 'inactive']); // Rejected entry inactive ho jayegi
        return response()->json(['status' => 'success', 'message' => 'Member Rejected!']);
    }


    public function exportExcel(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $context = $this->getGlobalContext();
        $user = auth()->user();
        $hasAdminPower = $context && (
            $context->is_god ||
            $this->hasModuleAdminPower($context, 'member') ||
            $this->hasModuleAdminPower($context, 'members')
        );

        $query = Member::with(['branch', 'company', 'department', 'designation']);

        // Non-admin Employee sirf apna enter kiya hua data export kar payega
        if (!$hasAdminPower && $user) {
            if ($context && $context->is_director) {
                $query->where('company_id', $user->company_id);
            } elseif ($context && $context->is_member) {
                $memberId = $user->member_id ?? $context->profile_id;
                $query->where('sponsor_id', $memberId);
            } else {
                $query->where('created_by', $user->id);
            }
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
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
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
                        if ($request->filled('designation')) {
                $query->where('designation', $request->designation);
            }

        }

        $members = $query->orderByRaw("CAST(SUBSTRING_INDEX(member_id, '/', -1) AS UNSIGNED) DESC")->get();
        $fileName = 'Members_Export_' . date('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($members) {

            if (ob_get_level() > 0) {
                ob_clean();
            }

            $file = fopen('php://output', 'w');

            // 🔥 NAYA: Yahan Header me 'Sponsor Name' add kiya gaya hai
            fputcsv($file, ['S.No', 'Member ID', 'Name', 'Mobile', 'Sponsor Name', 'Designation', 'Company', 'Branch', 'Status']);

            $count = 1;
            foreach ($members as $member) {

                $designation = is_object($member->designation) ? ($member->designation->designation_name ?? 'N/A') : ($member->designation ?? 'N/A');
                $company = is_object($member->company) ? ($member->company->company_name ?? 'N/A') : 'N/A';
                $branch = is_object($member->branch) ? ($member->branch->branch_name ?? 'HO') : 'HO';
                $status = ucfirst((string)($member->status ?? ''));

                fputcsv($file, [
                    $count++,
                    $member->member_id ?? 'N/A',
                    $member->member_name ?? $member->member_name ?? 'N/A',
                    $member->mobile ?? 'N/A',

                    // 🔥 NAYA: Yahan data me sponsor_name pass kar diya hai
                    $member->sponsor_name ?? 'N/A',

                    $designation,
                    $company,
                    $branch,
                    $status
                ]);
            }
            fclose($file);
        }, $fileName, [
            "Content-type" => "text/csv",
        ]);
    }
    // ==========================================
    // PRINT FUNCTION WITH COMPONENT & WATERMARK
    // ==========================================
    public function printMembers(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $context = $this->getGlobalContext();
        $user = auth()->user();
        $hasAdminPower = $context && (
            $context->is_god ||
            $this->hasModuleAdminPower($context, 'member') ||
            $this->hasModuleAdminPower($context, 'members')
        );

        $query = Member::with(['branch', 'company', 'department', 'designation']);

        // Non-admin Employee sirf apna enter kiya hua data print kar payega
        if (!$hasAdminPower && $user) {
            if ($context && $context->is_director) {
                $query->where('company_id', $user->company_id);
            } elseif ($context && $context->is_member) {
                $memberId = $user->member_id ?? $context->profile_id;
                $query->where('sponsor_id', $memberId);
            } else {
                $query->where('created_by', $user->id);
            }
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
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

                        if ($request->filled('designation')) {
                $query->where('designation', $request->designation);
            }

        }

        $members = $query->orderByRaw("CAST(SUBSTRING_INDEX(member_id, '/', -1) AS UNSIGNED) DESC")->get();

        // Header aur Watermark ke liye Company aur Branch nikalna
        // Default admin company le lenge agar specific filter nahi hai
        $companyId = $request->company_id ?? ($members->first()->company_id ?? 1);
        $branchId = $request->branch_id ?? ($members->first()->branch_id ?? null);

        $company = \App\Models\Company::find($companyId);
        $branch = \App\Models\Branch::find($branchId);

        return view('admin.members.print', compact('members', 'company', 'branch'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        // 1. Password Change Logic (Pure Plain Text)
        if ($request->has('current_password') && $request->has('new_password')) {

            if ($user->password !== $request->current_password) {
                return response()->json(['status' => 'error', 'message' => 'Current password incorrect']);
            }

            $user->password = $request->new_password;
        }

        // 2. Profile Image Upload
        if ($request->hasFile('profile_image')) {
            if ($user->passport_photo && File::exists(public_path($user->passport_photo))) {
                File::delete(public_path($user->passport_photo));
            }

            $converter = new MediaConverterService();
            $media = $converter->uploadAndConvert($request->file('profile_image'));

            if ($media) {
                $user->passport_photo = $media->file_path;
            }
        }

        // 3. Other Details Update
        $user->update($request->only(['mobile', 'address', 'alternate_mobile', 'email']));

        return response()->json(['status' => 'success', 'message' => 'Profile updated successfully']);
    }
    // MemberController.php के अंदर
    public function searchDynamic(Request $request)
    {
        $query = \App\Models\Member::with('company');

        // अगर एम्प्लोयी किसी ख़ास कंपनी का है, तो उसे सिर्फ उसी कंपनी के मेंबर्स दिखें (ऑप्शनल सिक्योरिटी)
        if ($request->has('company_id') && !empty($request->company_id)) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->has('q') && strlen($request->q) >= 3) {
            $searchTerm = $request->q;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('member_name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('member_id', 'LIKE', "%{$searchTerm}%")
                    ->orWhereHas('company', function ($compQuery) use ($searchTerm) {
                        $compQuery->where('company_name', 'LIKE', "%{$searchTerm}%");
                    });
            });
        } else {
            // अगर 3 लेटर से कम है, तो खाली रिस्पांस भेजें
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $members = $query->limit(20)->get();
        return response()->json(['status' => 'success', 'data' => $members]);
    }




    public function searchSponsorDynamic(Request $request)
    {
        $q = trim($request->q);
        // 🔥 NAYA: Request se company aur branch catch karein
        $companyId = $request->company_id;
        $branchId = $request->branch_id;

        $query = \App\Models\Member::where('status', 'active');
        $query->where(function ($sq) use ($q) {
            $sq->where('member_name', 'LIKE', "%{$q}%")
                ->orWhere('member_id', 'LIKE', "%{$q}%");
        });

        // 🔥 NAYA: Selected Company ke sponsors filter karein
        if (!empty($companyId)) {
            $query->where('company_id', $companyId);
        }

        // 🔥 NAYA: Selected Branch ke sponsors filter karein
        if (!empty($branchId)) {
            if (str_starts_with($branchId, 'HO_')) {
                $query->whereNull('branch_id'); // Head Office logic
            } else {
                $query->where('branch_id', $branchId);
            }
        }

        if (!$this->hasFullScope(auth()->user())) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        $members = $query->limit(20)->get(['id', 'member_id', 'member_name', 'designation_id']);
        return response()->json(['status' => 'success', 'data' => $members]);
    }

    public function allTimeIndex(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $isSuperUser = $this->hasMemberAdminPower($context);

        if (!$this->checkPermission('view') && !$isSuperUser) {
            return response()->json([
                "draw" => intval($request->input('draw')),
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => []
            ]);
        }

        $query = $isSuperUser
            ? Member::withTrashed()->with(['company', 'branch.company', 'designation'])
            : Member::with(['company', 'branch.company', 'designation']);


        $canViewDrafts = $isSuperUser || $this->checkPermission('appr');
        if (!$canViewDrafts && $user) {
            $query->where(function ($q) use ($user) {
                $q->where('members.status', '!=', 'draft')
                    ->orWhere(function ($sub) use ($user) {
                        $this->applyCreatorFilter($sub, $user);
                    });
            });
        }

        $this->applyMemberReadScope($query, $context);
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

                if ($request->filled('designation')) {
            $query->where('designation', $request->designation);
        }


        // 🔥 FIX 1: SEARCH LOGIC YAHAN ADD KIYA GAYA HAI 🔥
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('member_name', 'LIKE', "%{$search}%")
                    ->orWhere('member_id', 'LIKE', "%{$search}%")
                    ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Member::count();
        $totalFiltered = $query->count();
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) $query->offset($start)->limit($length);
        // MySQL ki string function se '/' ke baad wala hissa nikal kar number me convert kar rahe hain
        $members = $query->orderByRaw("CAST(SUBSTRING_INDEX(member_id, '/', -1) AS UNSIGNED) DESC")->get();
        $desigPositions = \App\Models\Designation::pluck('position', 'id');

        $members->transform(function ($m) use ($desigPositions) {
            $m->deleted_by_name = $this->resolveDeletedByName($m->deleted_by);
            $m->designation_position = $m->designation_id ? (int) ($desigPositions[$m->designation_id] ?? 0) : 0;
            $m->exec_comm_start_mode = $m->exec_comm_start_mode ?: 'dob';
            return $m;
        });

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $members
        ]);
    }

    // ====================================================
    // 🔥 UNIFIED DEPENDENCY SEARCH API'S (No Conflicts) 🔥
    // ====================================================
    public function searchCompanies(Request $request)
    {
        $q = $request->q;
        //if (strlen($q) < 3) return response()->json(['status' => 'success', 'data' => []]);

        $context = $this->getGlobalContext();
        $query = \App\Models\Company::where('status', 'active')
            ->where(function ($sq) use ($q) {
                $sq->where('company_name', 'LIKE', "%{$q}%")->orWhere('company_code', 'LIKE', "%{$q}%");
            });

        $isMasterHO = ($context->is_employee && empty($context->branch_id));
        if (!$context->is_god && ($context->is_director || !$isMasterHO) && $context->company_id) {
            $query->where('id', $context->company_id);
        }


        return response()->json(['status' => 'success', 'data' => $query->limit(20)->get(['id', 'company_name', 'company_code'])]);
    }

    public function searchBranches(Request $request)
    {
        $q = trim($request->q);
        $companyId = $request->company_id;

        // Relax strict requirement for companyId if searching broadly, but usually it's needed
        //if (strlen($q) < 3) return response()->json(['status' => 'success', 'data' => []]);

        $context = $this->getGlobalContext();
        $query = \App\Models\Branch::where('branch_status', 'active')
            ->where('branch_name', 'LIKE', "%{$q}%");

        // Apply company filter if provided
        if (!empty($companyId)) {
            $query->where('company_id', $companyId);
        }

        $isMasterHO = ($context->is_employee && empty($context->branch_id));
        // If not admin, not director, and not master HO, restrict to user's company
        if (!$context->is_god && !$context->is_director && !$isMasterHO && $context->company_id) {
            $query->where('company_id', $context->company_id);
        }

        return response()->json(['status' => 'success', 'data' => $query->limit(20)->get(['id', 'branch_name', 'branch_id'])]);
    }


    public function searchDepartments(Request $request)
    {
        $q = $request->q;
        $companyId = $request->company_id;
        //if (strlen($q) < 3) return response()->json(['status' => 'success', 'data' => []]);

        $query = \App\Models\Department::where('status', 'active')
            ->where('department_name', 'LIKE', "%{$q}%")
            ->where('department_name', 'LIKE', "%associate%");

        return response()->json(['status' => 'success', 'data' => $query->limit(20)->get(['id', 'department_name'])]);
    }

           public function searchFilterDesignations(Request $request)
    {
        $query = Member::query()
            ->leftJoin('designations as d', 'members.designation_id', '=', 'd.id')
            ->whereNotNull('members.designation')
            ->where('members.designation', '!=', '');

        if ($request->filled('company_id')) {
            $query->where('members.company_id', $request->company_id);
        }

        if ($request->filled('branch_id')) {
            $bVal = (string) $request->branch_id;
            if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) {
                $query->whereNull('members.branch_id');
            } else {
                $query->where('members.branch_id', $bVal);
            }
        }

        $designations = $query->select('members.designation')
            ->groupBy('members.designation')
            ->orderByRaw('MIN(COALESCE(d.position, 9999)) ASC')
            ->orderBy('members.designation', 'asc')
            ->pluck('members.designation');

        return response()->json([
            'status' => 'success',
            'data'   => $designations,
        ]);
    }



    // ==========================================
    // DOWNLINE TREE API
    // ==========================================
    public function getDownline(Request $request)
    {
        // 1. Zero-trust implementation ke liye global context use kar rahe hain
        $context = $this->getGlobalContext();
        $user = auth()->user();

        // 2. Agar parent_id request me aayi hai, to uske bacchon ko layenge
        // Agar nahi aayi (first load), to login member ko root manenge
        $parentId = $request->input('parent_id');

        if (empty($parentId)) {
            $parentId = $user->member_id ?? $context->profile_id;
        }

        // 3. Database query: Direct children fetch karna
        // withCount('children') se hume pata chalega ki is child ke aage '+' lagana hai ya nahi
        $downline = \App\Models\Member::where('sponsor_id', $parentId)
            ->withCount('children') // Ye Step 1 wale relation ko use karke count nikalega
            ->get([
                'id',
                'member_id',
                'member_name',
                'status',       // active, inactive, pending aadi ke liye
                'mem_status',   // On Board, Transferred aadi ke liye
                'sponsor_id'
            ]);

        // Optional: Color code class backend se hi assign kar sakte hain
        $downline->map(function ($member) {
            $colorClass = 'text-secondary'; // default

            if (strtolower($member->status) === 'active') {
                $colorClass = 'text-success';
            } elseif (strtolower($member->status) === 'pending') {
                $colorClass = 'text-warning';
            } elseif (strtolower($member->status) === 'inactive' || strtolower($member->status) === 'rejected') {
                $colorClass = 'text-danger';
            }

            $member->color_class = $colorClass;
            return $member;
        });

        return response()->json([
            'status' => 'success',
            'data' => $downline
        ]);
    }

    public function checkAadhar(Request $request)
    {
        $aadhar = trim($request->aadhar);

        if (empty($aadhar) || strlen($aadhar) !== 12) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Aadhar'], 400);
        }

                $member = \App\Models\Member::with(['serviceRecords', 'healthInsurance'])
            ->where('aadhar_number', $aadhar)
            ->first();


        if ($member) {
            $latestRecord = $member->serviceRecords()->orderBy('id', 'desc')->first();
            $serviceCode = $latestRecord ? $latestRecord->service_id : ($member->service_id ?? null);

            $data = $member->toArray();
            $data['service_code'] = $serviceCode;

            // 🔥 FIX: Aadhar auto-fill के लिए Bank Details fetch करें
            $data['banks'] = \Illuminate\Support\Facades\DB::table('tbl_bank_details')
                ->where('member_id', $member->member_id)
                ->get()
                ->toArray();

            return response()->json([
                'status' => 'success',
                'source_type' => 'member',
                'data' => $data
            ]);
        }

        return response()->json(['status' => 'not_found', 'data' => null]);
    }

    // ==========================================
    // ASSOCIATE MEMBER REGISTRATION / KYC VIEW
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
        $canViewKyc = $context && ($context->is_god ||
            $this->hasModuleAdminPower($context, 'member') ||
            $this->hasModuleAdminPower($context, 'members')
        );

        if (!$canViewKyc) {
            return response("Unauthorized Access! Only Admins can view/download Member Registration Form.", 401);
        }

                $member = Member::with(['company', 'branch', 'department', 'designation', 'healthInsurance'])->findOrFail($id);


        // Bank details tbl_bank_details se fetch karein
        $member->banks = DB::table('tbl_bank_details')
            ->where('member_id', $member->member_id)
            ->get();

        // Approved By lookup: Employee (adm_regist) -> SuperAdmin (ceo_id) -> Director (director_id)
        $approvedByDisplay = 'N/A';
        if (!empty($member->approved_by)) {
            $approverCode = trim((string)$member->approved_by);

            $empApprover = \App\Models\Employee::where('member_id', $approverCode)->first();
            if ($empApprover) {
                $name = $empApprover->full_name ?? $empApprover->name ?? 'N/A';
                $approvedByDisplay = "{$name} ({$empApprover->member_id})";
            } else {
                $ceoApprover = \App\Models\SuperAdmin::where('ceo_id', $approverCode)->first();
                if ($ceoApprover) {
                    $name = $ceoApprover->full_name ?? $ceoApprover->name ?? 'N/A';
                    $approvedByDisplay = "{$name} ({$ceoApprover->ceo_id})";
                } else {
                    $dirApprover = \App\Models\Director::where('director_id', $approverCode)->first();
                    if ($dirApprover) {
                        $name = $dirApprover->full_name ?? $dirApprover->name ?? 'N/A';
                        $approvedByDisplay = "{$name} ({$dirApprover->director_id})";
                    } else {
                        $approvedByDisplay = $approverCode;
                    }
                }
            }
        }

        // Team Head / Sponsor lookup for signature & label
        $teamHead = null;
        if (!empty($member->sponsor_id)) {
            $teamHead = Member::where('member_id', $member->sponsor_id)->first();
        }

        return view('members.kyc', compact('member', 'approvedByDisplay', 'teamHead'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:active,pending,inactive',
        ]);

        $user = auth()->user();
        $livePerms = self::getLiveActivePermissions($user);

        $context = $this->getGlobalContext();
        $canToggle = $this->hasMemberAdminPower($context)
            || $this->checkPermission('appr')
            || $this->checkPermission('rej');

        if (!$canToggle) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to change status.'], 403);
        }

        $member = Member::withTrashed()->findOrFail($id);
        $member->status = $request->status;

        if ($request->status === 'active') {
            $member->approved_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
        }
        $member->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Member status updated to ' . ucfirst($request->status) . '!',
        ]);
    }

    public function updateExecCommMode(Request $request, $id)
    {
        $user  = auth()->user();
        $email = strtolower(trim((string) ($user->email ?? '')));

        if ($email !== 'admin@jankivilla.com') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized! Only admin@jankivilla.com can change DOJ/DOB calculation mode.',
            ], 403);
        }

        $mode = strtolower(trim((string) $request->input('mode', '')));
        if (!in_array($mode, ['dob', 'doj'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid mode. Allowed values: dob, doj.',
            ], 422);
        }

        $member = DB::table('members as m')
            ->leftJoin('designations as d', 'm.designation_id', '=', 'd.id')
            ->where('m.id', $id)
            ->first(['m.id', 'm.member_id', 'd.position']);

        if (!$member) {
            return response()->json(['status' => 'error', 'message' => 'Member not found.'], 404);
        }

        if ((int) ($member->position ?? 0) <= 12) {
            return response()->json([
                'status'  => 'error',
                'message' => 'DOJ/DOB toggle is only for designations with position > 12.',
            ], 422);
        }

        DB::table('members')
            ->where('id', $id)
            ->update([
                'exec_comm_start_mode' => $mode,
                'updated_at'           => now(),
            ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Commission start mode updated to ' . strtoupper($mode) . '.',
            'mode'    => $mode,
        ]);
    }
}
