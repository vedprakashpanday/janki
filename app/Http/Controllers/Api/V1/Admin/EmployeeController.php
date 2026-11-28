<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeBankDetail;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Designation;
use App\Models\ServiceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\MediaConverterService;

class EmployeeController extends Controller
{
    protected $mediaConverter;

    public function __construct(MediaConverterService $mediaConverter)
    {
        $this->mediaConverter = $mediaConverter;
    }

  private function generateSmartEmployeeId($companyId)
{
    $companyCode = 'ABDPL';
    if ($companyId) {
        $company = Company::find($companyId);
        if ($company && !empty($company->company_code)) {
            $companyCode = $company->company_code;
        }
    }
    $prefix = $companyCode . '-A/';
    $lastEmp = Employee::where('member_id', 'LIKE', $prefix . '%')
        ->orderByRaw('CAST(SUBSTRING_INDEX(member_id, "/", -1) AS UNSIGNED) DESC')
        ->first();

    $nextSeq = 7;
    if ($lastEmp) {
        $parts = explode('/', $lastEmp->member_id);
        $lastSeq = (int) end($parts);
        if ($lastSeq >= 7) {
            $nextSeq = $lastSeq + 1;
        }
    }
    return $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
}
    private function resequenceCompanyEmployees($companyId)
{
        if (!$companyId) return;

        $companyCode = 'MST';
        $company = Company::find($companyId);
        if ($company) $companyCode = $company->company_code;

        $prefix = $companyCode . '-A/';
        $svcPrefix = $companyCode . '-A/SVC/';

        // 🔥 FIX: 0001 se 0006 sequence wale employees ko skip karne ke liye NOT LIKE use kiya hai
        $employees = Employee::where('company_id', $companyId)
            ->where(function ($q) {
                for ($i = 1; $i <= 6; $i++) {
                    $suffix = str_pad($i, 4, '0', STR_PAD_LEFT); // 0001, 0002... 0006
                    $q->where('member_id', 'NOT LIKE', '%' . $suffix);
                }
            })
            ->orderBy('doj', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $updates = [];
        $seq = 7; // Sequence 7 se hi shuru hogi, un-shuffled IDs safely ignored rahengi

            foreach ($employees as $emp) {
                $newMemberId = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
                $newServiceId = $svcPrefix . str_pad($seq, 4, '0', STR_PAD_LEFT);

                if ($emp->member_id !== $newMemberId) {
                    $expectedOldServiceId = str_replace('-A/', '-A/SVC/', $emp->member_id);
                    $shouldUpdateServiceId = ($emp->service_id === $expectedOldServiceId);

                    $updates[] = [
                        'id' => $emp->id,
                        'old_member_id' => $emp->member_id,
                        'new_member_id' => $newMemberId,
                        'new_service_id' => $shouldUpdateServiceId ? $newServiceId : $emp->service_id,
                        'temp_member_id' => 'TMP-' . $emp->id . '-' . time() . rand(10, 99)
                    ];
                }
                $seq++;
            }

            foreach ($updates as $up) {
                $old = $up['old_member_id'];
                $tmp = $up['temp_member_id'];

                EmployeeBankDetail::where('member_id', $old)->update(['member_id' => $tmp]);
                ServiceRecord::where('member_id', $old)->update(['member_id' => $tmp]);
                \App\Models\EmployeeLogin::where('user_id', $old)->update(['user_id' => $tmp]);
                DB::table('adm_regist')->where('id', $up['id'])->update(['member_id' => $tmp]);
            }

            foreach ($updates as $up) {
                $tmp = $up['temp_member_id'];
                $newMem = $up['new_member_id'];
                $newSvc = $up['new_service_id'];

                EmployeeBankDetail::where('member_id', $tmp)->update(['member_id' => $newMem]);
                ServiceRecord::where('member_id', $tmp)->update([
                    'member_id' => $newMem,
                    'service_id' => $newSvc
                ]);
                \App\Models\EmployeeLogin::where('user_id', $tmp)->update(['user_id' => $newMem]);
                DB::table('adm_regist')->where('id', $up['id'])->update([
                    'member_id' => $newMem,
                    'service_id' => $newSvc
                ]);
            }
}

   public function index(Request $request)
    {
        $context = $this->getGlobalContext();

        $query = Employee::with([
            'company' => function ($q) { $q->where('status', 'active'); },
            'branch' => function ($q) { $q->where('branch_status', 'active'); },
            'department' => function ($q) { $q->where('status', 'active'); },
            'designation',
            'bankDetails' 
        ]);

    // 🔥 BYPASS AUR ACCESS LOGIC 🔥
        if (!$context->is_god) { 
            $userPerms = $context->permissions ?? [];

            if (!in_array('employee_view', $userPerms) && !in_array('emp_dir_view', $userPerms)) {
                return response()->json([
                    "draw" => intval($request->input('draw')),
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => []
                ]);
            }

            if ($context->is_director) {
                // Director apni puri company dekh sakta hai
                $query->where('company_id', $context->company_id);
            } else {
                // 🔥 EXACT FIX: Ab employee ko kewal wahi data dikhega jisme created_by me uski ID ho.
                $userId = auth()->id(); 
                
                $query->where('created_by', $userId);
                
                // Scoping location based
                if ($context->is_employee) {
                    $query->where('company_id', $context->company_id)
                          ->where('branch_id', $context->branch_id);
                }
            }
        }

        // ==========================================
        // 🔥 MAIN FIX: Time Scope Filter Sabke Liye 🔥
        // Ye God block se bahar hai, isliye CEO ko bhi Employee Management page par 
        // sirf aaj ka data dikhega aur Directory page par poora data dikhega.
        // ==========================================
        if ($request->input('time_scope') !== 'all_time') {
            $today = \Carbon\Carbon::today()->toDateString();
            $query->whereDate('created_at', $today);
        }
        
       
        

        // --- Niche ka code aapka same rahega (Company, Branch filters etc.) ---
        if ($request->filled('company_ids')) {
            $query->whereIn('company_id', explode(',', $request->company_ids));
        } elseif ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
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
                if (count($normalBranchIds) > 0) {
                    $q->whereIn('branch_id', $normalBranchIds);
                }
                if (count($hoCompanyIds) > 0) {
                    $q->orWhere(function ($subQ) use ($hoCompanyIds) {
                        $subQ->whereIn('company_id', $hoCompanyIds)->whereNull('branch_id');
                    });
                }
            });
        } // 👇 3. BAS IS ELSEIF KO UPDATE KARNA HAI 👇
        elseif ($request->filled('branch_id')) {
            // Agar branch_id "HO" ya "HO_xx" aati hai (hamare TA form se)
            if ($request->branch_id === 'HO' || str_starts_with($request->branch_id, 'HO_')) {
                $query->where(function ($q) {
                    $q->whereNull('branch_id')->orWhere('branch_id', '');
                });
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        // if ($request->filled('department_ids')) {
        //     $query->whereIn('department_id', explode(',', $request->department_ids));
        // }
        // if ($request->filled('designation_ids')) {
        //     $query->whereIn('designation_id', explode(',', $request->designation_ids));
        // }

       // 4. Department ID filter (Multi-Select Support)
        if ($request->filled('department_ids')) {
            $query->whereIn('department_id', explode(',', $request->department_ids));
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // 5. Designation ID filter (Multi-Select Support)
        if ($request->filled('designation_ids')) {
            $query->whereIn('designation_id', explode(',', $request->designation_ids));
        } elseif ($request->filled('designation_id')) {
            $query->where('designation_id', $request->designation_id);
        }

          // 🔥 NAYA: Status filter support (Agar frontend se status aaye toh filter kare)
        if ($request->filled('status')) {
            $query->where('emp_status', $request->status);
        }

        // Uske baad aapka existing data fetch karne ka code hoga
        $employees = $query->get();

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('member_id', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%");
            });
        }

        $totalData = Employee::count();
        $totalFiltered = $query->count();

       // 🔥 BUG FIX: Limit tabhi lage jab datatable khud request kare (serverSide ke liye)
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->orderBy('doj', 'desc')->get()
        ]);
    }

    private function uploadFile($file, $prefix)
    {
        if (!$file) return null;
        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp'])) {
            $mediaRecord = $this->mediaConverter->uploadAndConvert($file);
            return $mediaRecord ? $mediaRecord->file_path : null;
        } else {
            $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
            $file->move(public_path('uploads/employees'), $filename);
            return 'uploads/employees/' . $filename;
        }
    }

    public function store(Request $request)
    {
        $request->validate([
                    'nom_signature_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|min:5|max:20',
                                ], [
                                    'nom_signature_photo.image' => 'Nominee signature sirf image format me hona chahiye.',
                                    'nom_signature_photo.min'   => 'Nominee signature kam se kam 5 KB ka hona chahiye.',
                                    'nom_signature_photo.max'   => 'Nominee signature maximum 20 KB tak hi allow hai.',
                                ]);
        DB::beginTransaction();
        try {
            $context = $this->getGlobalContext();
            $companyId = $request->company_id;
            $branchId = $request->branch_id;

            if (!$context->is_god) {
                if ($context->is_director) {
                    $companyId = $context->company_id;
                } elseif ($context->is_employee) {
                    $companyId = $context->company_id;
                    $branchId = $context->branch_id;
                }
            }
            
            $hasDirect = $context->is_god;
            if (!$hasDirect && method_exists(auth()->user(), 'getAllPermissions')) {
                $perms = auth()->user()->getAllPermissions()->pluck('name')->toArray();
                if (in_array('employee_add_direct', $perms) || in_array('emp_dir_add_direct', $perms) || in_array('emp_dir_add', $perms) || in_array('employee_add', $perms)) {
                    $hasDirect = true;
                }
            }

            $finalStatus = $hasDirect ? ($request->emp_status ?? 'active') : 'pending';

            // ==========================================
            // 🔥 NAYA: COMPANY ROW LOCK & ID GENERATION (FIFO QUEUE)
            // ==========================================
            $lockedCompany = Company::where('id', $companyId)->lockForUpdate()->first();
            $companyCode = $lockedCompany ? $lockedCompany->company_code : 'MST';
            $prefix = $companyCode . '-A/';

            // Naya sequential ID nikalein
            $lastEmp = Employee::where('member_id', 'LIKE', $prefix . '%')
                ->orderByRaw('LENGTH(member_id) DESC')
                ->orderBy('member_id', 'desc')
                ->first();
                
            $nextSeq = 7;
            if ($lastEmp) {
                $lastSeq = (int) str_replace($prefix, '', $lastEmp->member_id);
                if ($lastSeq >= 7) $nextSeq = $lastSeq + 1;
            }
            
           $memberId = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $serviceId = str_replace('-A/', '-A/SVC/', $memberId); // Default fresh ID
            
            // ==========================================
            // 🔥 TRANSFER / RE-JOIN: PURANI SERVICE ID CARRY FORWARD
            // ==========================================
            $oldEmp = null;
            if ($request->is_transfer == '1' && $request->transfer_old_id) {
                $oldEmp = Employee::find($request->transfer_old_id);
                if ($oldEmp) {
                    // Agar purane employee ke paas service_id hai, toh wahi carry forward hogi
                    // Agar kisi purane data mein service_id null thi, toh uski member_id se banakar carry forward karenge
                    $serviceId = !empty($oldEmp->service_id) 
                        ? $oldEmp->service_id 
                        : str_replace('-A/', '-A/SVC/', $oldEmp->member_id);

                    $transferDate = (!empty($request->doj) && $request->doj !== $oldEmp->doj)
                        ? $request->doj
                        : now('Asia/Kolkata')->format('Y-m-d');

                    // 1. Purane Employee record (adm_regist) ko update karein
                   $transferDate = (!empty($request->doj) && $request->doj !== $oldEmp->doj)
                        ? $request->doj
                        : now('Asia/Kolkata')->format('Y-m-d');

                    // 1. Purane Employee record (adm_regist) ko update karein
                    $oldEmp->emp_status = 'transferred';
                    $oldEmp->employment_stage = 'Transferred';
                    $oldEmp->d_o_l = $transferDate;
                    $oldEmp->transferred_to_company = $companyId ?: null;
                    $oldEmp->save();

                    // Naye record ki DOJ bhi transfer date set karein
                    $request->merge(['doj' => $transferDate]);

                    // Naye record ki DOJ bhi transfer date set karein
                    $request->merge(['doj' => $transferDate]);
                    
                    // 2. Purane ServiceRecord ko close karein (taaki timeline mein TO date set ho jaye)
                    $lastSvc = ServiceRecord::where('user_id', $oldEmp->id)
                        ->whereNull('date_of_leaving')
                        ->orderBy('id', 'desc')
                        ->first();
                        
                    if ($lastSvc) {
                       $lastSvc->update(['status' => 'transferred', 'date_of_leaving' => $transferDate]);
                    }
                }
            }
            // ==========================================

            $firstName = explode(' ', $request->full_name)[0];
            $namePart = ucfirst(strtolower(substr($firstName, 0, 3)));
            $aadharPart = substr(preg_replace('/\D/', '', $request->aadhar_no ?? '0000'), -4);
            $password = $namePart . '@' . $aadharPart;

            $employeeData = $request->except(['account_name', 'account_no', 'account_type', 'bank_name', 'bank_branch', 'branch', 'ifsc_code', 'is_transfer', 'transfer_old_id']);
            unset($employeeData['bank_branch']);
            unset($employeeData['branch']);
            
            if ($request->marital_status === 'Unmarried') {
                    $employeeData['anniversary_date'] = null;
                    $employeeData['spouse_name'] = null;
                } elseif ($request->marital_status === 'Other') {
                    $employeeData['anniversary_date'] = null;
                    // Yahan spouse_name ko null NAHI kar rahe, wo database me save ho jayega
                }

            $employeeData['member_id'] = $memberId;
            $employeeData['service_id'] = $serviceId;
            $employeeData['company_id'] = $companyId ?: null;
            $employeeData['branch_id'] = $branchId ?: null;
            $employeeData['password'] = $password;
            $employeeData['emp_status'] = $finalStatus;
            $employeeData['role'] = $request->role ?? 'employee';

            $employeeData['employment_stage'] = 'On Board';
            $employeeData['weekly_off_day'] = 'Tuesday';

           
           $oldEmpForFiles = null;
            if ($request->is_transfer == '1' && $request->transfer_old_id) {
                $oldEmpForFiles = Employee::find($request->transfer_old_id);
            }

          $fileFields = [
                            'passport_photo', 'signature_photo', 'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf',
                            'driving_license_pdf', 'passport_pdf', 'tenth_pdf', 'twelfth_pdf', 'graduation_pdf',
                            'pg_pdf', 'other_pdf', 'nom_passport_photo', 'nom_signature_photo', 'nom_aadhar_pdf', 'nom_pan_pdf',
                            'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_tenth_pdf',
                            'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf', 'nom_other_pdf',
                            'appointment_letter', 'invitation_letter', 'kyc_pdf'
                        ];
            
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    // Agar nayi file dali hai to use upload karega
                    $employeeData[$field] = $this->uploadFile($request->file($field), $field);
                } else if ($oldEmpForFiles && $oldEmpForFiles->$field) {
                    // 🔥 FIX: Agar nayi file nahi hai aur transfer ho raha hai, to purani file copy karega
                    $employeeData[$field] = $oldEmpForFiles->$field;
                }
            }

           // Communication Address formatting logic
                    $commFields = [
                        'Ward No' => $request->comm_ward_no, 'Mohalla/Village' => $request->comm_mohalla,
                        'Panchayat/Circle' => $request->comm_panchayat, 'P.O' => $request->comm_po,
                        'P.S.' => $request->comm_ps, 'Block' => $request->comm_block,
                        'District' => $request->comm_district, 'State' => $request->comm_state,
                        'Pincode' => $request->comm_pincode, 'Landmark' => $request->comm_landmark,
                    ];
                    $commAddressArray = [];
                    foreach ($commFields as $label => $val) {
                        $cleanVal = trim((string) $val);
                        $commAddressArray[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
                    }

                    // Correspondence Address formatting logic
                    $corrFields = [
                        'Ward No' => $request->corr_ward_no, 'Mohalla/Village' => $request->corr_mohalla,
                        'Panchayat/Circle' => $request->corr_panchayat, 'P.O' => $request->corr_po,
                        'P.S.' => $request->corr_ps, 'Block' => $request->corr_block,
                        'District' => $request->corr_district, 'State' => $request->corr_state,
                        'Pincode' => $request->corr_pincode, 'Landmark' => $request->corr_landmark,
                    ];
                    $corrAddressArray = [];
                    foreach ($corrFields as $label => $val) {
                        $cleanVal = trim((string) $val);
                        $corrAddressArray[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
                    }

                    // Dono ko ek single string me main array me set kar diya
                    // Note: store() method me $employeeData rakhein, aur update() method me $updateData
                    $employeeData['communication_address'] = implode(', ', $commAddressArray); 
                    $employeeData['correspondence_address'] = implode(', ', $corrAddressArray); 

                    // Ab saare temp fields ko hata dein taaki SQL unhe DB table columns samajh ke error na de
                    $tempFields = [
                        'comm_ward_no', 'comm_mohalla', 'comm_panchayat', 'comm_po', 'comm_ps', 'comm_block', 'comm_district', 'comm_state', 'comm_pincode', 'comm_landmark',
                        'corr_ward_no', 'corr_mohalla', 'corr_panchayat', 'corr_po', 'corr_ps', 'corr_block', 'corr_district', 'corr_state', 'corr_pincode', 'corr_landmark',
                        'native_place', 'city', 'pin_code'
                    ];
                    foreach ($tempFields as $f) {
                        unset($employeeData[$f]); // update() me unset($updateData[$f]); karein
                    }



            $employee = Employee::create($employeeData);

            // 🔥 TRANSFER AUTO-SYNC: Same Device Continuity (No Re-Registration Needed)
            if ($oldEmp) {
                $existingLogin = \App\Models\EmployeeLogin::where('user_id', $oldEmp->member_id)->first();
                if ($existingLogin) {
                    $existingLogin->user_id = $employee->member_id;
                    $existingLogin->save();
                }

                // Purane record ke active Sanctum tokens delete karein taaki naye company/branch me fresh login ho
                if (method_exists($oldEmp, 'tokens')) {
                    $oldEmp->tokens()->delete();
                }
            }

            // 🔥 NAYA: Assign Grade as Role automatically
            if ($request->filled('grade')) {
                $employee->syncRoles([$request->grade]);
            }

        if ($request->has('account_no')) {
        foreach ($request->account_no as $key => $accNo) {
            if (!empty($accNo)) { // Sirf wahi row save kare jisme Account No bhara ho
                EmployeeBankDetail::create([
                    'member_id'    => $employee->member_id,
                    'account_name' => $request->account_name[$key] ?? null,
                    'account_no'   => $accNo,
                    'account_type' => $request->account_type[$key] ?? null,
                    'bank_name'    => $request->bank_name[$key] ?? null,
                    'branch'       => $request->bank_branch[$key] ?? null,
                    'ifsc_code'    => $request->ifsc_code[$key] ?? null,
                ]);
            }
        }
        }

         // Employee creation ke theek baad wala hissa (Lagbhag line 250 ke aaspaas)
            ServiceRecord::create([
                'user_id' => $employee->id,
                'member_id' => $employee->member_id,
                'service_id' => $employee->service_id,
                'company_id' => $employee->company_id,
                'branch_id' => $employee->branch_id,
                'department_id' => $employee->department_id,
                'designation_id' => $employee->designation_id,
                'joining_date' => $employee->doj,
                'promotion_date' => $employee->doj, // 🔥 NAYA: Pehle designation ki date joining date hogi
                'role' => $employee->role,
                'status' => $finalStatus,
                'current_salary' => $request->current_salary
            ]);

           

          
            DB::commit();
            return response()->json(['status' => 'success', 'message' => $finalStatus === 'pending' ? "Employee Requested. Assigned to chronological timeline." : "Employee Generated Successfully. Inserted into timeline."]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();

        $employee = Employee::with([
            'company' => function ($q) { $q->where('status', 'active'); },
            'branch' => function ($q) { $q->where('branch_status', 'active'); },
            'department' => function ($q) { $q->where('status', 'active'); },
            'bankDetails',
            'designation'
        ])->find($id);

        if (!$context->is_god) {
            if ($context->is_director && $employee->company_id != $context->company_id) return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            if ($context->is_employee && $employee->branch_id != $context->branch_id) return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        if ($employee) {
            $serviceHistory = [];
            
            // 🔥 FIX: ServiceRecord ke sath designation model load kiya table id ke through aur created_at fetch kiya
            if ($employee->service_id) {
                $serviceHistory = \App\Models\ServiceRecord::with('designation')
                    ->where('service_id', $employee->service_id)
                    ->orderBy('id', 'desc') // Newest first (Top par present dikhane ke liye)
                    ->get();
            } else {
                $serviceHistory = \App\Models\ServiceRecord::with('designation')
                    ->where('user_id', $employee->id)
                    ->orderBy('id', 'desc')
                    ->get();
            }

            $employee->service_history_data = $serviceHistory;

            return response()->json(['status' => 'success', 'data' => $employee]);
        }

        return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
                    'nom_signature_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|min:5|max:20',
                ], [
                    'nom_signature_photo.image' => 'Nominee signature sirf image format me hona chahiye.',
                    'nom_signature_photo.min'   => 'Nominee signature kam se kam 5 KB ka hona chahiye.',
                    'nom_signature_photo.max'   => 'Nominee signature maximum 20 KB tak hi allow hai.',
                ]);
        DB::beginTransaction();
        try {
            $context = $this->getGlobalContext();
            $employee = Employee::find($id);
            if (!$employee) return response()->json(['status' => 'error', 'message' => 'Not found'], 404);

            $oldCompanyId = $employee->company_id;

            // 🔥 NAYA: Company Lock for Backfill Update Queue
            $companyIdForLock = $request->company_id ?? $employee->company_id;
            $lockedCompany = \App\Models\Company::where('id', $companyIdForLock)->lockForUpdate()->first();
            
            // ==========================================
            // 🔥 NAYA: SERVICE ID BACKFILL LOGIC
            // ==========================================
            if (empty($employee->service_id)) {
                // Employee ki member_id (e.g. MST-A/0008) me -A/ ko -A/SVC/ se replace karte hain
                $expectedSvcId = str_replace('-A/', '-A/SVC/', $employee->member_id);
                $employee->service_id = $expectedSvcId;
                $employee->save();
                
                // Backup Service Record Entry
                $recordExists = \App\Models\ServiceRecord::where('service_id', $expectedSvcId)->exists();
                if (!$recordExists) {
                    \App\Models\ServiceRecord::create([
                        'user_id' => $employee->id,
                        'member_id' => $employee->member_id,
                        'service_id' => $expectedSvcId,
                        'company_id' => $employee->company_id,
                        'branch_id' => $employee->branch_id,
                        'department_id' => $employee->department_id,
                        'designation_id' => $employee->designation_id,
                        'joining_date' => $employee->doj ?? date('Y-m-d'),
                        'promotion_date' => $employee->doj ?? date('Y-m-d'),
                        'role' => $employee->role,
                        'status' => $employee->emp_status,
                        'current_salary' => $request->current_salary ?? null
                    ]);
                }
            }

            if (!$context->is_god) {
                if ($context->is_director && $employee->company_id != $context->company_id) return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
                if ($context->is_employee && $employee->branch_id != $context->branch_id) return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }

           $hasDirect = $context->is_god;
            if (!$hasDirect && method_exists(auth()->user(), 'getAllPermissions')) {
                $perms = auth()->user()->getAllPermissions()->pluck('name')->toArray();
                // 🔥 FIX: Accept both edit slugs
                if (in_array('employee_edit', $perms) || in_array('emp_dir_edit', $perms)) {
                    $hasDirect = true;
                }
            }

        // Yahan hum 'branch' aur 'bank_branch' dono ko filter kar rahe hain
            $updateData = $request->except(['account_name', 'account_no', 'account_type', 'bank_name', 'bank_branch', 'branch', 'ifsc_code', '_method', 'is_transfer', 'transfer_old_id']);

            // 🔥 EXTRA SAFETY: Array se forcefully remove kar rahe hain
            unset($updateData['bank_branch']);
            unset($updateData['branch']);

            // 🔥 BUG FIX: Agar JS galti se string 'null' bheje toh usko actual PHP null banayein
            foreach (['company_id', 'branch_id', 'department_id', 'designation_id'] as $fld) {
                if (isset($updateData[$fld]) && $updateData[$fld] === 'null') {
                    $updateData[$fld] = null;
                }
            }

            if (!$hasDirect) $updateData['emp_status'] = 'pending';
           if ($request->marital_status === 'Unmarried') {
                $updateData['anniversary_date'] = null;
                $updateData['spouse_name'] = null;
            } elseif ($request->marital_status === 'Other') {
                $updateData['anniversary_date'] = null;
            }

        $fileFields = [
                    'passport_photo', 'signature_photo', 'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf',
                    'driving_license_pdf', 'passport_pdf', 'tenth_pdf', 'twelfth_pdf', 'graduation_pdf',
                    'pg_pdf', 'other_pdf', 'nom_passport_photo', 'nom_signature_photo', 'nom_aadhar_pdf', 'nom_pan_pdf',
                    'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_tenth_pdf',
                    'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf', 'nom_other_pdf',
                    'appointment_letter', 'invitation_letter', 'kyc_pdf'
                ];

        // 🔥 BUG FIX: Pehle file fields ko array se hata dein taaki purani file null se overwrite na ho
        foreach ($fileFields as $field) {
            unset($updateData[$field]); 
            
            if ($request->hasFile($field)) {
                // 🔥 NAYA FIX: Nayi file upload karne se pehle purani file ko server se permanently delete karein
                if (!empty($employee->$field) && \Illuminate\Support\Facades\File::exists(public_path($employee->$field))) {
                    \Illuminate\Support\Facades\File::delete(public_path($employee->$field));
                }

                // Nayi file upload karke path set karein
                $updateData[$field] = $this->uploadFile($request->file($field), $field);
            }
        }

       // Communication Address formatting logic
                            $commFields = [
                                'Ward No' => $request->comm_ward_no, 'Mohalla/Village' => $request->comm_mohalla,
                                'Panchayat/Circle' => $request->comm_panchayat, 'P.O' => $request->comm_po,
                                'P.S.' => $request->comm_ps, 'Block' => $request->comm_block,
                                'District' => $request->comm_district, 'State' => $request->comm_state,
                                'Pincode' => $request->comm_pincode, 'Landmark' => $request->comm_landmark,
                            ];
                            $commAddressArray = [];
                            foreach ($commFields as $label => $val) {
                                $cleanVal = trim((string) $val);
                                $commAddressArray[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
                            }

                            // Correspondence Address formatting logic
                            $corrFields = [
                                'Ward No' => $request->corr_ward_no, 'Mohalla/Village' => $request->corr_mohalla,
                                'Panchayat/Circle' => $request->corr_panchayat, 'P.O' => $request->corr_po,
                                'P.S.' => $request->corr_ps, 'Block' => $request->corr_block,
                                'District' => $request->corr_district, 'State' => $request->corr_state,
                                'Pincode' => $request->corr_pincode, 'Landmark' => $request->corr_landmark,
                            ];
                            $corrAddressArray = [];
                            foreach ($corrFields as $label => $val) {
                                $cleanVal = trim((string) $val);
                                $corrAddressArray[] = $label . ' :- ' . ($cleanVal !== '' ? $cleanVal : 'N/A');
                            }

                    // Dono ko ek single string me main array me set kar diya
                    // Note: store() method me $employeeData rakhein, aur update() method me 
                    $updateData['communication_address'] = implode(', ', $commAddressArray); 
                    $updateData['correspondence_address'] = implode(', ', $corrAddressArray); 

                    // Ab saare temp fields ko hata dein taaki SQL unhe DB table columns samajh ke error na de
                    $tempFields = [
                        'comm_ward_no', 'comm_mohalla', 'comm_panchayat', 'comm_po', 'comm_ps', 'comm_block', 'comm_district', 'comm_state', 'comm_pincode', 'comm_landmark',
                        'corr_ward_no', 'corr_mohalla', 'corr_panchayat', 'corr_po', 'corr_ps', 'corr_block', 'corr_district', 'corr_state', 'corr_pincode', 'corr_landmark',
                        'native_place', 'city', 'pin_code'
                    ];
                    foreach ($tempFields as $f) {
                        unset($updateData[$f]); // update() me  karein
                    }

            $employee->update($updateData);
                        // 🔥 NAYA: Update Grade Role automatically
                                    if ($request->filled('grade')) {
                            // syncRoles purane grade ko hata kar naya set kar dega
                            $employee->syncRoles([$request->grade]);
                        }
                        $newCompanyId = $employee->company_id;

                if ($request->has('account_no')) {
                // 1. Purane sab delete kar dein
                EmployeeBankDetail::where('member_id', $employee->member_id)->delete();
                
                // 2. Naye form ka loop chala kar save karein
                foreach ($request->account_no as $key => $accNo) {
                    if (!empty($accNo)) { 
                        EmployeeBankDetail::create([
                            'member_id'    => $employee->member_id,
                            'account_name' => $request->account_name[$key] ?? null,
                            'account_no'   => $accNo,
                            'account_type' => $request->account_type[$key] ?? null,
                            'bank_name'    => $request->bank_name[$key] ?? null,
                            'branch'       => $request->bank_branch[$key] ?? null, // branch column map
                            'ifsc_code'    => $request->ifsc_code[$key] ?? null,
                        ]);
                    }
                }
            }

         // 🔥 NAYA LOGIC: Strict matching hata di, sirf user ki absolute latest record nikalenge
            $latestRecord = ServiceRecord::where('user_id', $employee->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($latestRecord) {
                $latestRecord->current_salary = $request->current_salary; 
                $latestRecord->status = $request->emp_status;
                
                // 🔥 FIX: Ab kisi bhi tarah ki leaving stage ho, date of leaving record ho jayegi
                $leavingStages = ['Transferred', 'Notice Period', 'Resigned', 'Relieved', 'Terminated', 'Dismissed', 'Retired', 'Deceased'];
                
                if (in_array($request->emp_status, ['terminated', 'resigned', 'inactive', 'transferred']) || in_array($request->employment_stage, $leavingStages)) {
                    $latestRecord->date_of_leaving = $request->d_o_l;
                } else {
                    $latestRecord->date_of_leaving = null;
                }
                
                $latestRecord->joining_date = $employee->doj;
                $latestRecord->save();
            }
           
            if ($oldCompanyId && $oldCompanyId != $newCompanyId) {
              
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => !$hasDirect ? "Edit Requested (Pending Approval)" : "Employee Updated & Timeline Auto-Arranged!"]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $employee = Employee::find($id);

        if (!$context->is_god) {
            if ($context->is_director && $employee->company_id != $context->company_id) return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            if ($context->is_employee && $employee->branch_id != $context->branch_id) return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        if ($employee) {
            $memberId = $employee->member_id;
            $companyId = $employee->company_id;

    
            EmployeeBankDetail::where('member_id', $memberId)->delete();
            ServiceRecord::where('member_id', $memberId)->delete();
            \App\Models\EmployeeLogin::where('user_id', $memberId)->delete();
                    // In destroy() method
                if (!empty($employee->kyc_pdf) && \Illuminate\Support\Facades\File::exists(public_path($employee->kyc_pdf))) {
                    \Illuminate\Support\Facades\File::delete(public_path($employee->kyc_pdf));
                }
                $employee->delete();

            $this->resequenceCompanyEmployees($companyId);

            return response()->json(['status' => 'success', 'message' => 'Employee deleted completely and timeline rearranged']);
        }
        return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
    }

  public function searchForTransfer(Request $request)
    {
        $term = $request->keyword;
        $targetCompanyId = $request->target_company_id;

        if (!$term || !$targetCompanyId) return response()->json(['status' => 'error', 'message' => 'Please select a Company first and enter a keyword.']);

        $employees = Employee::with([
            'company' => function ($q) { $q->where('status', 'active'); },
            'branch' => function ($q) { $q->where('branch_status', 'active'); },
            'department' => function ($q) { $q->where('status', 'active'); },
            'designation',
            'bankDetails'
        ])
            // 🔥 FIX: Ab ye emp_status ke sath employment_stage bhi check karega
            ->where(function ($q) {
                $q->where('emp_status', 'transferred')
                  ->orWhere('employment_stage', 'Transferred');
            })
            ->where('transferred_to_company', $targetCompanyId)
            ->where(function ($q) use ($term) {
                // 🔥 FIX: Full Name ko bhi search me add kar diya gaya hai
                $q->where('full_name', 'LIKE', "%{$term}%")
                  ->orWhere('member_id', 'LIKE', "%{$term}%")
                  ->orWhere('email', 'LIKE', "%{$term}%")
                  ->orWhere('contact_no', 'LIKE', "%{$term}%")
                  ->orWhere('aadhar_no', 'LIKE', "%{$term}%");
            })->limit(10)->get();

        return response()->json(['status' => 'success', 'data' => $employees]);
    }
    public function getNextSmartId(Request $request)
    {
        $companyId = $request->company_id;
        return response()->json(['status' => 'success', 'next_id' => $this->generateSmartEmployeeId($companyId)]);
    }

    public function getPendingRequests(Request $request)
    {
        $context = $this->getGlobalContext();

        // 🔥 FIX: Relations par active check laga diya gaya
        $query = Employee::with([
            'company' => function ($q) {
                $q->where('status', 'active');
            },
            'branch' => function ($q) {
                $q->where('branch_status', 'active');
            },
            'department' => function ($q) {
                $q->where('status', 'active');
            },
            'designation'
        ])->where('emp_status', 'pending')->latest();

        if (!$context->is_god) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee) {
                $query->where('branch_id', $context->branch_id);
            } else {
                $query->where('id', -1);
            }
        }

        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('branch_id')) $query->where('branch_id', $request->branch_id);
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('designation_id')) $query->where('designation_id', $request->designation_id);

        $totalData = Employee::where('emp_status', 'pending')->count();

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('member_id', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%");
            });
        }

        $totalFiltered = $query->count();
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->get()
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $request->validate(['status' => 'required|in:active,inactive']);

      $hasPower = $context->is_god || $context->is_director;

        if (!$hasPower && method_exists(auth()->user(), 'getAllPermissions')) {
            $perms = auth()->user()->getAllPermissions()->pluck('name')->toArray();
            // 🔥 FIX: Accept both approve/reject slugs
            if ($request->status === 'active' && (in_array('employee_approve', $perms) || in_array('emp_dir_approve', $perms))) {
                $hasPower = true;
            }
            if ($request->status === 'inactive' && (in_array('employee_reject', $perms) || in_array('emp_dir_reject', $perms))) {
                $hasPower = true;
            }
        }

        if (!$hasPower) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have specific rights for this action.'], 403);
        }

        $employee = Employee::findOrFail($id);

        if (!$context->is_god) {
            if ($context->is_director && $employee->company_id != $context->company_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
            if ($context->is_employee && $employee->branch_id != $context->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        $employee->emp_status = $request->status;
        $employee->save();

        $latestRecord = \App\Models\ServiceRecord::where('user_id', $employee->id)->orderBy('id', 'desc')->first();
        if ($latestRecord) {
            $latestRecord->status = $request->status;
            $latestRecord->save();
        }

        $actionWord = $request->status === 'active' ? 'Approved' : 'Rejected';
        return response()->json(['status' => 'success', 'message' => "Employee $actionWord Successfully!"]);
    }

    // ==========================================
    // BULK PERMANENT DELETE (Select All ke liye)
    // ==========================================
  public function bulkDeletePermanent(Request $request)
    {
        $context = $this->getGlobalContext();
        $ids = $request->ids;

        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No employees selected!'], 400);

        // Security check
        if (!$context->is_god && method_exists(auth()->user(), 'getAllPermissions')) {
            $perms = auth()->user()->getAllPermissions()->pluck('name')->toArray();
            // 🔥 FIX: Accept both delete slugs
            if (!in_array('employee_delete', $perms) && !in_array('emp_dir_delete', $perms)) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized to permanent delete!'], 403);
            }
        }

        DB::beginTransaction();
        try {
            $employees = Employee::whereIn('id', $ids)->get();
            
            foreach($employees as $employee) {
                // Scope check
                if (!$context->is_god) {
                    if ($context->is_director && $employee->company_id != $context->company_id) continue;
                    if ($context->is_employee && $employee->branch_id != $context->branch_id) continue;
                    if ($employee->created_by != auth()->id()) continue; // Sirf apni entry delete kar sake
                }

                $memberId = $employee->member_id;
                
                // Related data hard delete
                \App\Models\EmployeeBankDetail::where('member_id', $memberId)->delete();
                \App\Models\ServiceRecord::where('member_id', $memberId)->delete();
                \App\Models\EmployeeLogin::where('user_id', $memberId)->delete();
                
                // Permanent delete
                $employee->forceDelete(); 
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected employees permanently deleted!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to delete permanently.'], 500);
        }
    }

    public function printPage(Request $request)
    {
        // 🔥 FIX: URL se token nikal kar auth karenge
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) {
                auth()->login($accessToken->tokenable);
            }
        }

        $context = $this->getGlobalContext();
        
        if (!$context) {
            return response("Unauthorized Access! Please login again.", 401);
        }
        
        $query = Employee::with(['company', 'department', 'designation']);

        // ==========================================
        // 🔥 MAIN FIX 1: Apni Khud ki Data (Employee Scope)
        // ==========================================
       // 🔥 BYPASS AUR ACCESS LOGIC 🔥
        if (!$context->is_god) { 
            $userPerms = $context->permissions ?? [];

            if (!in_array('employee_view', $userPerms) && !in_array('emp_dir_view', $userPerms)) {
                return response()->json([
                    "draw" => intval($request->input('draw')),
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => []
                ]);
            }

            if ($context->is_director) {
                // Director apni puri company dekh sakta hai
                $query->where('company_id', $context->company_id);
            } else {
                // 🔥 EXACT FIX: Ab employee ko kewal wahi data dikhega jisme created_by me uski ID ho.
                $userId = auth()->id(); 
                
                $query->where('created_by', $userId);
                
                // Scoping location based
                if ($context->is_employee) {
                    $query->where('company_id', $context->company_id)
                          ->where('branch_id', $context->branch_id);
                }
            }
        }
        // ==========================================
        // 🔥 MAIN FIX 2: Time Scope (Aaj ka data)
        // ==========================================
        if ($request->input('time_scope') !== 'all_time') {
            $today = \Carbon\Carbon::today()->toDateString();
            $query->whereDate('created_at', $today);
        }

        // Apply selected dropdown filters
        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('branch_id')) $query->where('branch_id', $request->branch_id);

        $employees = $query->orderBy('doj', 'desc')->get();

        $companyId = $context->is_god ? 1 : ($context->company_id ?? 1);
        $branchId = $context->is_god ? null : ($context->branch_id ?? null);
        
        $company = \App\Models\Company::find($companyId);
        $branch = $branchId ? \App\Models\Branch::find($branchId) : null;

        return view('employees.print', compact('employees', 'company', 'branch'));
    }

    // Aadhar check karne ke liye API
      /**
     * Check if employee exists by Aadhar Number and return data for auto-fill
     */


    public function checkAadhar(Request $request)
    {
        $request->validate([
            'aadhar_no' => 'required|digits:12'
        ]);

        // Sabse latest record uthayein taaki latest address, bank details aur service_id mile
        $employee = \App\Models\Employee::with(['company', 'branch', 'department', 'designation', 'bankDetails'])
            ->where('aadhar_no', $request->aadhar_no)
            ->orderBy('id', 'desc')
            ->first();

        if ($employee) {
            return response()->json([
                'success' => true,
                'exists'  => true,
                'data'    => $employee,
                'message' => 'Employee details found.'
            ], 200);
        }

        return response()->json([
            'success' => true,
            'exists'  => false,
            'data'    => null,
            'message' => 'No previous record found.'
        ], 200);
    }

    public function getReportData(Request $request)
    {
        $context = $this->getGlobalContext();
        
        // Designation relation ke sath query start karein
        $query = Employee::with(['designation']);

        // 1. Role & Scope Check (Security)
        if (!$context->is_god) { 
            if ($context->is_director) {
                // Director apni puri company dekh sakta hai
                $query->where('company_id', $context->company_id);
            } else {
                // Employee ko wahi dikhega jo usne create kiya hai aur apni location ka
                $userId = auth()->id(); 
                $query->where('created_by', $userId);
                
                if ($context->is_employee) {
                    $query->where('company_id', $context->company_id)
                          ->where('branch_id', $context->branch_id);
                }
            }
        }

        // 2. Filters from UI Modal
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        
        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO' || str_starts_with($request->branch_id, 'HO_')) {
                $query->where(function ($q) {
                    $q->whereNull('branch_id')->orWhere('branch_id', '');
                });
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        if ($request->filled('emp_status')) {
            $query->where('emp_status', $request->emp_status);
        }

        // 3. Data Fetch
        $data = $query->orderBy('full_name', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $data,
            'total_count' => $data->count()
        ]);
    }

    // ==========================================
    // KYC FORM VIEW METHOD
    // ==========================================
    public function kycView(Request $request, $id)
    {
        // Token se auth login (Jaisa printPage me kiya tha)
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) {
                auth()->login($accessToken->tokenable);
            }
        }

        $context = $this->getGlobalContext();
        
        // Sirf Admin (God Mode) ko allow karna hai
        if (!$context || !$context->is_god) {
            return response("Unauthorized Access! Only Admins can view/download KYC.", 401);
        }

        // Employee ka poora data fetch karein
        $employee = Employee::with([
            'company', 'branch', 'department', 'designation', 'bankDetails'
        ])->findOrFail($id);

        // Service History Fetch
        $serviceHistory = \App\Models\ServiceRecord::with('designation')
            ->where('user_id', $employee->id)
            ->orderBy('id', 'desc')
            ->get();
            
        $employee->service_history_data = $serviceHistory;

        return view('employees.kyc', compact('employee'));
    }
}
