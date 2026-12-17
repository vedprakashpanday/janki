<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Director;
use App\Models\BankDetail;
use Illuminate\Http\Request;
use App\Services\MediaConverterService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DirectorController extends Controller
{
    /**
     * 🛡️ Strict Admin Check (Sirf Developer / Admin ko Permanent Delete milega)
     */
    private function isStrictAdmin($ctx): bool
    {
        if (!$ctx) return false;
        return in_array($ctx->role_level, ['developer', 'admin'], true);
    }

    /**
     * 🛡️ Permission Check using Master Global Context
     */
    private function canDo($ctx, string $permission): bool
    {
        if (!$ctx) return false;

        if ($this->isStrictAdmin($ctx) || $this->hasModuleAdminPower($ctx, 'director')) {
            return true;
        }

        return in_array($permission, $ctx->permissions ?? [], true);
    }

    public function index(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_view')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: View access required.'], 403);
        }

        $query = Director::query();

        // Agar logged-in user khud Director hai toh sirf apni company ke directors dekhe
        if ($ctx->is_director && !empty($ctx->company_id)) {
            $query->where('company_id', $ctx->company_id);
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('director_id', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Director::count();
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        $directors = $query->orderBy('id', 'desc')->get();

        return response()->json([
            "draw"            => intval($request->input('draw', 0)),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "is_admin"        => $this->isStrictAdmin($ctx),
            "data"            => $directors
        ]);
    }

    public function store(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_add')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Add access required.'], 403);
        }

        $isDraft = filter_var($request->input('is_draft', false), FILTER_VALIDATE_BOOLEAN);

        $request->validate([
            'full_name'  => 'required|string|max:255',
            'contact_no' => 'required|string|max:15',
            'aadhar_no'  => 'required|string|max:20',
            'email'      => 'nullable|email|unique:directors,email',
            'password'   => $isDraft ? 'nullable|string|min:4' : 'required|string|min:6',
        ], [
            'full_name.required'  => 'Full Name is mandatory.',
            'contact_no.required' => 'Contact No is mandatory.',
            'aadhar_no.required'  => 'Aadhar Card No is mandatory.',
            'email.email'         => 'Please enter a valid email address.',
            'email.unique'        => 'This email is already registered.',
        ]);

        DB::beginTransaction();
        try {
            $data = $request->except(['_method', 'password', 'banks']);
            $data['director_id'] = $this->generateNextDirectorId();
            $data['company_id'] = $request->input('company_id', $ctx->company_id ?? 1);
            $data['is_draft'] = $isDraft;
            $data['current_step'] = (int) $request->input('current_step', 1);
            $data['same_as_comm_address'] = $request->boolean('same_as_comm_address');
            $data['nom_same_as_comm_address'] = $request->boolean('nom_same_as_comm_address');

            $data['password'] = $request->filled('password')
                ? $request->password
                : 'Dir@' . rand(1000, 9999);

            if (!in_array($data['marital_status'] ?? 'Unmarried', ['Married', 'Other'])) {
                $data['spouse_name'] = null;
            }
            if (($data['marital_status'] ?? 'Unmarried') !== 'Married') {
                $data['anniversary_date'] = null;
            }

            $this->handleFiles($request, $data);

            $director = Director::create($data);

            if ($request->has('banks')) {
                $this->syncBankAccounts($director, $request->input('banks', []), $ctx);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $isDraft ? 'Draft Saved Successfully!' : 'Director Registered Successfully!',
                'data'    => $director->load('bankAccounts'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Director Store Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Something went wrong while saving the record. Please check your inputs.'
            ], 500);
        }
    }

    public function show($id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_view')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied.'], 403);
        }

        $director = Director::with('bankAccounts')->find($id);
        if (!$director) {
            return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $director]);
    }

    public function update(Request $request, $id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_edit')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Edit access required.'], 403);
        }

        $director = Director::find($id);
        if (!$director) {
            return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
        }

        $isDraft = filter_var($request->input('is_draft', false), FILTER_VALIDATE_BOOLEAN);

        $request->validate([
            'full_name'  => 'required|string|max:255',
            'contact_no' => 'required|string|max:15',
            'aadhar_no'  => 'required|string|max:20',
            'email'      => 'nullable|email|unique:directors,email,' . $id,
        ], [
            'full_name.required'  => 'Full Name is mandatory.',
            'contact_no.required' => 'Contact No is mandatory.',
            'aadhar_no.required'  => 'Aadhar Card No is mandatory.',
            'email.email'         => 'Please enter a valid email address.',
            'email.unique'        => 'This email is already registered.',
        ]);

        DB::beginTransaction();
        try {
            $data = $request->except(['_method', 'password', 'banks', 'director_id']);
            $data['is_draft'] = $isDraft;
            $data['current_step'] = (int) $request->input('current_step', $director->current_step);
            $data['same_as_comm_address'] = $request->boolean('same_as_comm_address');
            $data['nom_same_as_comm_address'] = $request->boolean('nom_same_as_comm_address');

            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }

            if (!in_array($data['marital_status'] ?? $director->marital_status, ['Married', 'Other'])) {
                $data['spouse_name'] = null;
            }
            if (($data['marital_status'] ?? $director->marital_status) !== 'Married') {
                $data['anniversary_date'] = null;
            }

            $this->handleFiles($request, $data, $director);

            $director->update($data);

            if ($request->has('banks')) {
                $this->syncBankAccounts($director, $request->input('banks', []), $ctx);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $isDraft ? 'Draft Updated Successfully!' : 'Director Profile Updated Successfully!',
                'data'    => $director->fresh('bankAccounts'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Director Update Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Something went wrong while updating the record.'
            ], 500);
        }
    }

    /**
     * 🔄 Quick Status Toggle (active / inactive / pending)
     */
    public function updateStatus(Request $request, $id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_edit')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Edit access required.'], 403);
        }

        $request->validate(['status' => 'required|in:active,inactive,pending']);

        $director = Director::find($id);
        if (!$director) {
            return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
        }

        $director->status = $request->status;
        $director->save();

        return response()->json([
            'status'     => 'success',
            'message'    => 'Status updated to ' . ucfirst($request->status),
            'new_status' => $director->status
        ]);
    }

    /**
     * 🗑️ Single Soft Delete
     */
    public function destroy($id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_delete')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Delete access required.'], 403);
        }

        $director = Director::find($id);
        if ($director) {
            $director->delete(); // Soft Delete only
        }

        return response()->json(['status' => 'success', 'message' => 'Record moved to trash (Soft Deleted)!']);
    }

    /**
     * 🗑️ Bulk Soft Delete
     */
    public function bulkDelete(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'director_delete')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Delete access required.'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);
        Director::whereIn('id', $request->ids)->delete(); // Soft Delete only

        return response()->json([
            'status'  => 'success',
            'message' => count($request->ids) . ' record(s) soft deleted!'
        ]);
    }

    /**
     * 🔥 Bulk Permanent Delete (SIRF STRICT ADMIN KE LIYE)
     */
    public function bulkDeletePermanent(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->isStrictAdmin($ctx)) {
            return response()->json(['status' => 'error', 'message' => 'Strict Restriction: Only Admin can permanently delete records.'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);

        $directors = Director::withTrashed()->whereIn('id', $request->ids)->get();
        foreach ($directors as $director) {
            $this->deleteDirectorWithAssets($director);
        }

        return response()->json([
            'status'  => 'success',
            'message' => count($directors) . ' record(s) permanently deleted!'
        ]);
    }

    // ==========================================
    // HELPER: SYNC MULTIPLE BANK ACCOUNTS IN tbl_bank_details
    // ==========================================
    private function syncBankAccounts(Director $director, array $banks, $ctx)
    {
        $keptIds = [];
        $createdBy = (string) ($ctx->profile_id ?? auth()->id());

        foreach ($banks as $bank) {
            $accNo = trim($bank['account_no'] ?? '');
            $accName = trim($bank['account_name'] ?? '');
            if ($accNo === '' && $accName === '') continue;

            $payload = [
                'company_id'   => $director->company_id ?? 1,
                'member_id'    => $director->director_id,
                'account_name' => $accName,
                'account_no'   => $accNo,
                'account_type' => $bank['account_type'] ?? 'saving',
                'bank_name'    => $bank['bank_name'] ?? null,
                'branch'       => $bank['branch'] ?? null,
                'ifsc_code'    => isset($bank['ifsc_code']) ? strtoupper(trim($bank['ifsc_code'])) : null,
                'status'       => $bank['status'] ?? 'active',
                'created_by'   => $createdBy,
            ];

            if (!empty($bank['id'])) {
                $existing = BankDetail::where('id', $bank['id'])->where('member_id', $director->director_id)->first();
                if ($existing) {
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                    continue;
                }
            }

            $record = BankDetail::updateOrCreate(
                ['member_id' => $director->director_id, 'account_no' => $accNo],
                $payload
            );
            $keptIds[] = $record->id;
        }

        BankDetail::where('member_id', $director->director_id)->whereNotIn('id', $keptIds)->delete();
    }

    private function deleteDirectorWithAssets(Director $director)
    {
        $fileFields = array_merge($this->getImageFields(), $this->getPdfFields());
        foreach ($fileFields as $field) {
            if ($director->$field && File::exists(public_path($director->$field))) {
                File::delete(public_path($director->$field));
            }
        }
        BankDetail::where('member_id', $director->director_id)->delete();
        $director->forceDelete();
    }

    // ==========================================
    // HELPER METHODS FOR FILE UPLOADS
    // ==========================================
    private function handleFiles($request, &$data, $existingModel = null)
    {
        $converter = new MediaConverterService();
        $uploadPath = 'uploads/directors/';

        if (!File::exists(public_path($uploadPath))) {
            File::makeDirectory(public_path($uploadPath), 0777, true, true);
        }

        foreach ($this->getImageFields() as $field) {
            if ($request->hasFile($field)) {
                $media = $converter->uploadAndConvert($request->file($field));
                if ($media) {
                    $this->deleteOldFile($existingModel, $field);
                    $data[$field] = $media->file_path;
                }
            }
        }

        foreach ($this->getPdfFields() as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path($uploadPath), $fileName);

                $this->deleteOldFile($existingModel, $field);
                $data[$field] = $uploadPath . $fileName;
            }
        }
    }

    private function deleteOldFile($model, $field)
    {
        if ($model && $model->$field && File::exists(public_path($model->$field))) {
            File::delete(public_path($model->$field));
        }
    }

    private function getImageFields()
    {
        return ['passport_photo', 'signature_photo', 'nom_passport_photo', 'nom_signature_photo'];
    }

    private function getPdfFields()
    {
        return [
            'aadhar_pdf',
            'pan_pdf',
            'bank_passbook_pdf',
            'residential_proof_pdf',
            'landmark_doc_pdf',
            'other_doc_pdf',
            'nom_aadhar_pdf',
            'nom_pan_pdf',
            'nom_bank_passbook_pdf',
            'nom_residential_proof_pdf',
            'nom_landmark_doc_pdf',
            'nom_other_doc_pdf'
        ];
    }

    public function getNextId()
    {
        return response()->json([
            'status'  => 'success',
            'next_id' => $this->generateNextDirectorId()
        ]);
    }

    private function generateNextDirectorId()
    {
        $last = Director::withTrashed()->orderBy('id', 'desc')->first();
        if (!$last || empty($last->director_id)) {
            return 'DIR-01';
        }
        $numberPart = preg_replace('/[^0-9]/', '', $last->director_id);
        $nextNumber = (int)$numberPart + 1;
        return 'DIR-' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
    }

    public function getActiveDirectors()
    {
        $directors = Director::where('status', 'active')
            ->select('id', 'full_name', 'director_id')
            ->get();

        return response()->json(['status' => 'success', 'data' => $directors]);
    }
}
