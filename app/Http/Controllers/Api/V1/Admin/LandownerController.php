<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessLandownerDocumentsJob;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Landowner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LandownerController extends Controller
{
    private function hasLandownerAdminPower($context = null)
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) return false;

        return $context->is_god
            || in_array($context->role_level, ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'])
            || $this->hasModuleAdminPower($context, 'landowner')
            || $this->hasModuleAdminPower($context, 'landowners')
            || $this->hasModuleAdminPower($context, 'landowner_dir');
    }

    private function applyCreatorFilter($query, $user): void
    {
        $userClass = get_class($user);
        $query->where('landowners.created_by', $user->id)
            ->where(function ($q) use ($userClass) {
                $q->where('landowners.created_by_type', $userClass);
                if ($userClass === \App\Models\Employee::class) {
                    $q->orWhereNull('landowners.created_by_type');
                }
            });
    }

    private function isCreatedByCurrentUser(Landowner $landowner, $user): bool
    {
        $userClass = get_class($user);
        $typeMatch = ($landowner->created_by_type === $userClass)
            || (empty($landowner->created_by_type) && $userClass === \App\Models\Employee::class);

        return (string) $landowner->created_by === (string) $user->id && $typeMatch;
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

    private function fileFields(): array
    {
        return [
            'aadhar_pdf',
            'pan_pdf',
            'bank_passbook_pdf',
            'passport_photo',
            'sign',
            'khatiyaan_pdf',
            'jamabandi_pdf',
            'lo_agreement_pdf',
            'registry_deed_pdf',
            'link_deed_pdf',
            'final_deed_pdf',
            'other_pdf',
            'nom_aadhar_pdf',
            'nom_pan_pdf',
            'nom_bank_passbook_pdf',
            'nom_passport_pdf',
            'nom_passport_photo',
            'nom_other_pdf',
        ];
    }

    private function generateNextCode($column, $companyCode, $branchCode, $type)
    {
        $prefix = "{$companyCode}-{$branchCode}-{$type}/";
        $allCodes = Landowner::withTrashed()->where($column, 'like', $prefix . '%')->pluck($column);

        $maxSeq = 0;
        foreach ($allCodes as $code) {
            if ($code) {
                $parts = explode('/', $code);
                $seqPart = end($parts);
                if (is_numeric($seqPart) && (int) $seqPart > $maxSeq) {
                    $maxSeq = (int) $seqPart;
                }
            }
        }

        return $prefix . str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);
    }

    // ==========================================
    // 1. INDEX (Server-Side DataTable)
    // ==========================================
    public function index(Request $request)
    {
        $user = auth('sanctum')->user() ?? request()->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasLandownerAdminPower($context);

        $query = $isAdminPower
            ? Landowner::withTrashed()->with(['branch.company', 'company', 'phase'])
            : Landowner::with(['branch.company', 'company', 'phase']);

        if (!$isAdminPower) {
            $this->applyCreatorFilter($query, $user);
        }

        $viewType = $request->input('view_type', 'daily');
        if ($viewType === 'daily') {
            $query->whereDate('landowners.created_at', now()->toDateString());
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

            if ($request->filled('phase_id')) {
                $query->where('phase_id', $request->phase_id);
            }
        }

        if ($request->has('search') && $request->input('search.value')) {
            $s = $request->input('search.value');
            $query->where(function ($q) use ($s) {
                $q->where('land_owner_name', 'LIKE', "%{$s}%")
                    ->orWhere('land_owner_id', 'LIKE', "%{$s}%")
                    ->orWhere('land_id', 'LIKE', "%{$s}%")
                    ->orWhere('mobile1', 'LIKE', "%{$s}%")
                    ->orWhere('lo_aadhar', 'LIKE', "%{$s}%")
                    ->orWhere('agent_id', 'LIKE', "%{$s}%")
                    ->orWhere('mauze_name', 'LIKE', "%{$s}%")
                    ->orWhere('halka', 'LIKE', "%{$s}%");
            });
        }

        $totalData = $isAdminPower ? Landowner::withTrashed()->count() : Landowner::count();
        $totalFiltered = $query->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        $rows = $query->orderBy('landowners.id', 'desc')->get();
        $rows->transform(function ($lo) {
            $lo->deleted_by_name = $this->resolveDeletedByName($lo->deleted_by);
            return $lo;
        });

        return response()->json([
            'draw'            => intval($request->input('draw')),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data'            => $rows,
        ]);
    }

    // ==========================================
    // 2. GET NEXT IDs
    // ==========================================
    public function getNextIds(Request $request)
    {
        $companyId = $request->company_id;
        if (!$companyId) {
            return response()->json(['nextOwnerId' => '', 'nextLandId' => '']);
        }

        $company = Company::find($companyId);
        $companyCode = $company ? $company->company_code : 'CMP';

        $branchRaw = (string) $request->branch_id;
        $isHO = empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_');

        if (!$isHO) {
            $branch = Branch::find($branchRaw);
            $branchCode = $branch ? ($branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3))) : 'BR';
        } else {
            $branchCode = 'H';
        }

        return response()->json([
            'nextOwnerId' => $this->generateNextCode('land_owner_id', $companyCode, $branchCode, 'LO'),
            'nextLandId'  => $this->generateNextCode('land_id', $companyCode, $branchCode, 'LI'),
        ]);
    }

    // ==========================================
    // 3. STORE
    // ==========================================
    public function store(Request $request)
    {
        $isDraft = $request->boolean('is_draft');

        if ($isDraft) {
            $request->validate([
                'company_id'      => 'required',
                'phase_id'        => 'required',
                'land_owner_name' => 'required|string|max:255',
                'lo_aadhar'       => 'nullable|digits:12',
                'mobile1'         => 'nullable|digits:10',
                'mobile2'         => 'nullable|digits:10',
            ]);
        } else {
            $rules = $this->applyQuickAddRules($request, [
                'company_id'           => 'required',
                'phase_id'             => 'required',
                'land_owner_name'      => 'required|string|max:255',
                'father_name'          => 'required|string|max:255',
                'lo_dob'               => 'required|date',
                'gender'               => 'required',
                'marital_status'       => 'required',
                'lo_aadhar'            => 'nullable|digits:12',
                'lo_pan'               => 'required|string|max:10',
                'mobile1'              => 'nullable|digits:10',
                'mobile2'              => 'nullable|digits:10',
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

        $user = auth('sanctum')->user() ?? request()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasLandownerAdminPower($context);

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
                $companyId = $branch->company_id;
                $branchId  = $branch->id;
            } else {
                $companyId = $request->company_id;
                $branchId  = null;
            }

            $lockedCompany = Company::where('id', $companyId)->lockForUpdate()->first();
            $companyCode   = ($lockedCompany && !empty($lockedCompany->company_code))
                ? strtoupper(trim($lockedCompany->company_code))
                : 'CMP';
            $branchCode    = $branch ? ($branch->branch_code ?? strtoupper(substr($branch->branch_name, 0, 3))) : 'H';

            $landOwnerId = $this->generateNextCode('land_owner_id', $companyCode, $branchCode, 'LO');
            $landId      = $this->generateNextCode('land_id', $companyCode, $branchCode, 'LI');

            $data = $this->buildPayload($request);
            $data['company_id']    = $companyId;
            $data['branch_id']     = $branchId;
            $data['land_owner_id'] = $landOwnerId;
            $data['land_id']       = $landId;
            $data['created_by']      = $user->id;
            $data['created_by_type'] = get_class($user);

            $viewType   = $request->input('view_type', 'daily');
            $permPrefix = ($viewType === 'directory') ? 'landowner_dir_' : 'landowner_';
            $livePerms  = self::getLiveActivePermissions($user);

            if ($isDraft) {
                $data['status'] = 'draft';
            } elseif ($isAdminPower || in_array($permPrefix . 'add_direct', $livePerms)) {
                $data['status']      = 'active';
                $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
            } else {
                $data['status'] = 'pending';
            }

            // Stage uploaded files for background job
            $stagedFiles = [];
            $tempDir = storage_path('app/temp_landowner_docs');
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0775, true);
            }

            foreach ($this->fileFields() as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $tempName = time() . '_' . uniqid() . '_' . $field . '.' . $file->getClientOriginalExtension();
                    $file->move($tempDir, $tempName);
                    $stagedFiles[$field] = $tempDir . DIRECTORY_SEPARATOR . $tempName;
                } elseif ($request->filled('old_' . $field)) {
                    $data[$field] = $request->input('old_' . $field);
                }
            }

            $data = array_filter($data, fn($k) => !str_starts_with((string) $k, 'old_'), ARRAY_FILTER_USE_KEY);
            $landowner = Landowner::create($data);

            $this->syncBanks($request, $landowner, $user);

            DB::commit();

            if (!empty($stagedFiles)) {
                ProcessLandownerDocumentsJob::dispatch($landowner->id, $stagedFiles);
            }

            return response()->json([
                'status'  => 'success',
                'message' => "Landowner Registered! ID: {$landOwnerId} | Land ID: {$landId}",
                'data'    => ['id' => $landowner->id, 'land_owner_id' => $landOwnerId, 'land_owner_name' => $landowner->land_owner_name]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 4. SHOW
    // ==========================================
    public function show($id)
    {
        $landowner = Landowner::withTrashed()->with(['branch.company', 'company', 'phase'])->findOrFail($id);
        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasLandownerAdminPower();

        if (!$isAdminPower && !$this->isCreatedByCurrentUser($landowner, $user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $landowner->banks = DB::table('tbl_bank_details')
            ->where('member_id', $landowner->land_owner_id)
            ->get();

        // Admin & Privileged Employee ke liye us landowner ke saare lands (Khesra-wise modal)
        if ($isAdminPower) {
            $relatedQuery = Landowner::withTrashed()->with(['company', 'branch', 'phase']);

            if (!empty($landowner->lo_aadhar)) {
                $relatedQuery->where('lo_aadhar', $landowner->lo_aadhar);
            } else {
                $relatedQuery->where('land_owner_id', $landowner->land_owner_id);
            }

            $relatedLands = $relatedQuery->orderBy('id', 'desc')->get();
            $agentIds = $relatedLands->pluck('agent_id')->filter()->unique()->values();
            $agentMap = $agentIds->isNotEmpty()
                ? \App\Models\Agent::withTrashed()->whereIn('agent_id', $agentIds)->pluck('full_name', 'agent_id')->toArray()
                : [];

            $relatedLands->transform(function ($item) use ($agentMap) {
                $item->agent_name = ($item->agent_id && isset($agentMap[$item->agent_id]))
                    ? $agentMap[$item->agent_id]
                    : 'Direct / N/A';
                return $item;
            });

            $landowner->related_lands = $relatedLands;
        }

        return response()->json(['status' => 'success', 'data' => $landowner]);
    }

    // ==========================================
    // 5. UPDATE
    // ==========================================
    public function update(Request $request, $id)
    {
        $landowner = Landowner::withTrashed()->findOrFail($id);
        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasLandownerAdminPower();

        if (!$isAdminPower && !$this->isCreatedByCurrentUser($landowner, $user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $isDraft = $request->boolean('is_draft');

        if ($isDraft) {
            $request->validate([
                'land_owner_name' => 'required|string|max:255',
                'lo_aadhar'       => 'nullable|digits:12',
                'mobile1'         => 'nullable|digits:10',
                'mobile2'         => 'nullable|digits:10',
            ]);
        } else {
            $request->validate([
                'land_owner_name'      => 'required|string|max:255',
                'father_name'          => 'required|string|max:255',
                'lo_dob'               => 'required|date',
                'gender'               => 'required',
                'marital_status'       => 'required',
                'lo_aadhar'            => 'nullable|digits:12',
                'lo_pan'               => 'required|string|max:10',
                'mobile1'              => 'nullable|digits:10',
                'mobile2'              => 'nullable|digits:10',
                'banks'                => 'required|array|min:1',
                'banks.*.account_name' => 'required',
                'banks.*.account_no'   => 'required',
                'banks.*.account_type' => 'required',
                'banks.*.bank_name'    => 'required',
                'banks.*.branch'       => 'required',
                'banks.*.ifsc_code'    => 'required',
            ]);
        }

        try {
            DB::beginTransaction();

            $data = $this->buildPayload($request);
            if ($request->filled('company_id')) $data['company_id'] = $request->company_id;
            $branchRaw = (string) $request->branch_id;
            $data['branch_id'] = (empty($branchRaw) || $branchRaw === 'null' || str_starts_with($branchRaw, 'HO_')) ? null : $branchRaw;

            $oldLandOwnerId = $landowner->land_owner_id;
            $newCompanyId   = $data['company_id'] ?? $landowner->company_id;
            $newBranchId    = array_key_exists('branch_id', $data) ? $data['branch_id'] : $landowner->branch_id;

            $compObj    = Company::find($newCompanyId);
            $compCode   = ($compObj && !empty($compObj->company_code)) ? strtoupper(trim($compObj->company_code)) : 'CMP';
            $branchObj  = $newBranchId ? Branch::find($newBranchId) : null;
            $branchCode = $branchObj ? ($branchObj->branch_code ?? strtoupper(substr($branchObj->branch_name, 0, 3))) : 'H';

            $expectedOwnerPrefix = "{$compCode}-{$branchCode}-LO/";
            $expectedLandPrefix  = "{$compCode}-{$branchCode}-LI/";

            if (!str_starts_with((string) $landowner->land_owner_id, $expectedOwnerPrefix)) {
                $data['land_owner_id'] = $this->generateNextCode('land_owner_id', $compCode, $branchCode, 'LO');
            }
            if (!str_starts_with((string) $landowner->land_id, $expectedLandPrefix)) {
                $data['land_id'] = $this->generateNextCode('land_id', $compCode, $branchCode, 'LI');
            }

            $stagedFiles = [];
            $tempDir = storage_path('app/temp_landowner_docs');
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0775, true);
            }

            foreach ($this->fileFields() as $field) {
                if ($request->hasFile($field)) {
                    // Nayi file aane par purani file disk se unlink karo
                    if (!empty($landowner->$field) && file_exists(public_path($landowner->$field))) {
                        @unlink(public_path($landowner->$field));
                    }
                    $file = $request->file($field);
                    $tempName = time() . '_' . uniqid() . '_' . $field . '.' . $file->getClientOriginalExtension();
                    $file->move($tempDir, $tempName);
                    $stagedFiles[$field] = $tempDir . DIRECTORY_SEPARATOR . $tempName;
                } elseif ($request->boolean('remove_' . $field)) {
                    // User ne × dabaya hai -> disk se unlink + DB me NULL
                    if (!empty($landowner->$field) && file_exists(public_path($landowner->$field))) {
                        @unlink(public_path($landowner->$field));
                    }
                    $data[$field] = null;
                }
            }

            $data = array_filter(
                $data,
                fn($k) => !str_starts_with((string) $k, 'old_') && !str_starts_with((string) $k, 'remove_'),
                ARRAY_FILTER_USE_KEY
            );
            if ($isDraft) {
                $data['status'] = 'draft';
            } elseif ($landowner->status === 'draft') {
                $viewType   = $request->input('view_type', 'daily');
                $permPrefix = ($viewType === 'directory') ? 'landowner_dir_' : 'landowner_';
                $livePerms  = self::getLiveActivePermissions($user);

                if ($isAdminPower || in_array($permPrefix . 'add_direct', $livePerms)) {
                    $data['status']      = 'active';
                    $data['approved_by'] = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
                } else {
                    $data['status'] = 'pending';
                }
            }
            $landowner->update($data);

            if (!empty($data['land_owner_id']) && $oldLandOwnerId && $oldLandOwnerId !== $data['land_owner_id']) {
                DB::table('tbl_bank_details')
                    ->where('member_id', $oldLandOwnerId)
                    ->update(['member_id' => $data['land_owner_id']]);
            }

            $this->syncBanks($request, $landowner, $user);

            DB::commit();

            if (!empty($stagedFiles)) {
                ProcessLandownerDocumentsJob::dispatch($landowner->id, $stagedFiles);
            }

            return response()->json([
                'status'  => 'success',
                'message' => $isDraft ? 'Draft saved!' : 'Landowner details updated successfully!',
                'data'    => ['id' => $landowner->id, 'land_owner_id' => $landowner->land_owner_id],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 6. SOFT DELETE, BULK DELETE, PERMANENT DELETE, RESTORE
    // ==========================================
    public function destroy($id)
    {
        $landowner = Landowner::findOrFail($id);
        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasLandownerAdminPower();

        if (!$isAdminPower && !$this->isCreatedByCurrentUser($landowner, $user)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $landowner->deleted_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
        $landowner->save();
        $landowner->delete();

        return response()->json(['status' => 'success', 'message' => 'Landowner moved to trash!']);
    }

    public function bulkDelete(Request $request)
    {
        $user = auth('sanctum')->user() ?? request()->user();
        $isAdminPower = $this->hasLandownerAdminPower();
        $deletedBy = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;

        $query = Landowner::query();
        if (!$isAdminPower) {
            $this->applyCreatorFilter($query, $user);
        }
        if ($request->input('view_type') === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        if ($request->is_bulk_all == 'true' || $request->delete_entire_db == 1) {
            $rows = $query->get();
        } else {
            $rows = $query->whereIn('id', $request->ids ?? [])->get();
        }

        foreach ($rows as $lo) {
            $lo->deleted_by = $deletedBy;
            $lo->save();
            $lo->delete();
        }

        return response()->json(['status' => 'success', 'message' => 'Selected landowners moved to trash!']);
    }

    public function bulkDeletePermanent(Request $request)
    {
        if (!$this->hasLandownerAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete.'], 403);
        }

        $ids = $request->ids ?? [];
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No landowners selected!'], 400);
        }

        DB::beginTransaction();
        try {
            $rows = Landowner::withTrashed()->whereIn('id', $ids)->get();
            foreach ($rows as $lo) {
                DB::table('tbl_bank_details')->where('member_id', $lo->land_owner_id)->delete();
                $lo->forceDelete();
            }
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected landowners permanently deleted!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function restore($id)
    {
        if (!$this->hasLandownerAdminPower()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can restore.'], 403);
        }

        $lo = Landowner::withTrashed()->findOrFail($id);
        $lo->deleted_by = null;
        $lo->save();
        $lo->restore();

        return response()->json(['status' => 'success', 'message' => 'Landowner restored successfully!']);
    }

    // ==========================================
    // 7. CHECK AADHAR (Autofill)
    // ==========================================
    public function checkAadhar(Request $request)
    {
        $aadhar = trim((string) $request->aadhar);
        if (strlen($aadhar) !== 12) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Aadhar'], 400);
        }

        $lo = Landowner::withTrashed()->where('lo_aadhar', $aadhar)->latest('id')->first();
        if ($lo) {
            $data = $lo->toArray();
            $data['banks'] = DB::table('tbl_bank_details')
                ->where('member_id', $lo->land_owner_id)
                ->get()
                ->toArray();

            return response()->json(['status' => 'success', 'data' => $data]);
        }

        return response()->json(['status' => 'not_found', 'data' => null]);
    }

    // ==========================================
    // 8. EXPORT EXCEL & PRINT
    // ==========================================
    public function exportExcel(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasLandownerAdminPower($context);

        $query = Landowner::with(['branch', 'company', 'phase']);
        if (!$isAdminPower && $user) {
            $this->applyCreatorFilter($query, $user);
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($request->input('view_type') === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
            }
            if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) $query->whereNull('branch_id');
                else $query->where('branch_id', $bVal);
            }
            if ($request->filled('phase_id')) $query->where('phase_id', $request->phase_id);
        }

        $rows = $query->orderBy('id', 'desc')->get();

        // Agent ID -> Agent Name map
        $agentIds = $rows->pluck('agent_id')->filter()->unique()->values();
        $agentMap = $agentIds->isNotEmpty()
            ? \App\Models\Agent::withTrashed()->whereIn('agent_id', $agentIds)->pluck('full_name', 'agent_id')->toArray()
            : [];

        $fileName = 'Landowners_Export_' . date('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($rows, $agentMap) {
            if (ob_get_level() > 0) ob_clean();
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Sl No',
                'Company',
                'Branch',
                'Phase',
                'Landowner ID',
                'Landowner Name',
                'Agent ID',
                'Agent Name',
                'Mobile',
                'Land ID',
                'Mauza',
                'Khesra No',
            ]);

            $i = 1;
            foreach ($rows as $lo) {
                $oldK = $lo->khesra_no['old_khesra_no'] ?? '-';
                $newK = $lo->khesra_no['new_khesra_no'] ?? '-';
                $khesraStr = "Old: {$oldK} / New: {$newK}";
                $agentName = ($lo->agent_id && isset($agentMap[$lo->agent_id])) ? $agentMap[$lo->agent_id] : 'N/A';

                fputcsv($file, [
                    $i++,
                    $lo->company->company_name ?? 'N/A',
                    optional($lo->getRelationValue('branch'))->branch_name ?? 'Head Office',

                    $lo->phase->phase_name ?? 'N/A',
                    $lo->land_owner_id ?? 'N/A',
                    $lo->land_owner_name ?? 'N/A',
                    $lo->agent_id ?? 'N/A',
                    $agentName,
                    $lo->mobile1 ?? 'N/A',
                    $lo->land_id ?? 'N/A',
                    $lo->mauze_name ?? 'N/A',
                    $khesraStr,
                ]);
            }
            fclose($file);
        }, $fileName, ['Content-type' => 'text/csv']);
    }

    public function printPreview(Request $request, $id)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }
        $landowner = Landowner::withTrashed()->with(['branch', 'company', 'phase', 'bankDetails'])->findOrFail($id);
        return view('admin.landowners.print', compact('landowner'));
    }

    public function printList(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $user = auth()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasLandownerAdminPower($context);
        $viewType = $request->input('view_type', 'daily');

        $query = Landowner::with(['branch', 'company', 'phase']);
        if (!$isAdminPower && $user) {
            $this->applyCreatorFilter($query, $user);
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', $request->ids));
        } else {
            if ($viewType === 'daily') {
                $query->whereDate('created_at', now()->toDateString());
            }
            if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                $bVal = (string) $request->branch_id;
                if ($bVal === 'HO' || str_starts_with($bVal, 'HO_')) $query->whereNull('branch_id');
                else $query->where('branch_id', $bVal);
            }
            if ($request->filled('phase_id')) $query->where('phase_id', $request->phase_id);
        }

        $landowners = $query->orderBy('id', 'desc')->get();
        $agentIds = $landowners->pluck('agent_id')->filter()->unique()->values();
        $agentMap = $agentIds->isNotEmpty()
            ? \App\Models\Agent::withTrashed()->whereIn('agent_id', $agentIds)->pluck('full_name', 'agent_id')->toArray()
            : [];

        $userCompany = Company::find($request->company_id ?? ($landowners->first()->company_id ?? 1));

        return view('admin.landowners.print_list', compact('landowners', 'viewType', 'userCompany', 'agentMap'));
    }

    // ==========================================
    // HELPERS: Payload & Multiple Banks Sync
    // ==========================================
    private function buildPayload(Request $request): array
    {
        $maritalStatus = $request->marital_status;
        $spouseName = in_array($maritalStatus, ['Married', 'Other']) ? $request->spouse_name : null;
        $anniversaryDate = ($maritalStatus === 'Married') ? $request->anniversary_date : null;

        $khesraInput = $request->input('khesra_no', []);
        $khataInput  = $request->input('khata', []);
        $rakuwaInput = $request->input('rakuwa', []);
        $chauInput   = $request->input('chauhaddi', []);

        $banks = $request->input('banks', []);
        $firstBank = $banks[0] ?? [];

        return [
            'agent_id'               => $request->agent_id ?: null,
            'phase_id'               => $request->phase_id ?: null,
            'halka'                  => $request->halka,
            'mauze_name'             => $request->mauze_name,
            'thana_no'               => $request->thana_no,
            'jamabandi_old'          => $request->jamabandi_old,
            'jamabandi_computerized' => $request->jamabandi_computerized,
            'agree_date'             => $request->agree_date,

            'land_owner_name'        => $request->land_owner_name,
            'father_name'            => $request->father_name,
            'relation_name'          => $request->father_name,
            'gender'                 => $request->gender,
            'marital_status'         => $maritalStatus,
            'spouse_name'            => $spouseName,
            'anniversary_date'       => $anniversaryDate,
            'lo_dob'                 => $request->lo_dob,
            'lo_aadhar'              => $request->lo_aadhar,
            'lo_pan'                 => $request->lo_pan ? strtoupper($request->lo_pan) : null,
            'mobile1'                => $request->mobile1,
            'mobile2'                => $request->mobile2,
            'email'                  => $request->email,

            'communication_address'  => $this->buildAddressString($request, 'comm'),
            'correspondence_address' => $this->buildAddressString($request, 'corr'),

            'nominee_name'             => $request->nominee_name,
            'nominee_father_name'      => $request->nominee_father_name,
            'nominee_so_do_wo'         => $request->nominee_father_name,
            'nominee_relation'         => $request->nominee_relation,
            'nominee_dob'              => $request->nominee_dob,
            'nominee_mobile'           => $request->nominee_mobile,
            'nominee_alternate_mobile' => $request->nominee_alternate_mobile,
            'nominee_email'            => $request->nominee_email,
            'nominee_aadhar'           => $request->nominee_aadhar,
            'nominee_pan'              => $request->nominee_pan ? strtoupper($request->nominee_pan) : null,
            'nominee_address_json'     => [
                'communication_address'  => $this->buildAddressJson($request, 'nom_comm'),
                'correspondence_address' => $this->buildAddressJson($request, 'nom_corr'),
            ],
            'nominee_address'          => $this->buildAddressString($request, 'nom_comm'),

            'khata' => [
                'old_khata' => $khataInput['old_khata'] ?? $request->old_khata ?? '',
                'new_khata' => $khataInput['new_khata'] ?? $request->new_khata ?? '',
            ],
            'khesra_no' => [
                'old_khesra_no' => $khesraInput['old_khesra_no'] ?? $request->old_khesra_no ?? '',
                'new_khesra_no' => $khesraInput['new_khesra_no'] ?? $request->new_khesra_no ?? '',
            ],
            'rakuwa' => [
                'bigha'      => $rakuwaInput['bigha'] ?? $request->bigha ?? '0',
                'kattha'     => $rakuwaInput['kattha'] ?? $request->kattha ?? '0',
                'dhoor'      => $rakuwaInput['dhoor'] ?? $request->dhoor ?? '0',
                'kanma'      => $rakuwaInput['kanma'] ?? $request->kanma ?? '0',
                'dismil'     => $rakuwaInput['dismil'] ?? $request->dismil ?? '0',
                'squarefeet' => $rakuwaInput['squarefeet'] ?? $request->squarefeet ?? '0',
            ],
            'chauhaddi' => [
                'north' => $chauInput['north'] ?? $request->north ?? '',
                'south' => $chauInput['south'] ?? $request->south ?? '',
                'east'  => $chauInput['east'] ?? $request->east ?? '',
                'west'  => $chauInput['west'] ?? $request->west ?? '',
            ],

            'rate_per_katha'         => $request->rate_per_katha ?? 0,
            'total_land_value'       => $request->total_land_value ?? 0,
            'agent_rate_per_katha'   => $request->agent_rate_per_katha ?? 0,
            'agent_total_land_value' => $request->agent_total_land_value ?? 0,

            // Legacy first bank sync
            'account_name' => $firstBank['account_name'] ?? null,
            'account_no'   => $firstBank['account_no'] ?? null,
            'account_type' => $firstBank['account_type'] ?? null,
            'bank_name'    => $firstBank['bank_name'] ?? null,
            'branch'       => $firstBank['branch'] ?? null,
            'ifsc_code'    => !empty($firstBank['ifsc_code']) ? strtoupper($firstBank['ifsc_code']) : null,
        ];
    }

    private function syncBanks(Request $request, Landowner $landowner, $user): void
    {
        $banks = $request->input('banks', []);
        DB::table('tbl_bank_details')->where('member_id', $landowner->land_owner_id)->delete();

        $creatorCode = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;

        foreach ($banks as $b) {
            if (!empty($b['account_no'])) {
                DB::table('tbl_bank_details')->insert([
                    'company_id'   => $landowner->company_id ?? 1,
                    'branch_id'    => $landowner->branch_id,
                    'member_id'    => $landowner->land_owner_id,
                    'account_name' => $b['account_name'] ?? null,
                    'account_no'   => $b['account_no'] ?? null,
                    'account_type' => $b['account_type'] ?? 'saving',
                    'bank_name'    => $b['bank_name'] ?? null,
                    'branch'       => $b['branch'] ?? null,
                    'ifsc_code'    => !empty($b['ifsc_code']) ? strtoupper($b['ifsc_code']) : null,
                    'created_by'   => $creatorCode,
                    'status'       => $landowner->status === 'active' ? 'active' : 'pending',
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:active,pending,inactive',
        ]);

        $user = auth('sanctum')->user() ?? request()->user();
        $context = $this->getGlobalContext();
        $isAdminPower = $this->hasLandownerAdminPower($context);
        $livePerms = self::getLiveActivePermissions($user);

        $canToggle = $isAdminPower
            || in_array('landowner_approve', $livePerms)
            || in_array('landowner_dir_approve', $livePerms)
            || in_array('landowner_reject', $livePerms)
            || in_array('landowner_dir_reject', $livePerms);

        if (!$canToggle) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to change status.'], 403);
        }

        $lo = Landowner::withTrashed()->findOrFail($id);
        $lo->status = $request->status;

        if ($request->status === 'active') {
            $lo->approved_by = $user->member_id ?? $user->ceo_id ?? $user->director_id ?? (string) $user->id;
        }
        $lo->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Status updated to ' . ucfirst($request->status) . '!',
        ]);
    }
}
