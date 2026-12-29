<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentController extends Controller
{

    private function hasAgentAdminPower($context = null)
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) return false;
        return $context->is_god
            || in_array($context->role_level, ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'])
            || $this->hasModuleAdminPower($context, 'agent')
            || $this->hasModuleAdminPower($context, 'agents')
            || $this->hasModuleAdminPower($context, 'agent_dir');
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


    // ==========================================
    // 1. GET: Server-Side Data Load
    // ==========================================
    public function index(Request $request)
    {
        $user = auth('sanctum')->user() ?? request()->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasAgentAdminPower($context);

        $query = $isAdminPower
            ? Agent::withTrashed()->with(['branch.company', 'company', 'phase'])
            : Agent::with(['branch.company', 'company', 'phase']);

        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('agents.company_id', !empty($allowedIds) ? $allowedIds : [0]);
        } elseif (!$isAdminPower) {
            // Non-admin employee sirf apna enter kiya hua data dekhega
            $query->where('created_by', $user->id);
        }

        $pageType = $request->input('page_type', 'daily');
        if ($pageType === 'daily') {
            $query->whereDate('agents.created_at', now()->toDateString());
        }

        // Live Top Filters: Company & Branch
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
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('agent_id', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%")
                    ->orWhere('aadhar_no', 'LIKE', "%{$search}%");
            });
        }

        $totalData = $isAdminPower ? Agent::withTrashed()->count() : Agent::count();
        $totalFiltered = $query->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $agents = $query->orderBy('agents.id', 'desc')->get();
        $agents->transform(function ($a) {
            $a->deleted_by_name = $this->resolveDeletedByName($a->deleted_by);
            return $a;
        });

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $agents
        ]);
    }

    // ==========================================
    // 2. STORE
    // ==========================================
    public function store(Request $request)
    {
        $isDraft = $request->boolean('is_draft');

        if ($isDraft) {
            $request->validate([
                'company_id' => 'required',
                'full_name'  => 'required|string|max:255',
                'contact_no' => 'nullable|digits:10|required_without:aadhar_no',
                'aadhar_no'  => 'nullable|digits:12|required_without:contact_no',
            ]);
        } else {
            $rules = $this->applyQuickAddRules($request, [
                'company_id'           => 'required',
                'joining_date'         => 'required|date',
                'full_name'            => 'required',
                'father_name'          => 'required',
                'gender'               => 'required',
                'marital_status'       => 'required',
                'dob'                  => 'required|date',
                'contact_no'           => 'nullable|digits:10|required_without:aadhar_no',
                'aadhar_no'            => 'nullable|digits:12|required_without:contact_no',
                'alternate_no'         => 'nullable|digits:10',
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
                'banks'                => 'required|array|min:1',
                'banks.*.account_name' => 'required',
                'banks.*.account_no'   => 'required',
                'banks.*.account_type' => 'required',
                'banks.*.bank_name'    => 'required',
                'banks.*.branch'       => 'required',
                'banks.*.ifsc_code'    => 'required',
                'aadhar_pdf'           => 'nullable|file|mimes:pdf|max:5120',
                'pan_pdf'              => 'nullable|file|mimes:pdf|max:5120',
                'bank_passbook_pdf'    => 'nullable|file|mimes:pdf|max:5120',
                'passport_photo'       => 'nullable|image|max:5120',
            ]);
            $request->validate($rules);
        }


        $data = $request->except([
            '_token',
            'quick_add',
            'page_type',
            'agent_id',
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

        $user = auth('sanctum')->user() ?? request()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasAgentAdminPower($context);

        $data['created_by'] = $user->id;
        $data['phase_id'] = $request->filled('phase_id') ? $request->phase_id : null;

        try {
            DB::beginTransaction();

            $branch = null;
            $branchRaw = (string) $request->branch_id;
            $isHO = empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_');

            if (!$isHO) {
                $branch = Branch::with('company')->findOrFail($request->branch_id);
                if (!$isAdminPower && $branch->id != $user->branch_id) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
                }
                $data['company_id'] = $branch->company_id;
                $data['branch_id'] = $branch->id;
            } else {
                $data['company_id'] = $request->company_id;
                $data['branch_id'] = null;
            }

            if ($context && $context->is_director && !$this->isCompanyAllowed($context, $data['company_id'])) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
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
            $allAgentsIds = Agent::withTrashed()->where('company_id', $data['company_id'])->pluck('agent_id');
            foreach ($allAgentsIds as $aid) {
                if ($aid) {
                    $parts = explode('/', $aid);
                    $seqPart = end($parts);
                    if (is_numeric($seqPart) && (int) $seqPart > $maxSeq) {
                        $maxSeq = (int) $seqPart;
                    }
                }
            }

            $nextSeq = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);
            $data['agent_id'] = $prefix . $nextSeq;

            $firstName = explode(' ', $request->full_name)[0];
            $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
            $idDigits = preg_replace('/\D/', '', (string) ($request->aadhar_no ?: ($request->contact_no ?: '0000')));
            $aadharPart = substr($idDigits, -4);
            $data['password'] = $namePart . '@' . str_pad($aadharPart, 4, '0', STR_PAD_LEFT);

            $pageType = $request->input('page_type', 'daily');
            $permPrefix = ($pageType === 'directory') ? 'agent_dir_' : 'agent_';
            $livePerms = self::getLiveActivePermissions($user);

            if ($isDraft) {
                $data['agent_status'] = 'draft';
            } elseif ($isAdminPower || in_array($permPrefix . 'add_direct', $livePerms)) {
                $data['agent_status'] = 'active';
                $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
            } else {
                $data['agent_status'] = 'pending';
            }

            // Files
            $fileFields = [
                'aadhar_pdf',
                'pan_pdf',
                'bank_passbook_pdf',
                'driving_license_pdf',
                'passport_pdf',
                'passport_photo',
                'tenth_pdf',
                'twelfth_pdf',
                'graduation_pdf',
                'pg_pdf',
                'other_pdf',
                'nom_aadhar_pdf',
                'nom_pan_pdf',
                'nom_bank_passbook_pdf',
                'nom_driving_license_pdf',
                'nom_passport_pdf',
                'nom_passport_photo',
                'nom_tenth_pdf',
                'nom_twelfth_pdf',
                'nom_graduation_pdf',
                'nom_pg_pdf',
                'nom_other_pdf'
            ];
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/agents'), $filename);
                    $data[$field] = 'uploads/agents/' . $filename;
                } elseif ($request->filled('old_' . $field)) {
                    $data[$field] = $request->input('old_' . $field);
                }
            }

            if ($data['agent_status'] === 'active') {
                $data['d_o_l'] = null;
                $data['leaving_remarks'] = null;
            }
            if ($request->marital_status === 'Unmarried') {
                $data['spouse_name'] = null;
                $data['anniversary_date'] = null;
            } elseif ($request->marital_status !== 'Married') {
                $data['anniversary_date'] = null;
            }

            // Build Address String with Exact Labels
            $addressLabelMap = [
                'Ward No/House No.'    => 'ward_no',
                'Mohalla/Village'      => 'mohalla',
                'Panchayat'            => 'panchayat',
                'Post Office (P.O)'    => 'po',
                'Police Station (P.S)' => 'ps',
                'Block/Circle'         => 'block',
                'District'             => 'district',
                'State'                => 'state',
                'Pincode'              => 'pincode',
                'Landmark'             => 'landmark',
            ];

            $buildAddr = function ($prefix) use ($request, $addressLabelMap) {
                $arr = [];
                foreach ($addressLabelMap as $lbl => $k) {
                    $val = trim((string) $request->input("{$prefix}_{$k}"));
                    $arr[] = "{$lbl} :- " . ($val !== '' ? $val : 'N/A');
                }
                return implode(', ', $arr);
            };

            $buildAddrJson = function ($prefix) use ($request, $addressLabelMap) {
                $obj = [];
                foreach ($addressLabelMap as $lbl => $k) {
                    $obj[$lbl] = trim((string) $request->input("{$prefix}_{$k}"));
                }
                return $obj;
            };

            $data['communication_address']  = $buildAddr('comm');
            $data['correspondence_address'] = $buildAddr('corr');
            $data['nominee_address_json']   = [
                'communication_address'  => $buildAddrJson('nom_comm'),
                'correspondence_address' => $buildAddrJson('nom_corr'),
            ];
            $data['nominee_address'] = $buildAddr('nom_comm');

            // First bank ko agents table me bhi sync karein (backward compatibility)
            $banks = $request->banks ?? [];
            if (!empty($banks[0])) {
                $data['account_name'] = $banks[0]['account_name'] ?? null;
                $data['account_no']   = $banks[0]['account_no'] ?? null;
                $data['account_type'] = $banks[0]['account_type'] ?? null;
                $data['bank_name']    = $banks[0]['bank_name'] ?? null;
                $data['bank_branch']  = $banks[0]['branch'] ?? null;
                $data['ifsc_code']    = $banks[0]['ifsc_code'] ?? null;
            }

            $data = array_filter($data, fn($key) => !str_starts_with((string) $key, 'old_'), ARRAY_FILTER_USE_KEY);
            $agent = Agent::create($data);

            // Multiple Banks Save in tbl_bank_details
            $creatorCode = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
            foreach ($banks as $b) {
                if (!empty($b['account_no'])) {
                    DB::table('tbl_bank_details')->insert([
                        'company_id'   => $agent->company_id ?? 1,
                        'branch_id'    => $agent->branch_id,
                        'member_id'    => $agent->agent_id,
                        'account_name' => $b['account_name'] ?? null,
                        'account_no'   => $b['account_no'] ?? null,
                        'account_type' => $b['account_type'] ?? null,
                        'bank_name'    => $b['bank_name'] ?? null,
                        'branch'       => $b['branch'] ?? null,
                        'ifsc_code'    => $b['ifsc_code'] ?? null,
                        'created_by'   => $creatorCode,
                        'status'       => $agent->agent_status === 'active' ? 'active' : 'pending',
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => "Agent saved! ID: {$agent->agent_id}", 'data' => ['id' => $agent->id, 'agent_id' => $agent->agent_id, 'full_name' => $agent->full_name]]);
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
        $agent = Agent::withTrashed()->with(['branch.company', 'company', 'phase'])->findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $agent->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasAgentAdminPower();

        if (!$isAdminPower && $agent->created_by != $user->id && $agent->branch_id != $user->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $agent->banks = DB::table('tbl_bank_details')
            ->where('member_id', $agent->agent_id)
            ->get();

        return response()->json(['status' => 'success', 'data' => $agent]);
    }

    // ==========================================
    // 4. UPDATE
    // ==========================================
    public function update(Request $request, $id)
    {
        $agent = Agent::withTrashed()->findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $agent->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasAgentAdminPower();

        if (!$isAdminPower && $agent->created_by != $user->id && $agent->branch_id != $user->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $data = $request->except([
            '_token',
            'page_type',
            'agent_id',
            '_method',
            'is_draft',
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

        // Strip all old_* hidden preview keys before insert/update
        $data = array_filter($data, function ($key) {
            return !str_starts_with((string) $key, 'old_');
        }, ARRAY_FILTER_USE_KEY);

        if (empty($data['password'])) unset($data['password']);
        $data['phase_id'] = $request->filled('phase_id') ? $request->phase_id : null;

        $branchRaw = (string) $request->branch_id;
        if (empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_')) {
            $data['branch_id'] = null;
        }

        $fileFields = [
            'aadhar_pdf',
            'pan_pdf',
            'bank_passbook_pdf',
            'driving_license_pdf',
            'passport_pdf',
            'passport_photo',
            'tenth_pdf',
            'twelfth_pdf',
            'graduation_pdf',
            'pg_pdf',
            'other_pdf',
            'nom_aadhar_pdf',
            'nom_pan_pdf',
            'nom_bank_passbook_pdf',
            'nom_driving_license_pdf',
            'nom_passport_pdf',
            'nom_passport_photo',
            'nom_tenth_pdf',
            'nom_twelfth_pdf',
            'nom_graduation_pdf',
            'nom_pg_pdf',
            'nom_other_pdf'
        ];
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
        if ($request->marital_status === 'Unmarried') {
            $data['spouse_name'] = null;
            $data['anniversary_date'] = null;
        } elseif ($request->marital_status !== 'Married') {
            $data['anniversary_date'] = null;
        }

        $buildAddr = function ($prefix) use ($request) {
            $map = [
                'Ward No' => 'ward_no',
                'Mohalla/Village' => 'mohalla',
                'Panchayat/Circle' => 'panchayat',
                'P.O' => 'po',
                'P.S.' => 'ps',
                'Block' => 'block',
                'District' => 'district',
                'State' => 'state',
                'Pincode' => 'pincode',
                'Landmark' => 'landmark'
            ];
            $arr = [];
            foreach ($map as $lbl => $k) {
                $val = trim((string) $request->input("{$prefix}_{$k}"));
                $arr[] = "{$lbl} :- " . ($val !== '' ? $val : 'N/A');
            }
            return implode(', ', $arr);
        };
        $data['communication_address'] = $buildAddr('comm');
        $data['correspondence_address'] = $buildAddr('corr');
        $data['nominee_address_json'] = [
            'communication_address' => [
                'Ward No' => trim((string) $request->nom_comm_ward_no),
                'Mohalla/Village' => trim((string) $request->nom_comm_mohalla),
                'Panchayat/Circle' => trim((string) $request->nom_comm_panchayat),
                'P.O' => trim((string) $request->nom_comm_po),
                'P.S.' => trim((string) $request->nom_comm_ps),
                'Block' => trim((string) $request->nom_comm_block),
                'District' => trim((string) $request->nom_comm_district),
                'State' => trim((string) $request->nom_comm_state),
                'Pincode' => trim((string) $request->nom_comm_pincode),
                'Landmark' => trim((string) $request->nom_comm_landmark),
            ],
            'correspondence_address' => [
                'Ward No' => trim((string) $request->nom_corr_ward_no),
                'Mohalla/Village' => trim((string) $request->nom_corr_mohalla),
                'Panchayat/Circle' => trim((string) $request->nom_corr_panchayat),
                'P.O' => trim((string) $request->nom_corr_po),
                'P.S.' => trim((string) $request->nom_corr_ps),
                'Block' => trim((string) $request->nom_corr_block),
                'District' => trim((string) $request->nom_corr_district),
                'State' => trim((string) $request->nom_corr_state),
                'Pincode' => trim((string) $request->nom_corr_pincode),
                'Landmark' => trim((string) $request->nom_corr_landmark),
            ],
        ];
        $data['nominee_address'] = $buildAddr('nom_comm');

        $banks = $request->banks ?? [];
        if (!empty($banks[0])) {
            $data['account_name'] = $banks[0]['account_name'] ?? null;
            $data['account_no']   = $banks[0]['account_no'] ?? null;
            $data['account_type'] = $banks[0]['account_type'] ?? null;
            $data['bank_name']    = $banks[0]['bank_name'] ?? null;
            $data['bank_branch']  = $banks[0]['branch'] ?? null;
            $data['ifsc_code']    = $banks[0]['ifsc_code'] ?? null;
        }

        try {
            DB::beginTransaction();

            $data = array_filter($data, fn($key) => !str_starts_with((string) $key, 'old_'), ARRAY_FILTER_USE_KEY);

            $isDraft = $request->boolean('is_draft');
            if ($isDraft) {
                $data['agent_status'] = 'draft';
            } elseif ($agent->agent_status === 'draft') {
                $pageType = $request->input('page_type', 'daily');
                $permPrefix = ($pageType === 'directory') ? 'agent_dir_' : 'agent_';
                $livePerms = self::getLiveActivePermissions($user);

                if ($isAdminPower || in_array($permPrefix . 'add_direct', $livePerms)) {
                    $data['agent_status'] = 'active';
                    $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
                } else {
                    $data['agent_status'] = 'pending';
                }
            }
            $agent->update($data);

            // Sync Multiple Banks
            DB::table('tbl_bank_details')->where('member_id', $agent->agent_id)->delete();
            $creatorCode = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
            foreach ($banks as $b) {
                if (!empty($b['account_no'])) {
                    DB::table('tbl_bank_details')->insert([
                        'company_id'   => $agent->company_id ?? 1,
                        'branch_id'    => $agent->branch_id,
                        'member_id'    => $agent->agent_id,
                        'account_name' => $b['account_name'] ?? null,
                        'account_no'   => $b['account_no'] ?? null,
                        'account_type' => $b['account_type'] ?? null,
                        'bank_name'    => $b['bank_name'] ?? null,
                        'branch'       => $b['branch'] ?? null,
                        'ifsc_code'    => $b['ifsc_code'] ?? null,
                        'created_by'   => $creatorCode,
                        'status'       => $agent->agent_status === 'active' ? 'active' : 'pending',
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => $isDraft ? 'Draft saved!' : 'Agent updated successfully',
                'data'    => ['id' => $agent->id, 'agent_id' => $agent->agent_id],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $agent = Agent::findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $agent->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasAgentAdminPower();

        if (!$isAdminPower && $agent->created_by != $user->id && $agent->branch_id != $user->branch_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $agent->deleted_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
        $agent->save();
        $agent->delete(); // Soft delete

        return response()->json(['status' => 'success', 'message' => 'Agent moved to trash!']);
    }

    public function bulkDelete(Request $request)
    {
        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasAgentAdminPower();
        $deletedBy = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;

        $query = Agent::query();
        $context = $this->getGlobalContext();
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$isAdminPower) {
            $query->where('created_by', $user->id);
        }
        if ($request->input('page_type') === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        if ($request->delete_entire_db == 1) {
            if ($request->filled('search_query')) {
                $search = $request->search_query;
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'LIKE', "%{$search}%")
                        ->orWhere('agent_id', 'LIKE', "%{$search}%")
                        ->orWhere('contact_no', 'LIKE', "%{$search}%");
                });
            }
            $agents = $query->get();
        } else {
            $agents = $query->whereIn('id', $request->ids ?? [])->get();
        }

        foreach ($agents as $a) {
            $a->deleted_by = $deletedBy;
            $a->save();
            $a->delete();
        }

        return response()->json(['status' => 'success', 'message' => 'Selected agents deleted (soft delete) successfully!']);
    }

    public function bulkDeletePermanent(Request $request)
    {
        if (!$this->hasAgentAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete.'], 403);
        }

        $ids = $request->ids ?? [];
        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No agents selected!'], 400);

        DB::beginTransaction();
        try {
            $context = $this->getGlobalContext();
            $delQuery = Agent::withTrashed()->whereIn('id', $ids);
            if ($context && $context->is_director) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $delQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
            }
            $agents = $delQuery->get();

            foreach ($agents as $a) {
                DB::table('tbl_bank_details')->where('member_id', $a->agent_id)->delete();
                $a->forceDelete();
            }
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected agents permanently deleted!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function restore($id)
    {
        if (!$this->hasAgentAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can restore.'], 403);
        }

        $agent = Agent::withTrashed()->findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $agent->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $agent->deleted_by = null;
        $agent->save();
        $agent->restore();

        return response()->json(['status' => 'success', 'message' => 'Agent restored successfully!']);
    }

    public function approve($id)
    {
        $user = auth('sanctum')->user() ?? request()->user();
        $approverCode = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;

        $agent = Agent::findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $agent->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $agent->update([
            'agent_status' => 'active',
            'approved_by'  => $approverCode,
        ]);
        return response()->json(['status' => 'success', 'message' => 'Agent Approved']);
    }

    public function reject($id)
    {
        $agent = Agent::findOrFail($id);
        $dirCtx = $this->getGlobalContext();
        if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $agent->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $agent->update(['agent_status' => 'inactive']);
        return response()->json(['status' => 'success', 'message' => 'Agent Rejected']);
    }

    public function getNextId(Request $request)
    {
        $companyId = $request->company_id;
        if (!$companyId) return response()->json(['next_id' => '']);

        $company = \App\Models\Company::find($companyId);
        $companyCode = $company ? $company->company_code : 'CMP';

        $branchRaw = (string) $request->branch_id;
        $isHO = empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_');

        if (!$isHO) {
            $branch = Branch::find($branchRaw);
            $branchCode = $branch ? ($branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3))) : 'BR';
            $prefix = "{$companyCode}-{$branchCode}-Agent/";
        } else {
            $prefix = "{$companyCode}-H-Agent/";
        }

        $maxSeq = 0;
        $allIds = Agent::withTrashed()->where('company_id', $companyId)->pluck('agent_id');
        foreach ($allIds as $aid) {
            if ($aid) {
                $parts = explode('/', $aid);
                $seqPart = end($parts);
                if (is_numeric($seqPart) && (int) $seqPart > $maxSeq) {
                    $maxSeq = (int) $seqPart;
                }
            }
        }

        $nextSeq = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);
        return response()->json(['next_id' => $prefix . $nextSeq]);
    }

    public function getPhasesByBranch(Request $request)
    {
        $companyId = $request->company_id;
        $branchRaw = (string) $request->branch_id;
        $isHO = empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_');

        $query = DB::table('phases');
        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        if ($isHO) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchRaw);
        }

        $phases = $query->orderBy('phase_name', 'asc')->get(['id', 'phase_name']);
        return response()->json(['status' => 'success', 'data' => $phases]);
    }

    public function getActiveAgents()
    {
        $context = $this->getGlobalContext();
        $query = Agent::where('agent_status', 'active');
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $agents = $query->get(['agent_id', 'full_name']);

        return response()->json(['status' => 'success', 'data' => $agents]);
    }

    public function searchDynamic(Request $request)
    {
        $companyId = $request->input('company_id');
        $branchId = $request->input('branch_id');

        $query = Agent::where('agent_status', 'active');
        $context = $this->getGlobalContext();
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if ($companyId) $query->where('company_id', $companyId);
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($request->has('branch_id') && empty($branchId)) {
            $query->whereNull('branch_id');
        }

        $agents = $query->orderBy('full_name', 'asc')->get(['agent_id', 'full_name']);
        return response()->json(['status' => 'success', 'data' => $agents]);
    }

    public function checkAadhar(Request $request)
    {
        $raw = preg_replace('/\D/', '', (string) ($request->input('identifier') ?? $request->input('aadhar') ?? ''));

        if (strlen($raw) !== 10 && strlen($raw) !== 12) {
            return response()->json(['status' => 'error', 'message' => 'Enter a valid 10-digit Mobile or 12-digit Aadhar number.'], 422);
        }

        $matchedColumn = (strlen($raw) === 12) ? 'aadhar_no' : 'contact_no';

        $agent = Agent::withTrashed()
            ->where($matchedColumn, $raw)
            ->latest('id')
            ->first();

        if ($agent) {
            $data = $agent->toArray();
            $data['banks'] = DB::table('tbl_bank_details')
                ->where('member_id', $agent->agent_id)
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

    public function exportExcel(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasAgentAdminPower($context);

        $query = Agent::with(['branch', 'company', 'phase']);
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$isAdminPower && $user) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($request->input('page_type') === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
            }
            if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) $query->whereNull('branch_id');
                else $query->where('branch_id', $bVal);
            }
        }

        $agents = $query->orderBy('id', 'desc')->get();
        $fileName = 'Agents_Export_' . date('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($agents) {
            if (ob_get_level() > 0) ob_clean();
            $file = fopen('php://output', 'w');
            fputcsv($file, ['S.No', 'Agent ID', 'Name', 'Mobile', 'Company', 'Branch', 'Phase', 'Joining Date', 'Status']);
            $i = 1;
            foreach ($agents as $a) {
                fputcsv($file, [
                    $i++,
                    $a->agent_id ?? 'N/A',
                    $a->full_name ?? 'N/A',
                    $a->contact_no ?? 'N/A',
                    $a->company->company_name ?? 'N/A',
                    $a->branch->branch_name ?? 'Head Office',
                    $a->phase->phase_name ?? 'N/A',
                    $a->joining_date ?? 'N/A',
                    ucfirst((string) $a->agent_status),
                ]);
            }
            fclose($file);
        }, $fileName, ['Content-type' => 'text/csv']);
    }

    public function printAgents(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasAgentAdminPower($context);

        $query = Agent::with(['branch', 'company', 'phase']);
        if (!$isAdminPower && $user) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($request->input('page_type') === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
            }
            if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) $query->whereNull('branch_id');
                else $query->where('branch_id', $bVal);
            }
        }

        $agents = $query->orderBy('id', 'desc')->get();
        $company = \App\Models\Company::find($request->company_id ?? ($agents->first()->company_id ?? 1));
        $branch = ($request->filled('branch_id') && !str_starts_with((string) $request->branch_id, 'HO_'))
            ? Branch::find($request->branch_id)
            : null;

        return view('admin.agents_print', compact('agents', 'company', 'branch'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:active,pending,inactive',
        ]);

        $user = auth('sanctum')->user() ?? request()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasAgentAdminPower($context);
        $livePerms = self::getLiveActivePermissions($user);

        $canToggle = $isAdminPower
            || in_array('agent_appr', $livePerms)
            || in_array('agent_dir_appr', $livePerms)
            || in_array('agent_rej', $livePerms)
            || in_array('agent_dir_rej', $livePerms)
            || in_array('agent_add_direct', $livePerms)
            || in_array('agent_dir_add_direct', $livePerms);

        if (!$canToggle) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to change status.'], 403);
        }

        $agent = Agent::withTrashed()->findOrFail($id);
        $agent->agent_status = $request->status;

        if ($request->status === 'active') {
            $agent->approved_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
            $agent->d_o_l = null;
            $agent->leaving_remarks = null;
        }
        $agent->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Agent status updated to ' . ucfirst($request->status) . '!',
        ]);
    }
}
