<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letterhead;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Browsershot\Browsershot;
use App\Jobs\SendLetterheadEmailJob;


class LetterheadController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = Letterhead::with('branch', 'company')
            ->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_no, '/', -2), '/', 1) AS UNSIGNED) DESC")
            ->orderBy('id', 'desc');

        // ==========================================
        // 🛡️ 1. DATA FILTER LOGIC (Daily vs Directory)
        // ==========================================
        if ($request->query('filter') === 'daily') {
            $query->whereDate('created_at', today());
        }

        // ==========================================
        // 🛡️ 2. SMART SCOPING (Master HO vs Sub HO vs Branch)
        // ==========================================
        $isMasterHO = false;
        if ($context->is_employee && empty($context->branch_id) && !empty($context->company_id)) {
            $comp = Company::find($context->company_id);
            if ($comp && empty($comp->parent_id)) {
                $isMasterHO = true;
            }
        }

        if (!$context->is_god && !$context->is_director && !$isMasterHO) {
            if ($context->company_id) {
                $query->where('company_id', $context->company_id);
            }
            if ($context->branch_id) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        $records = $query->get();

        // Collect all unique emp_codes (excluding Manual, All, etc.)
        $codes = $records->pluck('emp_code')
            ->filter(fn($c) => !empty($c) && !in_array(strtolower(trim($c)), ['manual', 'all', 'all employees', 'all members', 'all directors', 'all ceos']))
            ->unique()
            ->values()
            ->toArray();

        $entityMap = [];
        if (!empty($codes)) {
            // 1. Employees (adm_regist -> member_id)
            DB::table('adm_regist')->whereIn('member_id', $codes)->get(['member_id', 'full_name'])
                ->each(function ($r) use (&$entityMap) {
                    $entityMap[$r->member_id] = "{$r->full_name} ({$r->member_id})";
                });

            // 2. Members (members -> member_id)
            DB::table('members')->whereIn('member_id', $codes)->get(['member_id', 'member_name'])
                ->each(function ($r) use (&$entityMap) {
                    if (!isset($entityMap[$r->member_id])) {
                        $entityMap[$r->member_id] = "{$r->member_name} ({$r->member_id})";
                    }
                });

            // 3. Customers (customers -> customer_id)
            DB::table('customers')->whereIn('customer_id', $codes)->get(['customer_id', 'customer_name'])
                ->each(function ($r) use (&$entityMap) {
                    if (!isset($entityMap[$r->customer_id])) {
                        $entityMap[$r->customer_id] = "{$r->customer_name} ({$r->customer_id})";
                    }
                });

            // 4. Vendors (vendors -> vendor_id)
            DB::table('vendors')->whereIn('vendor_id', $codes)->get(['vendor_id', 'full_name'])
                ->each(function ($r) use (&$entityMap) {
                    if (!isset($entityMap[$r->vendor_id])) {
                        $entityMap[$r->vendor_id] = "{$r->full_name} ({$r->vendor_id})";
                    }
                });

            // 5. Landowners (landowners -> land_owner_id)
            DB::table('landowners')->whereIn('land_owner_id', $codes)->get(['land_owner_id', 'land_owner_name'])
                ->each(function ($r) use (&$entityMap) {
                    if (!isset($entityMap[$r->land_owner_id])) {
                        $entityMap[$r->land_owner_id] = "{$r->land_owner_name} ({$r->land_owner_id})";
                    }
                });

            // 6. Directors (directors -> director_id)
            DB::table('directors')->whereIn('director_id', $codes)->get(['director_id', 'full_name'])
                ->each(function ($r) use (&$entityMap) {
                    if (!isset($entityMap[$r->director_id])) {
                        $entityMap[$r->director_id] = "{$r->full_name} ({$r->director_id})";
                    }
                });

            // 7. CEOs / Super Admins (super_admins -> ceo_id)
            DB::table('super_admins')->whereIn('ceo_id', $codes)->get(['ceo_id', 'full_name'])
                ->each(function ($r) use (&$entityMap) {
                    if (!isset($entityMap[$r->ceo_id])) {
                        $entityMap[$r->ceo_id] = "{$r->full_name} ({$r->ceo_id})";
                    }
                });
        }

        // Har row me `assigned_display` attach kar dein
        $records->transform(function ($row) use ($entityMap) {
            $code = trim((string)($row->emp_code ?? ''));
            if (strtolower($code) === 'manual') {
                $row->assigned_display = !empty($row->paid_to) ? "{$row->paid_to} (Manual)" : 'Manual';
            } elseif (isset($entityMap[$code])) {
                $row->assigned_display = $entityMap[$code];
            } else {
                $row->assigned_display = $code ?: '-';
            }
            return $row;
        });

        return response()->json(['status' => 'success', 'data' => $records]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();

        $request->validate([
            'ref_no' => 'required',
            'ref_year' => 'required',
            'letter_date' => 'required',
            'message' => 'required'
        ]);

        // 🔥 PERMISSION CHECK: Direct ya Request
        $hasDirect = $context->is_god || $context->is_director;
        if (!$hasDirect && method_exists(auth()->user(), 'getAllPermissions')) {
            $userPerms = auth()->user()->getAllPermissions()->pluck('name')->toArray();
            if (in_array('letterhead_add_direct', $userPerms) || in_array('letterhead_dir_add_direct', $userPerms)) {
                $hasDirect = true;
            }
        }

        $companyId = ($request->company_id === 'global' || empty($request->company_id)) ? null : $request->company_id;
        $branchId = ($request->branch_id === 'all' || empty($request->branch_id)) ? null : $request->branch_id;

        $company = $companyId ? Company::find($companyId) : Company::whereNull('parent_id')->first();
        if (!$company) $company = Company::find(1);

        $compCode = $company ? strtoupper($company->company_code) : 'COMP';
        $stateCode = 'ST';
        $distCode = 'DIST';
        $branchSeq = 'HO';

        if ($branchId) {
            $branch = \App\Models\Branch::find($branchId);
            if ($branch && $branch->branch_id) {
                $bParts = explode('/', $branch->branch_id);
                $compCode = $bParts[0] ?? $compCode;
                $stateCode = $bParts[1] ?? 'ST';
                $distCode = $bParts[2] ?? 'DIST';
                $branchSeq = $bParts[3] ?? '01';
            }
        } else {
            $branchSeq = 'HO';
            if ($company) {
                $stateLower = strtolower(trim($company->state));
                $stateMap = ['bihar' => 'BIH', 'uttar pradesh' => 'UP', 'delhi' => 'DL', 'jharkhand' => 'JH', 'west bengal' => 'WB'];
                $stateCode = $stateMap[$stateLower] ?? strtoupper(substr($stateLower, 0, 3));
                if (empty($stateCode)) $stateCode = 'ST';

                $distLower = strtolower(trim($company->district));
                $distMap = ['madhubani' => 'MAD', 'darbhanga' => 'DBG', 'gopalganj' => 'GOPJ', 'saharsa' => 'SH', 'patna' => 'PAT'];
                $distCode = $distMap[$distLower] ?? strtoupper(substr($distLower, 0, 3));
                if (empty($distCode)) $distCode = 'DIST';
            }
        }

        $fullRefNo = "{$compCode}/{$stateCode}/{$distCode}/{$branchSeq}/{$request->ref_no}/{$request->ref_year}";

        if (Letterhead::where('ref_no', $fullRefNo)->exists()) {
            return response()->json(['status' => 'error', 'message' => "Reference Number '$fullRefNo' is already generated."], 400);
        }

        $data = $request->except(['_token', 'company_id', 'branch_id']);
        $data['ref_no'] = $fullRefNo;
        $data['company_id'] = $companyId;
        $data['branch_id'] = $branchId;
        $data['status'] = $hasDirect ? 'active' : 'pending';

        if (strtolower($data['emp_code'] ?? '') === 'all') {
            $data['emp_code'] = 'All';
        }

        $letterhead = Letterhead::create($data);

        $msg = $hasDirect ? "Letterhead Saved Successfully!" : "Letterhead Request Sent for Approval!";
        return response()->json(['status' => 'success', 'message' => $msg]);
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();
        $letterhead = Letterhead::with('branch')->findOrFail($id);

        if (!$context->is_god && !$context->is_director) {
            if ($context->branch_id && $letterhead->branch_id != $context->branch_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        return response()->json(['status' => 'success', 'data' => $letterhead]);
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $data = $request->except(['_token', 'ref_no', '_method']);

        if (strtolower($data['emp_code'] ?? '') === 'all') {
            $data['emp_code'] = 'All';
        }

        $letterhead = Letterhead::findOrFail($id);

        $hasDirect = $context->is_god || $context->is_director;
        if (!$hasDirect && method_exists(auth()->user(), 'getAllPermissions')) {
            $userPerms = auth()->user()->getAllPermissions()->pluck('name')->toArray();
            if (in_array('letterhead_add_direct', $userPerms) || in_array('letterhead_dir_add_direct', $userPerms)) {
                $hasDirect = true;
            }
        }

        if ($request->company_id === 'global') $request->merge(['company_id' => null]);
        if ($request->branch_id === 'all' || empty($request->branch_id)) $request->merge(['branch_id' => null]);

        if (!$hasDirect) {
            $data['status'] = 'pending';
        }

        $letterhead->update($data);
        return response()->json(['status' => 'success', 'message' => 'Letterhead Updated Successfully']);
    }

    // ========================================================
    // 🔥 APPROVE / REJECT / BULK DELETE
    // ========================================================
    public function approve($id)
    {
        $letterhead = Letterhead::findOrFail($id);
        $letterhead->update(['status' => 'active']);
        return response()->json(['status' => 'success', 'message' => 'Letterhead Approved!']);
    }

    public function reject($id)
    {
        $letterhead = Letterhead::findOrFail($id);
        $letterhead->update(['status' => 'inactive']);
        return response()->json(['status' => 'success', 'message' => 'Letterhead Rejected!']);
    }

    // ========================================================
    // 🔥 APPROVE / REJECT / BULK DELETE (WITH NOTICE SYNC FIX)
    // ========================================================

    public function destroy($id)
    {
        $letterhead = Letterhead::findOrFail($id);

        // 🔥 NAYA FIX: Letterhead delete hone par uska Notice bhi automatically delete hoga
        if ($letterhead->ref_no) {
            \App\Models\Notice::where('content', 'LIKE', '%' . $letterhead->ref_no . '%')->delete();
        }

        $letterhead->delete();
        return response()->json(['status' => 'success', 'message' => 'Deleted successfully from Letterheads & Notice Board']);
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->ids;
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No letterheads selected!'], 400);
        }

        // 🔥 NAYA FIX: Bulk delete me bhi sabhi notices delete honge
        $letterheads = Letterhead::whereIn('id', $ids)->get();
        foreach ($letterheads as $lh) {
            if ($lh->ref_no) {
                \App\Models\Notice::where('content', 'LIKE', '%' . $lh->ref_no . '%')->delete();
            }
        }

        Letterhead::whereIn('id', $ids)->delete();
        return response()->json(['status' => 'success', 'message' => 'Selected letterheads & their notices deleted successfully!']);
    }
    // ========================================================
    // 🔥 7 TABLES SEARCH (WITH DIRECTORS & CEOS)
    // ========================================================
    public function searchEntities(Request $request)
    {
        $search = $request->get('q');
        if (strlen($search) < 3) return response()->json([]);

        $emps = DB::table('adm_regist')->where('full_name', 'like', "%{$search}%")->orWhere('member_id', 'like', "%{$search}%")
            ->select('member_id as id', 'full_name as name', DB::raw("'Employee' as type"))->get();
        $mems = DB::table('members')->where('member_name', 'like', "%{$search}%")->orWhere('member_id', 'like', "%{$search}%")
            ->select('member_id as id', DB::raw("COALESCE(member_name) as name"), DB::raw("'Member' as type"))->get();
        $custs = DB::table('customers')->where('customer_name', 'like', "%{$search}%")->orWhere('customer_id', 'like', "%{$search}%")
            ->select('customer_id as id', DB::raw("COALESCE(customer_name) as name"), DB::raw("'Customer' as type"))->get();
        $vens = DB::table('vendors')->where('full_name', 'like', "%{$search}%")->orWhere('vendor_id', 'like', "%{$search}%")
            ->select('vendor_id as id', DB::raw("COALESCE(full_name) as name"), DB::raw("'Vendor' as type"))->get();
        $lands = DB::table('landowners')->where('land_owner_name', 'like', "%{$search}%")->orWhere('land_owner_id', 'like', "%{$search}%")->orWhere('land_owner_id', 'like', "%{$search}%")
            ->select(DB::raw("COALESCE(land_owner_id) as id"), DB::raw("COALESCE(land_owner_name) as name"), DB::raw("'Land Owner' as type"))->get();
        $dirs = DB::table('directors')->where('full_name', 'like', "%{$search}%")->orWhere('director_id', 'like', "%{$search}%")
            ->select('director_id as id', 'full_name as name', DB::raw("'Director' as type"))->get();
        $ceos = DB::table('super_admins')->where('full_name', 'like', "%{$search}%")->orWhere('ceo_id', 'like', "%{$search}%")
            ->select('ceo_id as id', 'full_name as name', DB::raw("'CEO' as type"))->get();

        $all = $emps->concat($mems)->concat($custs)->concat($vens)->concat($lands)->concat($dirs)->concat($ceos);
        $formatted = $all->map(function ($item) {
            return ['id' => $item->id, 'text' => $item->name . ' (' . $item->id . ') - [' . $item->type . ']'];
        });

        return response()->json($formatted);
    }

    public function uploadImage(Request $request)
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/letterheads/images'), $filename);
            return response()->json(['location' => asset('uploads/letterheads/images/' . $filename)]);
        }
        return response()->json(['error' => 'No file uploaded'], 400);
    }

    public function getNextRefNo()
    {
        $lastRecord = Letterhead::orderBy('id', 'desc')->first();
        $nextRef = 53;

        if ($lastRecord && $lastRecord->ref_no) {
            $parts = explode('/', $lastRecord->ref_no);
            if (count($parts) >= 5) {
                $seriesPart = $parts[count($parts) - 2];
                if (is_numeric($seriesPart)) $nextRef = intval($seriesPart) + 1;
            } elseif (is_numeric($lastRecord->ref_no)) {
                $nextRef = intval($lastRecord->ref_no) + 1;
            }
        }
        return response()->json(['status' => 'success', 'next_ref_no' => $nextRef]);
    }

    // ========================================================
    // 🔥 SEND TO NOTICE BOARD (WITH DUAL FORMAT FORMATTER)
    // ========================================================
    public function sendToNoticeBoard(Request $request)
    {
        try {
            $ids = $request->ids;
            $requiresReply = $request->input('requires_reply', 0);
            $sendType = $request->input('send_type', 'digital'); // 'digital' or 'uploaded'

            if (empty($ids)) {
                return response()->json(['status' => 'error', 'message' => 'No letterheads selected!'], 400);
            }

            $letterheads = \App\Models\Letterhead::whereIn('id', $ids)->get();
            $sentCount = 0;

            foreach ($letterheads as $letterhead) {
                // ==========================================
                // 🔥 SMART CONTENT FORMATTER
                // ==========================================
                $noticeContent = '';

                if ($sendType === 'uploaded') {
                    if (empty($letterhead->signed_file_path)) {
                        return response()->json(['status' => 'error', 'message' => "No signed copy uploaded for Ref: {$letterhead->ref_no}. Please upload it first."], 400);
                    }

                    $fileUrl = asset($letterhead->signed_file_path);
                    $ext = strtolower(pathinfo($letterhead->signed_file_path, PATHINFO_EXTENSION));

                    if ($ext === 'pdf') {
                        $noticeContent = '<iframe src="' . $fileUrl . '" style="width: 100%; height: 75vh; border: none; border-radius: 8px;"></iframe>';
                    } else {
                        $noticeContent = '<div class="text-center"><img src="' . $fileUrl . '" class="img-fluid rounded border shadow-sm" alt="Signed Letterhead"></div>';
                    }
                } else {
                    // DIGITAL HTML FORMAT (With Ref No, Date, and Note)
                    // DIGITAL HTML FORMAT (Perfect Alignment for Letterhead)
                    $formattedDate = \Carbon\Carbon::parse($letterhead->letter_date)->format('d/m/Y');
                    $subjectText = strtoupper($letterhead->subject ?: 'OFFICIAL COMMUNICATION');

                    $header = '<div class="letterhead-wrapper">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 25px; font-family: Arial, sans-serif; font-weight: bold; font-size: 15px; color: #000;">
                                    <div>Ref No : ' . $letterhead->ref_no . '</div>
                                    <div>Date : ' . $formattedDate . '</div>
                                </div>
                                <div style="text-align: center; margin-bottom: 25px;">
                                    <h3 style="text-decoration: underline; font-weight: bold; color: #000; margin: 0; display: inline-block;">' . $subjectText . '</h3>
                                </div>
                               </div>';

                    $footer = '<div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #cbd5e1; font-size: 12px; color: #64748b; text-align: justify; font-family: Arial, sans-serif;">
            <strong>Note:</strong> This document is issued strictly for the use of authorized company employees/members only. It shall not be deemed legally valid or enforceable without the physical signature of an authorized signatory and the official company seal.
           </div>';

                    $noticeContent = $header . $letterhead->message . $footer;
                }

                $empCode = strtolower(trim($letterhead->emp_code));
                if ($empCode === 'manual') continue;

                $targetAudience = 'individual';
                $entityType = null;
                $entityId = null;
                $notifyUsers = collect();

                // Audience Mapping Logic
                if ($empCode === 'all employees' || $empCode === 'all') {
                    $targetAudience = 'employee';
                    $notifyUsers = \App\Models\Employee::where('emp_status', 'active')->get();
                } elseif ($empCode === 'all members') {
                    $targetAudience = 'member';
                    $notifyUsers = \App\Models\Member::where('status', 'active')->get();
                } elseif ($empCode === 'all directors') {
                    $targetAudience = 'director';
                    $notifyUsers = \App\Models\Director::where('status', 'active')->get();
                } elseif ($empCode === 'all ceos') {
                    $targetAudience = 'super_admin';
                    $notifyUsers = \App\Models\SuperAdmin::where('status', 'active')->get();
                } else {
                    $targetAudience = 'individual';
                    $entityId = $letterhead->emp_code;

                    $user = \App\Models\Employee::where('member_id', $letterhead->emp_code)->first();
                    if ($user) {
                        $entityType = 'employee';
                        $notifyUsers->push($user);
                    } else {
                        $user = \App\Models\Member::where('member_id', $letterhead->emp_code)->first();
                        if ($user) {
                            $entityType = 'member';
                            $notifyUsers->push($user);
                        } else {
                            $user = \App\Models\Customer::where('customer_id', $letterhead->emp_code)->first();
                            if ($user) {
                                $entityType = 'customer';
                                $notifyUsers->push($user);
                            } else {
                                $user = \App\Models\Director::where('director_id', $letterhead->emp_code)->first();
                                if ($user) {
                                    $entityType = 'director';
                                    $notifyUsers->push($user);
                                } else {
                                    $user = \App\Models\SuperAdmin::where('ceo_id', $letterhead->emp_code)->first();
                                    if ($user) {
                                        $entityType = 'super_admin';
                                        $notifyUsers->push($user);
                                    }
                                }
                            }
                        }
                    }
                }

                // Create Notice Record
                $notice = \App\Models\Notice::create([
                    'title' => $letterhead->subject ?: 'Official Letterhead - ' . $letterhead->ref_no,
                    'notice_date' => $letterhead->letter_date,
                    'content' => $noticeContent, // 🔥 Formatted Content Goes Here
                    'target_audience' => $targetAudience,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'company_id' => $letterhead->company_id,
                    'target_company_id' => $letterhead->company_id,
                    'target_branch_id' => $letterhead->branch_id,
                    'status' => 'active',
                    'created_by' => auth()->id() ?? 1,
                    'requires_reply' => $requiresReply
                ]);

                // Notification Dispatcher
                $now = now();
                $notificationsData = [];

                foreach ($notifyUsers as $nu) {
                    $modelType = get_class($nu);
                    $userPortalUrl = '/admin/my-notices';
                    if ($modelType === 'App\Models\Employee') $userPortalUrl = '/employee/my-notices';
                    elseif ($modelType === 'App\Models\Member') $userPortalUrl = '/member/my-notices';
                    elseif ($modelType === 'App\Models\Customer') $userPortalUrl = '/customer/my-notices';
                    elseif ($modelType === 'App\Models\Director' || $modelType === 'App\Models\SuperAdmin') $userPortalUrl = '/admin/my-notices';

                    $notificationsData[] = [
                        'id' => \Illuminate\Support\Str::uuid()->toString(),
                        'type' => 'App\Notifications\NoticePublished',
                        'notifiable_type' => $modelType,
                        'notifiable_id' => $nu->id,
                        'data' => json_encode([
                            'title' => 'New Official Notice',
                            'message' => 'Ref: ' . $letterhead->ref_no . ' | Please check your notice board.',
                            'url' => $userPortalUrl,
                            'icon' => 'fa-envelope-open-text',
                            'colorClass' => 'text-primary'
                        ]),
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (!empty($notificationsData)) {
                    $chunks = array_chunk($notificationsData, 500);
                    foreach ($chunks as $chunk) {
                        \Illuminate\Support\Facades\DB::table('notifications')->insert($chunk);
                    }
                }
                $sentCount++;
            }

            return response()->json([
                'status' => 'success',
                'message' => "Successfully dispatched {$sentCount} letterhead(s) to the Notice Board!"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Backend Error: ' . $e->getMessage() . ' (Line: ' . $e->getLine() . ')'
            ], 500);
        }
    }

    public function printPreview($id)
    {
        $letterhead = \App\Models\Letterhead::with('branch', 'company')->findOrFail($id);

        $authUser = auth('sanctum')->user() ?? auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];

        if ($authUser && !$authUser->hasRole(['CEO', 'Director']) && !in_array($authUser->email, $developerEmails)) {
            if ($letterhead->branch_id != $authUser->branch_id) {
                abort(403, 'Strict Security: You are not authorized to view or print letterheads of other branches.');
            }
        }

        $empCode = $letterhead->emp_code;
        $paid_to_name = null;
        $paid_to_id = null;
        $paid_to_mobile = null;
        $paid_to_address = null;
        $paid_to_relation = null;
        $paid_to_relation_label = "Father's Name"; // 🔥 NAYA: Default label
        $paid_to_doj = '-';
        $paid_to_doj_label = "Date of Joining"; // 🔥 NAYA: Dynamic Date Label
        $paid_to_designation = null;

        if ($empCode && strtolower($empCode) !== 'all') {
            // 1. Check Employee
            $emp = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $empCode)->first();
            if ($emp) {
                $paid_to_name = $emp->full_name ?? null;
                $paid_to_id = $emp->member_id;
                $paid_to_mobile = $emp->contact_no ?? $emp->mobile ?? null;
                $paid_to_address = $emp->communication_address ?? $emp->address ?? null;
                $paid_to_doj = $emp->doj ?? '-';

                // 🔥 NAYA FIX: Marital Status Check for Employee
                $marital_status = $emp->marital_status ?? 'Unmarried';
                if (strtolower(trim($marital_status)) === 'married' && !empty($emp->spouse_name)) {
                    $paid_to_relation_label = "Spouse's Name";
                    $paid_to_relation = $emp->spouse_name;
                } else {
                    $paid_to_relation_label = "Father's Name";
                    $paid_to_relation = $emp->father_name ?? null;
                }

                $paid_to_designation = 'Employee';
                if (!empty($emp->designation_id)) {
                    $desg = \Illuminate\Support\Facades\DB::table('designations')->where('id', $emp->designation_id)->first();
                    if ($desg) $paid_to_designation = $desg->designation_name;
                }
            }
            // 2. Check Member
            if (!$paid_to_name) {
                $mem = \Illuminate\Support\Facades\DB::table('members')->where('member_id', $empCode)->first();
                if ($mem) {
                    $paid_to_name = $mem->member_name ?? $mem->full_name ?? null;
                    $paid_to_id = $mem->member_id;
                    $paid_to_mobile = $mem->mobile ?? null;
                    $paid_to_address = !empty($mem->communication_address)
                        ? $mem->communication_address
                        : ($mem->address ?? null);

                    $paid_to_doj = $mem->doj ?? '-';
                    $paid_to_designation = $mem->designation ?? 'Member';

                    // 🔥 NAYA FIX: Marital Status Check for Member
                    $marital_status = $mem->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($mem->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $mem->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $mem->father_name ?? null;
                    }
                }
            }
            // 3. Check Customer
            if (!$paid_to_name) {
                $cust = \Illuminate\Support\Facades\DB::table('customers')->where('customer_id', $empCode)->first();
                if ($cust) {
                    $paid_to_name = $cust->customer_name ?? $cust->full_name ?? null;
                    $paid_to_id = $cust->customer_id;
                    $paid_to_mobile = $cust->mobile ?? $cust->customer_mobile ?? null;
                    $paid_to_address = $cust->communication_address ?? $cust->present_address ?? $cust->address ?? $cust->permanent_address ?? null;
                    $paid_to_doj_label = 'Date of Registration';
                    $rawRegDate = $cust->registration_date ?? $cust->booking_date ?? null;
                    $paid_to_doj = $rawRegDate ? \Carbon\Carbon::parse($rawRegDate)->format('d/m/Y') : '-';
                    $paid_to_designation = 'Customer';

                    // 🔥 NAYA FIX: Marital Status Check for Customer
                    $marital_status = $cust->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($cust->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $cust->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $cust->father_name ?? null;
                    }
                }
            }
            // 4. Check Vendor
            if (!$paid_to_name) {
                $ven = \Illuminate\Support\Facades\DB::table('vendors')->where('vendor_id', $empCode)->first();
                if ($ven) {
                    $paid_to_name = $ven->full_name ?? $ven->vendor_name ?? null;
                    $paid_to_id = $ven->vendor_id;
                    $paid_to_mobile = $ven->contact_no ?? $ven->mobile ?? null;
                    $paid_to_address = $ven->communication_address ?? $ven->address ?? null;
                    $paid_to_designation = $ven->vendor_type ?? 'Vendor';

                    // 🔥 NAYA FIX: Marital Status Check for Vendor
                    $marital_status = $ven->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($ven->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $ven->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $ven->father_name ?? null;
                    }
                }
            }
            // 5. Check Land Owner
            if (!$paid_to_name) {
                $land = \Illuminate\Support\Facades\DB::table('landowners')
                    ->where('land_owner_id', $empCode)
                    ->orWhere('land_owner_id', $empCode)->first();
                if ($land) {
                    $paid_to_name = $land->landowner_name ?? $land->full_name ?? null;
                    $paid_to_id = $land->landowner_id ?? $land->land_owner_id ?? null;
                    $paid_to_mobile = $land->mobile1 ?? $land->mobile ?? null;
                    $paid_to_address = $land->address ?? null;
                    $paid_to_designation = 'Land Owner';

                    // 🔥 NAYA FIX: Marital Status Check for Land Owner
                    $marital_status = $land->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($land->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $land->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $land->father_name ?? null;
                    }
                }
            }
        }

        $records = [
            'ref_no' => $letterhead->ref_no,
            'letter_date' => $letterhead->letter_date,
            'letter_title' => $letterhead->subject ?? 'LETTERHEAD',
            'message' => $letterhead->message,
            'emp_code' => $letterhead->emp_code,
            'paid_to_name' => $paid_to_name ?: $letterhead->paid_to,
            'paid_to_id' => $paid_to_id,
            'paid_to_mobile' => $paid_to_mobile,
            'paid_to_address' => $paid_to_address ?: $letterhead->paid_to_address,
            'paid_to_relation' => $paid_to_relation,
            'paid_to_relation_label' => $paid_to_relation_label, // 🔥 NAYA: Dynamic label pass kar diya
            'paid_to_doj' => $paid_to_doj,
            'paid_to_doj_label' => $paid_to_doj_label, // 🔥 NAYA: Dynamic Date Label
            'paid_to_designation' => $paid_to_designation
        ];

        $companyForHeader = (empty($letterhead->company_id) || $letterhead->company_id === 'global') ? (\App\Models\Company::whereNull('parent_id')->first() ?? \App\Models\Company::find(1)) : \App\Models\Company::find($letterhead->company_id);
        $branchForHeader = (empty($letterhead->branch_id) || $letterhead->branch_id === 'all') ? null : \App\Models\Branch::find($letterhead->branch_id);

        return view('admin.print_letterhead', compact('records', 'companyForHeader', 'branchForHeader'));
    }
    // ========================================================
    // 🔥 UPLOAD SIGNED COPY (PDF/JPG/PNG) - MAX 500KB
    // ========================================================
    public function uploadSignedCopy(Request $request, $id)
    {
        // 512 KB = approx 500KB limit
        $request->validate([
            'signed_file' => 'required|mimes:pdf,jpg,jpeg,png|max:512',
        ], [
            'signed_file.max' => 'File size must not exceed 500 KB.',
            'signed_file.mimes' => 'Only PDF, JPG, or PNG files are allowed.'
        ]);

        $letterhead = \App\Models\Letterhead::findOrFail($id);

        if ($request->hasFile('signed_file')) {
            $file = $request->file('signed_file');
            $filename = 'signed_' . $id . '_' . time() . '.' . $file->getClientOriginalExtension();

            // Create folder if not exists
            $destinationPath = public_path('uploads/letterheads/signed');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            $file->move($destinationPath, $filename);

            // DB Update
            $letterhead->update(['signed_file_path' => 'uploads/letterheads/signed/' . $filename]);

            return response()->json([
                'status' => 'success',
                'message' => 'Signed copy uploaded successfully!',
                'path' => asset($letterhead->signed_file_path)
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'No file selected!'], 400);
    }

    // ========================================================
    // 🔥 SEND LETTERHEAD VIA EMAIL (VIA QUEUE JOB)
    // ========================================================
    public function sendEmail(Request $request)
    {
        $request->validate([
            'letterhead_id'   => 'required|exists:letterheads,id',
            'to_email'        => 'required|email',
            'message'         => 'required|string',
            'attachment_type' => 'required|in:only_lh,lh_with_other',
            'other_files.*'   => 'nullable|file|max:5120', // Max 5MB per file
        ]);

        try {
            $letterhead = Letterhead::findOrFail($request->letterhead_id);
            $attachmentPaths = [];

            // Agar form me "other files" attach ki hain, toh unhe pehle temporary save karna hoga
            // Kyunki Jobs background me run hote hain aur tab tak form ka $request data destroy ho chuka hota hai
            if ($request->attachment_type === 'lh_with_other' && $request->hasFile('other_files')) {
                $destinationPath = public_path('uploads/letterheads/temp_emails');

                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0777, true);
                }

                foreach ($request->file('other_files') as $file) {
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move($destinationPath, $filename);
                    $attachmentPaths[] = $destinationPath . '/' . $filename;
                }
            }

            // Job ko bhejne ke liye email data pack kar rahe hain
            $emailData = [
                'to_email' => $request->to_email,
                'cc_email' => $request->cc_email,
                'bcc_email' => $request->bcc_email,
                'subject' => $letterhead->subject ?: $letterhead->ref_no,
                'message' => $request->message
            ];

            // 🔥 Yahan par process Queue me dispatch ho jayega, user ko wait nahi karna padega
            SendLetterheadEmailJob::dispatch($letterhead->id, $emailData, $attachmentPaths);

            return response()->json([
                'status' => 'success',
                'message' => 'Email sent to background queue successfully! It will be dispatched shortly.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to queue email: ' . $e->getMessage()
            ], 500);
        }
    }


    public function prepareWhatsapp($id)
    {
        $letterhead = Letterhead::with('branch', 'company')->findOrFail($id);
        $empCode = $letterhead->emp_code;

        $mobile = null;
        $personName = $letterhead->paid_to ?: 'Sir/Madam';
        $personAddress = $letterhead->paid_to_address ?? null;
        $personRelation = null;
        $personRelationLabel = "Father's Name";
        $personDoj = '-';
        $personDojLabel = "Date of Joining";
        $personDesignation = null;

        if ($empCode && !in_array(strtolower(trim($empCode)), ['all', 'all employees', 'all members', 'all directors', 'all ceos', 'manual'])) {
            $found = false;

            // 1. Check Employee
            $emp = DB::table('adm_regist')->where('member_id', $empCode)->first();
            if ($emp) {
                $found = true;
                $personName = $emp->full_name ?? $personName;
                $mobile = $emp->contact_no ?? $emp->mobile ?? null;
                $personAddress = $emp->communication_address ?? $emp->address ?? $personAddress;
                $personDoj = !empty($emp->doj) ? \Carbon\Carbon::parse($emp->doj)->format('d/m/Y') : '-';

                $maritalStatus = $emp->marital_status ?? 'Unmarried';
                if (strtolower(trim($maritalStatus)) === 'married' && !empty($emp->spouse_name)) {
                    $personRelationLabel = "Spouse's Name";
                    $personRelation = $emp->spouse_name;
                } else {
                    $personRelationLabel = "Father's Name";
                    $personRelation = $emp->father_name ?? null;
                }

                $personDesignation = 'Employee';
                if (!empty($emp->designation_id)) {
                    $desg = DB::table('designations')->where('id', $emp->designation_id)->first();
                    if ($desg) $personDesignation = $desg->designation_name;
                }
            }

            // 2. Check Member
            if (!$found) {
                $mem = DB::table('members')->where('member_id', $empCode)->first();
                if ($mem) {
                    $found = true;
                    $personName = $mem->member_name ?? $mem->full_name ?? $personName;
                    $mobile = $mem->mobile ?? null;
                    $personAddress = $mem->communication_address ?? $mem->address ?? $personAddress;
                    $personDoj = !empty($mem->doj) ? \Carbon\Carbon::parse($mem->doj)->format('d/m/Y') : '-';
                    $personDesignation = $mem->designation ?? 'Member';

                    $maritalStatus = $mem->marital_status ?? 'Unmarried';
                    if (strtolower(trim($maritalStatus)) === 'married' && !empty($mem->spouse_name)) {
                        $personRelationLabel = "Spouse's Name";
                        $personRelation = $mem->spouse_name;
                    } else {
                        $personRelationLabel = "Father's Name";
                        $personRelation = $mem->father_name ?? null;
                    }
                }
            }

            // 3. Check Customer (Date of Registration in DD/MM/YYYY)
            if (!$found) {
                $cust = DB::table('customers')->where('customer_id', $empCode)->first();
                if ($cust) {
                    $found = true;
                    $personName = $cust->customer_name ?? $cust->full_name ?? $personName;
                    $mobile = $cust->mobile ?? $cust->customer_mobile ?? null;
                    $personAddress = $cust->communication_address ?? $cust->present_address ?? $cust->address ?? $cust->permanent_address ?? $personAddress;

                    $personDojLabel = 'Date of Registration';
                    $rawRegDate = $cust->registration_date ?? $cust->booking_date ?? null;
                    $personDoj = $rawRegDate ? \Carbon\Carbon::parse($rawRegDate)->format('d/m/Y') : '-';
                    $personDesignation = 'Customer';

                    $maritalStatus = $cust->marital_status ?? 'Unmarried';
                    if (strtolower(trim($maritalStatus)) === 'married' && !empty($cust->spouse_name)) {
                        $personRelationLabel = "Spouse's Name";
                        $personRelation = $cust->spouse_name;
                    } else {
                        $personRelationLabel = "Father's Name";
                        $personRelation = $cust->father_name ?? null;
                    }
                }
            }

            // 4. Check Vendor
            if (!$found) {
                $ven = DB::table('vendors')->where('vendor_id', $empCode)->first();
                if ($ven) {
                    $found = true;
                    $personName = $ven->full_name ?? $ven->vendor_name ?? $personName;
                    $mobile = $ven->contact_no ?? $ven->mobile ?? null;
                    $personAddress = $ven->communication_address ?? $ven->address ?? $personAddress;
                    $personDesignation = $ven->vendor_type ?? 'Vendor';

                    $maritalStatus = $ven->marital_status ?? 'Unmarried';
                    if (strtolower(trim($maritalStatus)) === 'married' && !empty($ven->spouse_name)) {
                        $personRelationLabel = "Spouse's Name";
                        $personRelation = $ven->spouse_name;
                    } else {
                        $personRelationLabel = "Father's Name";
                        $personRelation = $ven->father_name ?? null;
                    }
                }
            }

            // 5. Check Land Owner
            if (!$found) {
                $land = DB::table('landowners')->where('land_owner_id', $empCode)->first();
                if ($land) {
                    $found = true;
                    $personName = $land->land_owner_name ?? $land->landowner_name ?? $land->full_name ?? $personName;
                    $mobile = $land->mobile1 ?? $land->mobile ?? null;
                    $personAddress = $land->communication_address ?? $land->address ?? $personAddress;
                    $personDesignation = 'Land Owner';

                    $maritalStatus = $land->marital_status ?? 'Unmarried';
                    if (strtolower(trim($maritalStatus)) === 'married' && !empty($land->spouse_name)) {
                        $personRelationLabel = "Spouse's Name";
                        $personRelation = $land->spouse_name;
                    } else {
                        $personRelationLabel = "Father's Name";
                        $personRelation = $land->father_name ?? null;
                    }
                }
            }
        }

        // Format Indian 10-digit mobile to 91XXXXXXXXXX
        $cleanPhone = preg_replace('/[^0-9]/', '', (string)$mobile);
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '91' . $cleanPhone;
        }

        // Generate or reuse PDF via Browsershot
        if (!empty($letterhead->signed_file_path) && file_exists(public_path($letterhead->signed_file_path))) {
            $pdfUrl = asset($letterhead->signed_file_path);
        } else {
            $pdfDir = public_path('uploads/pdfs');
            if (!file_exists($pdfDir)) {
                mkdir($pdfDir, 0777, true);
            }

            $safeRef = preg_replace('/[^A-Za-z0-9_-]/', '_', $letterhead->ref_no);
            $fileName = "LH_{$letterhead->id}_{$safeRef}.pdf";
            $fullPath = $pdfDir . '/' . $fileName;

            // Render print view HTML & convert to PDF via Browsershot
            $companyForHeader = (empty($letterhead->company_id) || $letterhead->company_id === 'global')
                ? (Company::whereNull('parent_id')->first() ?? Company::find(1))
                : Company::find($letterhead->company_id);
            $branchForHeader = (empty($letterhead->branch_id) || $letterhead->branch_id === 'all')
                ? null
                : \App\Models\Branch::find($letterhead->branch_id);

            $records = [
                'ref_no'                  => $letterhead->ref_no,
                'letter_date'             => $letterhead->letter_date,
                'letter_title'            => $letterhead->subject ?? 'LETTERHEAD',
                'message'                 => $letterhead->message,
                'emp_code'                => $letterhead->emp_code,
                'paid_to_name'            => $personName,
                'paid_to_id'              => $empCode,
                'paid_to_mobile'          => $mobile,
                'paid_to_address'         => $personAddress,
                'paid_to_relation'        => $personRelation,
                'paid_to_relation_label'  => $personRelationLabel,
                'paid_to_doj'             => $personDoj,
                'paid_to_doj_label'       => $personDojLabel,
                'paid_to_designation'     => $personDesignation,
            ];

            $html = view('admin.print_letterhead', compact('records', 'companyForHeader', 'branchForHeader'))->render();

            $chromePath = file_exists('/usr/bin/google-chrome-stable')
                ? '/usr/bin/google-chrome-stable'
                : (file_exists('/usr/bin/chromium-browser') ? '/usr/bin/chromium-browser' : '/usr/bin/chromium');

            $chromeDataDir = '/tmp/chrome_www_data';
            if (!file_exists($chromeDataDir)) {
                @mkdir($chromeDataDir, 0777, true);
            }

            Browsershot::html($html)
                ->setChromePath($chromePath)
                ->setEnvironmentOptions([
                    'HOME' => '/tmp',
                    'XDG_CONFIG_HOME' => '/tmp/.chromium',
                    'XDG_CACHE_HOME' => '/tmp/.chromium',
                ])
                ->addChromiumArguments([
                    'no-sandbox',
                    'disable-setuid-sandbox',
                    'disable-dev-shm-usage',
                    'disable-gpu',
                    'disable-crash-reporter',
                    'user-data-dir=' . $chromeDataDir,
                ])
                ->format('A4')
                ->showBackground()
                ->save($fullPath);

            $pdfUrl = asset('uploads/pdfs/' . $fileName);
        }

        return response()->json([
            'status'  => 'success',
            'phone'   => $cleanPhone,
            'name'    => $personName,
            'ref_no'  => $letterhead->ref_no,
            'subject' => $letterhead->subject ?? 'Official Letterhead',
            'pdf_url' => $pdfUrl,
        ]);
    }

    /**
     * 🔥 BULK PRINT PREVIEW (Selected Letterheads)
     * URL: /{portal}/letterheads/print-bulk?ids=1,2,3
     */
    public function printBulkPreview(Request $request)
    {
        $idsParam = $request->query('ids', '');
        $ids = array_filter(array_map('intval', explode(',', $idsParam)));

        if (empty($ids)) {
            abort(400, 'No letterheads selected for bulk print.');
        }

        $query = \App\Models\Letterhead::with('branch', 'company')->whereIn('id', $ids);

        $authUser = auth('sanctum')->user() ?? auth()->user();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];

        if ($authUser && !$authUser->hasRole(['CEO', 'Director']) && !in_array($authUser->email, $developerEmails)) {
            if (!empty($authUser->branch_id)) {
                $query->where('branch_id', $authUser->branch_id);
            }
        }

        $letterheads = $query->orderByRaw("FIELD(id, " . implode(',', $ids) . ")")->get();

        if ($letterheads->isEmpty()) {
            abort(404, 'No accessible letterheads found.');
        }

        $bulkItems = [];
        foreach ($letterheads as $lh) {
            $bulkItems[] = $this->buildPrintPayload($lh);
        }

        return view('admin.print_letterhead_bulk', compact('bulkItems'));
    }

    /**
     * Reusable Payload Builder for Single & Bulk Print
     */
    private function buildPrintPayload($letterhead)
    {
        $empCode = $letterhead->emp_code;
        $paid_to_name = null;
        $paid_to_id = null;
        $paid_to_mobile = null;
        $paid_to_address = null;
        $paid_to_relation = null;
        $paid_to_relation_label = "Father's Name";
        $paid_to_doj = '-';
        $paid_to_doj_label = "Date of Joining";
        $paid_to_designation = null;

        if ($empCode && !in_array(strtolower(trim($empCode)), ['all', 'all employees', 'all members', 'all directors', 'all ceos', 'manual'])) {
            // 1. Check Employee
            $emp = DB::table('adm_regist')->where('member_id', $empCode)->first();
            if ($emp) {
                $paid_to_name = $emp->full_name ?? null;
                $paid_to_id = $emp->member_id;
                $paid_to_mobile = $emp->contact_no ?? $emp->mobile ?? null;
                $paid_to_address = $emp->communication_address ?? $emp->address ?? null;
                $paid_to_doj = $emp->doj ?? '-';

                $marital_status = $emp->marital_status ?? 'Unmarried';
                if (strtolower(trim($marital_status)) === 'married' && !empty($emp->spouse_name)) {
                    $paid_to_relation_label = "Spouse's Name";
                    $paid_to_relation = $emp->spouse_name;
                } else {
                    $paid_to_relation_label = "Father's Name";
                    $paid_to_relation = $emp->father_name ?? null;
                }

                $paid_to_designation = 'Employee';
                if (!empty($emp->designation_id)) {
                    $desg = DB::table('designations')->where('id', $emp->designation_id)->first();
                    if ($desg) $paid_to_designation = $desg->designation_name;
                }
            }

            // 2. Check Member
            if (!$paid_to_name) {
                $mem = DB::table('members')->where('member_id', $empCode)->first();
                if ($mem) {
                    $paid_to_name = $mem->member_name ?? $mem->full_name ?? null;
                    $paid_to_id = $mem->member_id;
                    $paid_to_mobile = $mem->mobile ?? null;
                    $paid_to_address = !empty($mem->communication_address) ? $mem->communication_address : ($mem->address ?? null);
                    $paid_to_doj = $mem->doj ?? '-';
                    $paid_to_designation = $mem->designation ?? 'Member';

                    $marital_status = $mem->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($mem->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $mem->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $mem->father_name ?? null;
                    }
                }
            }

            // 3. Check Customer
            if (!$paid_to_name) {
                $cust = DB::table('customers')->where('customer_id', $empCode)->first();
                if ($cust) {
                    $paid_to_name = $cust->customer_name ?? $cust->full_name ?? null;
                    $paid_to_id = $cust->customer_id;
                    $paid_to_mobile = $cust->mobile ?? $cust->customer_mobile ?? null;
                    $paid_to_address = $cust->communication_address ?? $cust->present_address ?? $cust->address ?? $cust->permanent_address ?? null;
                    $paid_to_doj_label = 'Date of Registration';
                    $rawRegDate = $cust->registration_date ?? $cust->booking_date ?? null;
                    $paid_to_doj = $rawRegDate ? \Carbon\Carbon::parse($rawRegDate)->format('d/m/Y') : '-';
                    $paid_to_designation = 'Customer';

                    $marital_status = $cust->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($cust->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $cust->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $cust->father_name ?? null;
                    }
                }
            }

            // 4. Check Vendor
            if (!$paid_to_name) {
                $ven = DB::table('vendors')->where('vendor_id', $empCode)->first();
                if ($ven) {
                    $paid_to_name = $ven->full_name ?? $ven->vendor_name ?? null;
                    $paid_to_id = $ven->vendor_id;
                    $paid_to_mobile = $ven->contact_no ?? $ven->mobile ?? null;
                    $paid_to_address = $ven->communication_address ?? $ven->address ?? null;
                    $paid_to_designation = $ven->vendor_type ?? 'Vendor';

                    $marital_status = $ven->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($ven->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $ven->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $ven->father_name ?? null;
                    }
                }
            }

            // 5. Check Land Owner
            if (!$paid_to_name) {
                $land = DB::table('landowners')->where('land_owner_id', $empCode)->first();
                if ($land) {
                    $paid_to_name = $land->land_owner_name ?? $land->landowner_name ?? $land->full_name ?? null;
                    $paid_to_id = $land->land_owner_id ?? $land->landowner_id ?? null;
                    $paid_to_mobile = $land->mobile1 ?? $land->mobile ?? null;
                    $paid_to_address = $land->communication_address ?? $land->address ?? null;
                    $paid_to_designation = 'Land Owner';

                    $marital_status = $land->marital_status ?? 'Unmarried';
                    if (strtolower(trim($marital_status)) === 'married' && !empty($land->spouse_name)) {
                        $paid_to_relation_label = "Spouse's Name";
                        $paid_to_relation = $land->spouse_name;
                    } else {
                        $paid_to_relation_label = "Father's Name";
                        $paid_to_relation = $land->father_name ?? null;
                    }
                }
            }
        }

        $records = [
            'ref_no'                 => $letterhead->ref_no,
            'letter_date'            => $letterhead->letter_date,
            'letter_title'           => $letterhead->subject ?? 'LETTERHEAD',
            'message'                => $letterhead->message,
            'emp_code'               => $letterhead->emp_code,
            'paid_to_name'           => $paid_to_name ?: $letterhead->paid_to,
            'paid_to_id'             => $paid_to_id,
            'paid_to_mobile'         => $paid_to_mobile,
            'paid_to_address'        => $paid_to_address ?: $letterhead->paid_to_address,
            'paid_to_relation'       => $paid_to_relation,
            'paid_to_relation_label' => $paid_to_relation_label,
            'paid_to_doj'            => $paid_to_doj,
            'paid_to_doj_label'      => $paid_to_doj_label,
            'paid_to_designation'    => $paid_to_designation
        ];

        $companyForHeader = (empty($letterhead->company_id) || $letterhead->company_id === 'global')
            ? (\App\Models\Company::whereNull('parent_id')->first() ?? \App\Models\Company::find(1))
            : \App\Models\Company::find($letterhead->company_id);

        $branchForHeader = (empty($letterhead->branch_id) || $letterhead->branch_id === 'all')
            ? null
            : \App\Models\Branch::find($letterhead->branch_id);

        return compact('records', 'companyForHeader', 'branchForHeader');
    }
}
