<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use App\Models\BankDetail;
use Illuminate\Http\Request;
use App\Services\MediaConverterService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SuperAdminController extends Controller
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

        // 1. Strict Admin / Developer / Module-Scoped God Bypass
        if ($this->isStrictAdmin($ctx) || $this->hasModuleAdminPower($ctx, 'super_admin')) {
            return true;
        }

        // 2. Live 4-Layer Permissions Check
        return in_array($permission, $ctx->permissions ?? [], true);
    }

    public function index(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'super_admin_view')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: View access required.'], 403);
        }

        $query = SuperAdmin::query();

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('ceo_id', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $totalData = SuperAdmin::count();
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        $admins = $query->orderBy('id', 'desc')->get();

        return response()->json([
            "draw"            => intval($request->input('draw', 0)),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "is_admin"        => $this->isStrictAdmin($ctx),
            "data"            => $admins
        ]);
    }

    public function store(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'super_admin_add')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Add access required.'], 403);
        }

        $isDraft = filter_var($request->input('is_draft', false), FILTER_VALIDATE_BOOLEAN);

        $request->validate([
            'full_name'  => 'required|string|max:255',
            'contact_no' => 'required|string|max:15',
            'aadhar_no'  => 'required|string|max:20',
            'email'      => 'nullable|email|unique:super_admins,email',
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
            $data['ceo_id'] = $this->generateNextCeoId();
            $data['company_id'] = $request->input('company_id', $ctx->company_id ?? 1);
            $data['is_draft'] = $isDraft;
            $data['current_step'] = (int) $request->input('current_step', 1);
            $data['same_as_comm_address'] = $request->boolean('same_as_comm_address');
            $data['nom_same_as_comm_address'] = $request->boolean('nom_same_as_comm_address');

            $data['password'] = $request->filled('password')
                ? $request->password
                : 'Ceo@' . rand(1000, 9999);

            if (!in_array($data['marital_status'] ?? 'Unmarried', ['Married', 'Other'])) {
                $data['spouse_name'] = null;
            }
            if (($data['marital_status'] ?? 'Unmarried') !== 'Married') {
                $data['anniversary_date'] = null;
            }

            $this->handleFiles($request, $data);

            $admin = SuperAdmin::create($data);

            if ($request->has('banks')) {
                $this->syncBankAccounts($admin, $request->input('banks', []), $ctx);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $isDraft ? 'Draft Saved Successfully!' : 'Super Admin (CEO) Registered Successfully!',
                'data'    => $admin->load('bankAccounts'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SuperAdmin Store Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Something went wrong while saving the record. Please check your inputs.'
            ], 500);
        }
    }

    public function show($id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'super_admin_view')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied.'], 403);
        }

        $admin = SuperAdmin::with('bankAccounts')->find($id);
        if (!$admin) {
            return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $admin]);
    }

    public function update(Request $request, $id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'super_admin_edit')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Edit access required.'], 403);
        }

        $admin = SuperAdmin::find($id);
        if (!$admin) {
            return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
        }

        $isDraft = filter_var($request->input('is_draft', false), FILTER_VALIDATE_BOOLEAN);

        $request->validate([
            'full_name'  => 'required|string|max:255',
            'contact_no' => 'required|string|max:15',
            'aadhar_no'  => 'required|string|max:20',
            'email'      => 'nullable|email|unique:super_admins,email,' . $id,
        ], [
            'full_name.required'  => 'Full Name is mandatory.',
            'contact_no.required' => 'Contact No is mandatory.',
            'aadhar_no.required'  => 'Aadhar Card No is mandatory.',
            'email.email'         => 'Please enter a valid email address.',
            'email.unique'        => 'This email is already registered.',
        ]);

        DB::beginTransaction();
        try {
            $data = $request->except(['_method', 'password', 'banks', 'ceo_id']);
            $data['is_draft'] = $isDraft;
            $data['current_step'] = (int) $request->input('current_step', $admin->current_step);
            $data['same_as_comm_address'] = $request->boolean('same_as_comm_address');
            $data['nom_same_as_comm_address'] = $request->boolean('nom_same_as_comm_address');

            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }

            if (!in_array($data['marital_status'] ?? $admin->marital_status, ['Married', 'Other'])) {
                $data['spouse_name'] = null;
            }
            if (($data['marital_status'] ?? $admin->marital_status) !== 'Married') {
                $data['anniversary_date'] = null;
            }

            $this->handleFiles($request, $data, $admin);

            $admin->update($data);

            if ($request->has('banks')) {
                $this->syncBankAccounts($admin, $request->input('banks', []), $ctx);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $isDraft ? 'Draft Updated Successfully!' : 'Super Admin (CEO) Updated Successfully!',
                'data'    => $admin->fresh('bankAccounts'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SuperAdmin Update Error: ' . $e->getMessage());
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
        if (!$this->canDo($ctx, 'super_admin_edit')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Edit access required.'], 403);
        }

        $request->validate(['status' => 'required|in:active,inactive,pending']);

        $admin = SuperAdmin::find($id);
        if (!$admin) {
            return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
        }

        $admin->status = $request->status;
        $admin->save();

        return response()->json([
            'status'     => 'success',
            'message'    => 'Status updated to ' . ucfirst($request->status),
            'new_status' => $admin->status
        ]);
    }

    /**
     * 🗑️ Single Soft Delete
     */
    public function destroy($id)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'super_admin_delete')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Delete access required.'], 403);
        }

        $admin = SuperAdmin::find($id);
        if ($admin) {
            $admin->delete(); // Soft Delete only
        }

        return response()->json(['status' => 'success', 'message' => 'Record moved to trash (Soft Deleted)!']);
    }

    /**
     * 🗑️ Bulk Soft Delete
     */
    public function bulkDelete(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$this->canDo($ctx, 'super_admin_delete')) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied: Delete access required.'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);
        SuperAdmin::whereIn('id', $request->ids)->delete(); // Soft Delete only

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

        $admins = SuperAdmin::withTrashed()->whereIn('id', $request->ids)->get();
        foreach ($admins as $admin) {
            $this->deleteAdminWithAssets($admin);
        }

        return response()->json([
            'status'  => 'success',
            'message' => count($admins) . ' record(s) permanently deleted!'
        ]);
    }

    // ==========================================
    // HELPER: SYNC MULTIPLE BANK ACCOUNTS IN tbl_bank_details
    // ==========================================
    private function syncBankAccounts(SuperAdmin $admin, array $banks, $ctx)
    {
        $keptIds = [];
        $createdBy = (string) ($ctx->profile_id ?? auth()->id());

        foreach ($banks as $bank) {
            $accNo = trim($bank['account_no'] ?? '');
            $accName = trim($bank['account_name'] ?? '');
            if ($accNo === '' && $accName === '') continue;

            $payload = [
                'company_id'   => $admin->company_id ?? 1,
                'member_id'    => $admin->ceo_id,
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
                $existing = BankDetail::where('id', $bank['id'])->where('member_id', $admin->ceo_id)->first();
                if ($existing) {
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                    continue;
                }
            }

            $record = BankDetail::updateOrCreate(
                ['member_id' => $admin->ceo_id, 'account_no' => $accNo],
                $payload
            );
            $keptIds[] = $record->id;
        }

        BankDetail::where('member_id', $admin->ceo_id)->whereNotIn('id', $keptIds)->delete();
    }

    private function deleteAdminWithAssets(SuperAdmin $admin)
    {
        $fileFields = array_merge($this->getImageFields(), $this->getPdfFields());
        foreach ($fileFields as $field) {
            if ($admin->$field && File::exists(public_path($admin->$field))) {
                File::delete(public_path($admin->$field));
            }
        }
        BankDetail::where('member_id', $admin->ceo_id)->delete();
        $admin->forceDelete();
    }

    // ==========================================
    // HELPER METHODS FOR FILE UPLOADS
    // ==========================================
    private function handleFiles($request, &$data, $existingModel = null)
    {
        $converter = new MediaConverterService();
        $uploadPath = 'uploads/super_admins/';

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
            'next_id' => $this->generateNextCeoId()
        ]);
    }

    private function generateNextCeoId()
    {
        $lastAdmin = SuperAdmin::withTrashed()->orderBy('id', 'desc')->first();
        if (!$lastAdmin || empty($lastAdmin->ceo_id)) {
            return 'CEO-01';
        }
        $numberPart = preg_replace('/[^0-9]/', '', $lastAdmin->ceo_id);
        $nextNumber = (int)$numberPart + 1;
        return 'CEO-' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
    }
}
