<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Landowner;
use App\Models\Agent;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Phase;
use App\Models\BankDetail; // Agar model ka naam alag ho (e.g. TblBankDetail) to yahan update karein
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class LandownerController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isSuperAdmin = ($user && $user->user_type === 'superadmin');

        $currentCompanyId = session('company_id') ?? ($user ? $user->company_id : 1);
        $currentBranchId = session('branch_id') ?? ($user ? $user->branch_id : null);

        if ($request->ajax()) {
            $query = Landowner::with(['branch.company', 'company', 'phase', 'bankDetails'])
                ->where('company_id', $currentCompanyId);

            if (!$isSuperAdmin && $currentBranchId) {
                $query->where('branch_id', $currentBranchId);
            }

            if ($request->filled('phase_id')) {
                $query->where('phase_id', $request->phase_id);
            }

            if ($request->filled('search_query')) {
                $s = $request->search_query;
                $query->where(function ($q) use ($s) {
                    $q->where('land_owner_name', 'like', "%$s%")
                        ->orWhere('land_owner_id', 'like', "%$s%")
                        ->orWhere('land_id', 'like', "%$s%")
                        ->orWhere('mobile1', 'like', "%$s%")
                        ->orWhere('lo_aadhar', 'like', "%$s%")
                        ->orWhere('mauze_name', 'like', "%$s%")
                        ->orWhere('halka', 'like', "%$s%")
                        ->orWhere('khesra_no->old_khesra_no', 'like', "%$s%")
                        ->orWhere('khesra_no->new_khesra_no', 'like', "%$s%");
                });
            }

            if ($request->filled('date_filter')) {
                $query->whereDate('created_at', $request->date_filter);
            }

            $totalFiltered = $query->count();

            $start = $request->input('start', 0);
            $length = $request->input('length', 10);

            $data = $query->latest()->skip($start)->take($length)->get();

            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => Landowner::where('company_id', $currentCompanyId)->count(),
                'recordsFiltered' => $totalFiltered,
                'data' => $data
            ]);
        }

        $agents = Agent::where('company_id', $currentCompanyId)->get();
        $phases = Phase::where('company_id', $currentCompanyId)
            ->when(!$isSuperAdmin && $currentBranchId, fn($q) => $q->where('branch_id', $currentBranchId))
            ->get();

        $branches = $isSuperAdmin
            ? Branch::where('company_id', $currentCompanyId)->get()
            : Branch::where('id', $currentBranchId)->get();

        $company = Company::find($currentCompanyId);
        $companyCode = $company ? $company->company_code : 'ABDPL';

        $branchObj = Branch::find($currentBranchId) ?? $branches->first();
        $branchCode = $branchObj ? $branchObj->branch_code : 'H';

        $nextOwnerId = $this->generateNextCode('land_owner_id', $companyCode, $branchCode, 'LO');
        $nextLandId = $this->generateNextCode('land_id', $companyCode, $branchCode, 'LI');

        return view('admin.landowners.index', compact(
            'agents',
            'phases',
            'branches',
            'nextOwnerId',
            'nextLandId',
            'isSuperAdmin',
            'currentCompanyId',
            'currentBranchId'
        ));
    }

    public function directory(Request $request)
    {
        $user = Auth::user();
        $isSuperAdmin = ($user && $user->user_type === 'superadmin');
        $currentCompanyId = session('company_id') ?? ($user ? $user->company_id : 1);
        $currentBranchId = session('branch_id') ?? ($user ? $user->branch_id : null);

        $agents = Agent::where('company_id', $currentCompanyId)->get();
        $phases = Phase::where('company_id', $currentCompanyId)
            ->when(!$isSuperAdmin && $currentBranchId, fn($q) => $q->where('branch_id', $currentBranchId))
            ->get();

        $branches = $isSuperAdmin
            ? Branch::where('company_id', $currentCompanyId)->get()
            : Branch::where('id', $currentBranchId)->get();

        $company = Company::find($currentCompanyId);
        $companyCode = $company ? $company->company_code : 'ABDPL';
        $branchObj = Branch::find($currentBranchId) ?? $branches->first();
        $branchCode = $branchObj ? $branchObj->branch_code : 'H';

        $nextOwnerId = $this->generateNextCode('land_owner_id', $companyCode, $branchCode, 'LO');
        $nextLandId = $this->generateNextCode('land_id', $companyCode, $branchCode, 'LI');

        return view('admin.landowners.directory', compact(
            'agents',
            'phases',
            'branches',
            'nextOwnerId',
            'nextLandId',
            'isSuperAdmin',
            'currentCompanyId',
            'currentBranchId'
        ));
    }

    public function getNextIds(Request $request)
    {
        $user = Auth::user();
        $currentCompanyId = session('company_id') ?? ($user ? $user->company_id : 1);
        $branchId = $request->branch_id ?? session('branch_id') ?? ($user ? $user->branch_id : null);

        $company = Company::find($currentCompanyId);
        $companyCode = $company ? $company->company_code : 'ABDPL';

        $branchObj = Branch::find($branchId);
        $branchCode = $branchObj ? $branchObj->branch_code : 'H';

        $nextOwnerId = $this->generateNextCode('land_owner_id', $companyCode, $branchCode, 'LO');
        $nextLandId = $this->generateNextCode('land_id', $companyCode, $branchCode, 'LI');

        return response()->json([
            'nextOwnerId' => $nextOwnerId,
            'nextLandId' => $nextLandId
        ]);
    }

    private function generateNextCode($column, $companyCode, $branchCode, $type)
    {
        $prefix = "{$companyCode}-{$branchCode}-{$type}/";
        $latestRecord = Landowner::where($column, 'like', $prefix . '%')
            ->orderByRaw('LENGTH(' . $column . ') DESC')
            ->orderBy($column, 'DESC')
            ->first();

        $nextNum = 1;
        if ($latestRecord && $latestRecord->$column) {
            $parts = explode('/', $latestRecord->$column);
            $lastNum = intval(end($parts));
            $nextNum = $lastNum + 1;
        }
        return $prefix . str_pad($nextNum, 2, '0', STR_PAD_LEFT);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'land_owner_name' => 'required|string|max:255',
            'mobile1' => 'required|string|max:20',
            'branch_id' => 'required|exists:branches,id',
            'banks.*.account_no' => 'nullable|distinct|unique:tbl_bank_details,account_no',
        ], [
            'banks.*.account_no.distinct' => 'Duplicate account numbers entered in bank details.',
            'banks.*.account_no.unique' => 'One of the entered Bank Account Numbers already exists in the system.',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $currentCompanyId = session('company_id') ?? ($user ? $user->company_id : 1);
            $branchId = $request->branch_id;

            $company = Company::find($currentCompanyId);
            $companyCode = $company ? $company->company_code : 'ABDPL';
            $branchObj = Branch::find($branchId);
            $branchCode = $branchObj ? $branchObj->branch_code : 'H';

            $landOwnerId = $this->generateNextCode('land_owner_id', $companyCode, $branchCode, 'LO');
            $landId = $this->generateNextCode('land_id', $companyCode, $branchCode, 'LI');

            $data = $this->prepareData($request, null);
            $data['company_id'] = $currentCompanyId;
            $data['branch_id'] = $branchId;
            $data['land_owner_id'] = $landOwnerId;
            $data['land_id'] = $landId;
            $data['created_by'] = $user ? ($user->user_id ?? $user->name) : 'Admin';
            $data['status'] = 'active';

            $landowner = Landowner::create($data);

            // Multiple Banks Save in tbl_bank_details
            $this->syncBankDetails($request, $landowner, $user);

            DB::commit();
            return response()->json([
                'status' => 'success',
                'message' => "Landowner Registered! ID: {$landOwnerId} | Land ID: {$landId}"
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $landowner = Landowner::with(['branch.company', 'company', 'phase', 'bankDetails'])->findOrFail($id);
        return response()->json($landowner);
    }

    public function update(Request $request, $id)
    {
        $landowner = Landowner::findOrFail($id);
        $existingBankIds = BankDetail::where('member_id', $landowner->land_owner_id)->pluck('id')->toArray();

        $validator = Validator::make($request->all(), [
            'land_owner_name' => 'required|string|max:255',
            'mobile1' => 'required|string|max:20',
            'banks.*.account_no' => [
                'nullable',
                'distinct',
                function ($attribute, $value, $fail) use ($existingBankIds) {
                    if ($value) {
                        $exists = BankDetail::where('account_no', $value)
                            ->whereNotIn('id', $existingBankIds)
                            ->exists();
                        if ($exists) {
                            $fail("Account number {$value} already exists in another record.");
                        }
                    }
                }
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $data = $this->prepareData($request, $landowner);
            $landowner->update($data);

            // Sync Multiple Banks in tbl_bank_details
            $this->syncBankDetails($request, $landowner, $user);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Landowner details updated successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $landowner = Landowner::findOrFail($id);
        $files = [
            'lo_photo', 'lo_aadhar_front', 'lo_aadhar_back', 'lo_pan_file',
            'nominee_photo', 'nominee_aadhar_front', 'nominee_aadhar_back', 'nominee_pan_file',
            'khatiyan_file', 'kewala_file', 'rasi_file', 'vamsawali_file', 'agreement_file'
        ];
        foreach ($files as $f) {
            if ($landowner->$f && File::exists(public_path($landowner->$f))) {
                File::delete(public_path($landowner->$f));
            }
        }

        BankDetail::where('member_id', $landowner->land_owner_id)->delete();
        $landowner->delete();

        return response()->json(['status' => 'success', 'message' => 'Record deleted successfully!']);
    }

    public function print($id)
    {
        $landowner = Landowner::with(['branch', 'company', 'phase', 'bankDetails'])->findOrFail($id);
        return view('admin.landowners.print', compact('landowner'));
    }

    /**
     * Save/Sync Multiple Banks into tbl_bank_details
     */
    private function syncBankDetails(Request $request, Landowner $landowner, $user)
    {
        $banks = $request->input('banks', []);

        // Purane bank records clear karke fresh valid banks insert karein
        BankDetail::where('member_id', $landowner->land_owner_id)->delete();

        $createdBy = $user ? ($user->user_id ?? $user->name) : 'Admin';
        $firstBank = null;

        foreach ($banks as $bank) {
            // Agar poora bank block khali hai to skip karein
            if (
                empty($bank['account_name']) &&
                empty($bank['account_no']) &&
                empty($bank['bank_name']) &&
                empty($bank['ifsc_code'])
            ) {
                continue;
            }

            if (!$firstBank) {
                $firstBank = $bank;
            }

            BankDetail::create([
                'company_id'   => $landowner->company_id,
                'branch_id'    => $landowner->branch_id,
                'member_id'    => $landowner->land_owner_id,
                'account_name' => $bank['account_name'] ?? null,
                'account_no'   => $bank['account_no'] ?? null,
                'account_type' => $bank['account_type'] ?? 'saving',
                'bank_name'    => $bank['bank_name'] ?? null,
                'branch'       => $bank['branch'] ?? null,
                'ifsc_code'    => isset($bank['ifsc_code']) ? strtoupper($bank['ifsc_code']) : null,
                'created_by'   => $createdBy,
                'status'       => 'active',
            ]);
        }

        // Backward compatibility: Landowner table ke legacy bank columns me pehla bank sync rakhein
        $landowner->update([
            'account_name' => $firstBank['account_name'] ?? null,
            'account_no'   => $firstBank['account_no'] ?? null,
            'account_type' => $firstBank['account_type'] ?? null,
            'bank_name'    => $firstBank['bank_name'] ?? null,
            'branch'       => $firstBank['branch'] ?? null,
            'ifsc_code'    => isset($firstBank['ifsc_code']) ? strtoupper($firstBank['ifsc_code']) : null,
        ]);
    }

    private function prepareData(Request $request, $existingRecord = null)
    {
        $maritalStatus = $request->marital_status;
        $spouseName = in_array($maritalStatus, ['Married', 'Other']) ? $request->spouse_name : null;
        $anniversaryDate = ($maritalStatus === 'Married') ? $request->anniversary_date : null;

        $data = [
            'agent_id' => $request->agent_id,
            'phase_id' => $request->phase_id,
            'halka' => $request->halka,
            'mauze_name' => $request->mauze_name,
            'thana_no' => $request->thana_no,
            'jamabandi_old' => $request->jamabandi_old,
            'jamabandi_computerized' => $request->jamabandi_computerized,

            // Personal Info
            'land_owner_name' => $request->land_owner_name,
            'father_name' => $request->father_name,
            'gender' => $request->gender,
            'marital_status' => $maritalStatus,
            'spouse_name' => $spouseName,
            'anniversary_date' => $anniversaryDate,
            'lo_dob' => $request->lo_dob,
            'lo_aadhar' => $request->lo_aadhar,
            'lo_pan' => $request->lo_pan ? strtoupper($request->lo_pan) : null,
            'mobile1' => $request->mobile1,
            'mobile2' => $request->mobile2,
            'email' => $request->email,
            'communication_address' => $request->communication_address,
            'correspondence_address' => $request->correspondence_address,

            // Nominee Info
            'nominee_name' => $request->nominee_name,
            'nominee_so_do_wo' => $request->nominee_so_do_wo,
            'nominee_relation' => $request->nominee_relation,
            'nominee_dob' => $request->nominee_dob,
            'nominee_aadhar' => $request->nominee_aadhar,
            'nominee_pan' => $request->nominee_pan ? strtoupper($request->nominee_pan) : null,
            'nominee_mobile' => $request->nominee_mobile,
            'nominee_email' => $request->nominee_email,

            // Land Measurements (JSON)
            'khesra_no' => [
                'old_khesra_no' => $request->old_khesra_no ?? '',
                'new_khesra_no' => $request->new_khesra_no ?? '',
            ],
            'khata' => [
                'old_khata' => $request->old_khata ?? '',
                'new_khata' => $request->new_khata ?? '',
            ],
            'rakuwa' => [
                'bigha' => $request->bigha ?? '0',
                'kattha' => $request->kattha ?? '0',
                'dhoor' => $request->dhoor ?? '0',
                'kanma' => $request->kanma ?? '0',
                'dismil' => $request->dismil ?? '0',
                'squarefeet' => $request->squarefeet ?? '0',
            ],
            'chauhaddi' => [
                'north' => $request->north ?? '',
                'south' => $request->south ?? '',
                'east' => $request->east ?? '',
                'west' => $request->west ?? '',
            ],

            // Financials
            'rate_per_katha' => $request->rate_per_katha ?? 0,
            'total_land_value' => $request->total_land_value ?? 0,
            'agent_rate_per_katha' => $request->agent_rate_per_katha ?? 0,
            'agent_total_land_value' => $request->agent_total_land_value ?? 0,
        ];

        $fileFields = [
            'lo_photo' => 'uploads/landowners/photos',
            'lo_aadhar_front' => 'uploads/landowners/kyc',
            'lo_aadhar_back' => 'uploads/landowners/kyc',
            'lo_pan_file' => 'uploads/landowners/kyc',
            'nominee_photo' => 'uploads/landowners/nominee',
            'nominee_aadhar_front' => 'uploads/landowners/nominee',
            'nominee_aadhar_back' => 'uploads/landowners/nominee',
            'nominee_pan_file' => 'uploads/landowners/nominee',
            'khatiyan_file' => 'uploads/landowners/docs',
            'kewala_file' => 'uploads/landowners/docs',
            'rasi_file' => 'uploads/landowners/docs',
            'vamsawali_file' => 'uploads/landowners/docs',
            'agreement_file' => 'uploads/landowners/docs',
        ];

        foreach ($fileFields as $field => $folder) {
            if ($request->hasFile($field)) {
                if ($existingRecord && $existingRecord->$field && File::exists(public_path($existingRecord->$field))) {
                    File::delete(public_path($existingRecord->$field));
                }
                $file = $request->file($field);
                $filename = time() . '_' . uniqid() . '_' . $field . '.' . $file->getClientOriginalExtension();
                if (!File::exists(public_path($folder))) {
                    File::makeDirectory(public_path($folder), 0777, true, true);
                }
                $file->move(public_path($folder), $filename);
                $data[$field] = $folder . '/' . $filename;
            }
        }

        return $data;
    }
}