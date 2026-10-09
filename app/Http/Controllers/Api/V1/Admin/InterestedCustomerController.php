<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\InterestedCustomer;
use App\Models\Employee;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

class InterestedCustomerController extends Controller
{
    // ==========================================
    // 1. EXCEL TEMPLATE DOWNLOAD 
    // ==========================================
    public function downloadImportTemplate()
    {
        $headers = ['cust_name', 'mobile', 'email', 'address', 'remark', 'status', 'assigned_telecaller', 'reference', 'refer_by'];
        $csv = implode(',', $headers) . "\n";

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="Import_Template.csv"');
    }

    // ==========================================
    // 2. AUTO-GENERATE PROVIDER ID 
    // ==========================================
    public function getNextProviderId()
    {
        $latest = \App\Models\InterestedCustomer::where('provider_id', 'like', 'Pro_%')
            ->pluck('provider_id')
            ->map(function ($id) {
                return (int) str_replace('Pro_', '', $id);
            })
            ->max();

        $nextNumber = $latest ? $latest + 1 : 1;
        $nextId = 'Pro_' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);

        return response()->json(['status' => 'success', 'provider_id' => $nextId]);
    }

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        if (!$context) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);

        $role = strtolower($context->role_level);
        $isAdmin = $context->is_god || in_array($role, ['ceo', 'developer', 'admin', 'superadmin', 'manager']);
        $isDirector = $context->is_director;

        $type = $request->query('type', 'general');

        $viewSlug = $type === 'interested' ? 'interested_leads_view' : 'general_leads_view';
        $hasView = $isAdmin || in_array($viewSlug, $context->permissions ?? []);

        if (!$hasView && !$isAdmin) {
            return response()->json([
                'draw' => intval($request->draw ?? 0),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        $query = InterestedCustomer::with(['branch', 'company'])
            ->where('entry_status', 'active')
            ->orderBy('id', 'desc');

        $pendingQuery = InterestedCustomer::with(['branch', 'company'])
            ->where('entry_status', 'pending')
            ->orderBy('id', 'desc');

        if ($type === 'interested') {
            $query->whereRaw('LOWER(status) != ?', ['general']);
            $pendingQuery->whereRaw('LOWER(status) != ?', ['general']);
        } else {
            $query->whereRaw('LOWER(status) = ?', ['general']);
            $pendingQuery->whereRaw('LOWER(status) = ?', ['general']);
        }

        if (!$isAdmin) {
            $query->where('company_id', $context->company_id);
            $pendingQuery->where('company_id', $context->company_id);

            if (!$isDirector) {
                $context->branch_id ? $query->where('branch_id', $context->branch_id) : $query->whereNull('branch_id');

                $userIdentifier = $user->member_id ?? $context->profile_id;
                $userName = $user->full_name ?? $user->name ?? $user->member_name ?? '';

                $query->where(function ($q) use ($userIdentifier, $userName) {
                    $q->where('assigned_telecaller', $userIdentifier)
                        ->orWhere('called_by', $userIdentifier)
                        ->orWhere('assigned_telecaller', $userName)
                        ->orWhere('called_by', $userName);
                });

                if ($context->branch_id) {
                    $pendingQuery->where('branch_id', $context->branch_id);
                }

                $pendingQuery->where(function ($q) use ($userIdentifier, $userName) {
                    $q->where('assigned_telecaller', $userIdentifier)
                        ->orWhere('called_by', $userIdentifier)
                        ->orWhere('assigned_telecaller', $userName)
                        ->orWhere('called_by', $userName);
                });
            }
        }

        if ($request->has('draw')) {
            $dtQuery = clone $query;

            $totalRecords = $dtQuery->count();
            $filteredRecords = $totalRecords;

            if ($request->has('search') && !empty($request->search['value'])) {
                $searchValue = strtolower($request->search['value']);
                $dtQuery->where(function ($q) use ($searchValue) {
                    $q->whereRaw('LOWER(cust_name) LIKE ?', ["%{$searchValue}%"])
                        ->orWhere('mobile', 'LIKE', "%{$searchValue}%")
                        ->orWhereRaw('LOWER(assigned_telecaller) LIKE ?', ["%{$searchValue}%"]);
                });
                $filteredRecords = $dtQuery->count();
            }

            $data = $dtQuery->skip($request->start)->take($request->length)->get();
            $formattedData = [];

            $viewSlugBtn = $type === 'interested' ? 'interested_leads_view' : 'general_leads_view';
            $editSlugBtn = $type === 'interested' ? 'interested_leads_edit' : 'general_leads_edit';
            $deleteSlugBtn = $type === 'interested' ? 'interested_leads_delete' : 'general_leads_delete';

            foreach ($data as $d) {
                $compName = $d->company ? $d->company->company_name : '-';
                $bName = $d->branch ? $d->branch->branch_name : 'HO';
                $viewSlugBtn = $type === 'interested' ? 'interested_leads_view' : 'general_leads_view';
                $actions = '
                    <div class="action-btns">
                        <button class="btn btn-sm btn-light text-info view-btn secured-item" data-permission="' . $viewSlugBtn . '" data-id="' . $d->id . '"><i class="fas fa-eye"></i></button>
                        <button class="btn btn-sm btn-light text-primary edit-btn secured-item" data-permission="' . $editSlugBtn . '" data-id="' . $d->id . '"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm btn-light text-danger delete-btn secured-item" data-permission="' . $deleteSlugBtn . '" data-id="' . $d->id . '"><i class="fas fa-trash"></i></button>
                    </div>';

                $badgeColor = $type === 'interested' ? 'bg-primary' : 'bg-secondary';
                        // ---- MASKING LOGIC ADD KAREIN ----
                            $mobileStr = (string) $d->mobile;
                            $maskedMobile = strlen($mobileStr) > 4 ? str_repeat('x', strlen($mobileStr) - 4) . substr($mobileStr, -4) : $mobileStr;
                            
                            // Agar admin hai to click function wala span denge, warna sirf masked number
                            if ($isAdmin) {
                                $displayMobile = "<span class='reveal-mobile text-primary' style='cursor:pointer; font-weight:600;' data-full='{$mobileStr}' title='Pura number dekhne ke liye click karein'>{$maskedMobile}</span>";
                            } else {
                                $displayMobile = $maskedMobile;
                            }
                            // -----------------------------------
               $formattedData[] = [
                                    '<input type="checkbox" class="form-check-input row-checkbox border-dark" value="' . $d->id . '" style="transform: scale(1.2);">',
                                    "<b>{$compName}</b><br><small class='text-muted'>{$bName}</small>",
                                    $d->cust_name,
                                    $displayMobile, // Yahan $d->mobile ki jagah ise replace karein
                                    $d->required_for ?? '-',
                                    $d->refer_by ?? '-',
                                    $d->assigned_telecaller ?? '-',
                                    "<span class='badge {$badgeColor}'>{$d->status}</span>",
                                    $actions
                                ];
            }

            return response()->json([
                'draw' => intval($request->draw),
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data' => $formattedData
            ]);
        }

        $mainData = (clone $query)->take(300)->get();
        $pendingRequests = (clone $pendingQuery)->take(500)->get();

        $staffQuery = DB::table('adm_regist')->select('member_id as staff_id', 'full_name as name', 'role', 'emp_status');
        if (!$isAdmin && $context->company_id) {
            $staffQuery->where('company_id', $context->company_id);
        }
        $staffList = $staffQuery->get();

        $rawRefers = \App\Models\InterestedCustomer::whereNotNull('refer_by')
            ->where('refer_by', '!=', '')
            ->distinct()
            ->pluck('refer_by')
            ->toArray();

        $uniqueRefers = [];
        $seen = [];
        $staffIds = $staffList->pluck('staff_id')->map(function ($id) {
            return strtolower(trim($id));
        })->toArray();

        foreach ($rawRefers as $ref) {
            $clean = trim($ref);
            $lower = strtolower($clean);

            if (!empty($lower) && !in_array($lower, $seen) && !in_array($lower, $staffIds)) {
                $seen[] = $lower;
                $uniqueRefers[] = $clean;
            }
        }

        $todayQuery = \App\Models\InterestedCustomer::where('entry_status', 'active')
            ->whereDate('created_at', now()->toDateString());

        if ($type === 'interested') {
            $todayQuery->whereRaw('LOWER(status) != ?', ['general']);
        } else {
            $todayQuery->whereRaw('LOWER(status) = ?', ['general']);
        }

        if (!$isAdmin) {
            $todayQuery->where('company_id', $context->company_id);
            if (!$isDirector) {
                $userIdentifier = $user->member_id ?? $context->profile_id;
                $userName = $user->full_name ?? $user->name ?? $user->member_name ?? '';
                $todayQuery->where(function ($q) use ($userIdentifier, $userName) {
                    $q->where('assigned_telecaller', $userIdentifier)
                        ->orWhere('called_by', $userIdentifier)
                        ->orWhere('assigned_telecaller', $userName)
                        ->orWhere('called_by', $userName);
                });
            }
        }
        $todayCount = $todayQuery->count();

        return response()->json([
            'status'           => 'success',
            'general'          => $mainData,
            'pending_requests' => $pendingRequests,
            'auth_role'        => $context->role_level,
            'auth_company'     => $context->company_id,
            'auth_branch'      => $context->branch_id,
            'auth_profile_id'  => $context->profile_id,
            'staff_list'       => $staffList,
            'custom_refers'    => $uniqueRefers,
            'today_count'      => $todayCount,
        ], 200, [], JSON_INVALID_UTF8_IGNORE);
    }

    public function downloadExport(Request $request)
    {
        if (!auth()->check() && !auth('sanctum')->check()) {
            if ($request->wantsJson() || $request->is('api/*')) return response()->json(['error' => 'Unauthorized'], 401);
            return redirect()->route('admin.login');
        }

        if (!auth()->check() && auth('sanctum')->check()) {
            auth()->setUser(auth('sanctum')->user());
        }

        $context = $this->getGlobalContext();
        $user = auth()->user();
        $type = $request->query('type', 'general');

        $query = \App\Models\InterestedCustomer::with(['company', 'branch'])->where('entry_status', 'active');

        if ($type === 'interested') {
            $query->whereRaw('LOWER(status) != ?', ['general']);
        } else {
            $query->whereRaw('LOWER(status) = ?', ['general']);
        }

        if (!$context->is_god && !in_array(strtolower($context->role_level), ['ceo', 'developer', 'admin', 'superadmin', 'manager'])) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director) {
                $context->branch_id ? $query->where('branch_id', $context->branch_id) : $query->whereNull('branch_id');
                $query->where(function ($q) use ($context, $user) {
                    $q->where('assigned_telecaller', $context->profile_id)
                        ->orWhere('assigned_telecaller', $user->member_id ?? 'xx')
                        ->orWhereNull('assigned_telecaller');
                });
            }
        }

        if ($request->filled('from_date') && $request->filled('to_date')) $query->whereBetween('date', [$request->from_date, $request->to_date]);
        if ($request->filled('followup_month')) $query->where('followup_month', $request->followup_month);
        if ($request->filled('refer_by')) $query->where('refer_by', $request->refer_by);
        if ($request->filled('budget_from') && $request->filled('budget_to')) $query->whereBetween('budget', [$request->budget_from, $request->budget_to]);
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('cust_name', 'LIKE', "%{$search}%")->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('interested_customers');
        $columns = array_values(array_diff($columns, ['id', 'company_id', 'branch_id']));

        $exportData = [];

        $query->chunk(2000, function ($records) use (&$exportData, $columns) {
            foreach ($records as $record) {
                $row = [];
                $row['COMPANY NAME'] = $record->company ? $record->company->company_name : 'N/A';
                $row['BRANCH NAME'] = $record->branch ? $record->branch->branch_name : 'Head Office';

                foreach ($columns as $col) {
                    $row[strtoupper($col)] = $record->{$col};
                }
                $exportData[] = $row;
            }
        });

        return response()->json(['status' => 'success', 'data' => $exportData]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);

        $isAdmin = $context->is_god || in_array(strtolower($context->role_level), ['ceo', 'developer', 'admin']);

        $rules = [
            'cust_name'    => 'required',
            'mobile'       => 'required',
            'project_id'   => 'required|integer',
            'required_for' => 'required|integer'
        ];

        if ($isAdmin) $rules['company_id'] = 'required|exists:companies,id';

        $request->validate($rules);

        $entryType = $request->input('entry_type', 'direct');
        $data = $request->except(['_token', 'entry_type']);

        if (empty($data['branch_id'])) $data['branch_id'] = null;

        if (!$isAdmin && !$context->is_director) {
            $data['company_id'] = $context->company_id;
            $data['branch_id'] = $context->branch_id;
            if (empty($data['assigned_telecaller'])) {
                $data['assigned_telecaller'] = $context->profile_id;
            }
        } else {
            $data['company_id'] = $request->company_id ?? $context->company_id;
        }

        $data['entry_status'] = ($entryType === 'request') ? 'pending' : 'active';

        if ($request->is_member == 1) {
            $existing = \App\Models\InterestedCustomer::where('mobile', $request->mobile)->first();
            if ($existing && $existing->is_member != 1) {
                $data['is_member'] = 1;
                $data['entry_date'] = $request->entry_date ?? date('Y-m-d');
                $existing->update($data);
                return response()->json(['status' => 'success', 'message' => 'Lead saved successfully.']);
            }
        }

        $isDuplicate = \App\Models\InterestedCustomer::where('assigned_telecaller', $request->assigned_telecaller)
            ->where('cust_name', $request->cust_name)
            ->where('mobile', $request->mobile)
            ->where('status', $request->status)
            ->exists();

        if ($isDuplicate) {
            return response()->json([
                'success' => false,
                'is_duplicate' => true,
                'message' => 'Ye entry pehle se maujood hai!'
            ]);
        }

       $lead = \App\Models\InterestedCustomer::create($data);

        // 🔥 MISTAKE FIX: Yahan check karna zaroori hai ki lead Member ne add na ki ho 🔥
        // Agar is_member == 1 hai, toh TelecallerAllocation me entry nahi jayegi!
        if (!empty($data['assigned_telecaller']) && $request->is_member != 1) {
            $user = auth()->user();
            $assigneeId = $user->id;
            $assigneeType = get_class($user);

            if (!empty($data['assigned_telecaller'])) {
                $assigneeType = 'App\Models\Employee';

                if (!is_numeric($data['assigned_telecaller'])) {
                    $empId = \Illuminate\Support\Facades\DB::table('adm_regist')
                        ->where('member_id', $data['assigned_telecaller'])
                        ->value('id');

                    if ($empId) $assigneeId = $empId;
                } else {
                    $assigneeId = $data['assigned_telecaller'];
                }
            }

            $today = now()->toDateString();

            $telecallerTask = \Illuminate\Support\Facades\DB::table('tasks')
                ->where('assignee_id', $assigneeId)
                ->where('assignee_type', $assigneeType)
                ->whereDate('created_at', $today)
                ->latest('id')
                ->first();

            if ($telecallerTask) {
                $validTaskId = $telecallerTask->id;
            } else {
                $fallbackTodayTask = \Illuminate\Support\Facades\DB::table('tasks')
                    ->whereDate('created_at', $today)
                    ->latest('id')
                    ->first();

                if ($fallbackTodayTask) {
                    $validTaskId = $fallbackTodayTask->id;
                } else {
                    $fallbackTask = \Illuminate\Support\Facades\DB::table('tasks')->latest('id')->first();
                    $validTaskId = $fallbackTask ? $fallbackTask->id : 1;
                }
            }

            if ($validTaskId > 0) {
                \Illuminate\Support\Facades\DB::table('tasks')
                    ->where('id', $validTaskId)
                    ->increment('target_count', 1);
            }

            \App\Models\TelecallerAllocation::create([
                'task_id'         => $validTaskId,
                'phase_id'        => $data['required_for'],
                'customer_id'     => $lead->id,
                'assignee_type'   => $assigneeType,
                'assignee_id'     => $assigneeId,
                'call_status'     => 'Pending',
                'assigned_status' => $lead->status ?? 'General',
                'remark'          => '✨ [Manual Entry] Telecaller ne khud add kiya hai.',
                'is_rollover'     => 0,
            ]);

            $lead->update(['is_assigned' => 1]);
        }

        return response()->json(['status' => 'success', 'message' => 'Lead saved and added to Calling Portal successfully']);
    }

    public function show($id)
        {
            $context = $this->getGlobalContext();
            $customer = \App\Models\InterestedCustomer::with(['branch', 'company'])->find($id);

            if (!$customer) return response()->json(['status' => 'error', 'message' => 'Not found'], 404);

            if ($context->is_director && $customer->company_id != $context->company_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope'], 403);
            }

            // 🔥 MEMBER KI TIMELINE BANANE KA LOGIC 🔥
            if ($customer->is_member == 1 && !empty($customer->remark)) {
                $formattedHistory = [];
                $remarkBlocks = explode("\n---\n", $customer->remark); // Separator se tod diya
                
                foreach ($remarkBlocks as $block) {
                    $parts = explode(" | ", $block, 3);
                    
                    if (count($parts) === 3) {
                        $formattedHistory[] = [
                            'caller' => 'Member', 
                            'date'   => trim($parts[0]),
                            'status' => trim($parts[1]),
                            'remark' => trim($parts[2])
                        ];
                    } else {
                        $formattedHistory[] = [
                            'caller' => 'Previous Note', 
                            'date'   => '-',
                            'status' => 'General',
                            'remark' => trim($block)
                        ];
                    }
                }
                // Ye array member blade file ka JS catch kar lega aur Timeline dikha dega
                $customer->history_records = $formattedHistory;
            }

            return response()->json(['status' => 'success', 'data' => $customer]);
        }

    public function update(Request $request, $id)
        {
            $context = $this->getGlobalContext();
            $customer = \App\Models\InterestedCustomer::findOrFail($id);

            if ($context->is_director && $customer->company_id != $context->company_id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized Action'], 403);
            }

            $request->validate([
                'project_id'   => 'required|integer',
                'required_for' => 'required|integer'
            ]);

            $data = $request->except(['_token', '_method', 'entry_type']);
            if (empty($data['branch_id'])) $data['branch_id'] = null;

            // 🔥 1. SIRF MEMBER KE LIYE NAYA REMARK LOGIC (is_member == 1) 🔥
            if ($customer->is_member == 1) {
                if ($request->filled('remark')) {
                    $dateStr = now()->format('d M Y, h:i A'); // Eg: 24 Sep 2026, 10:30 AM
                    $status = $request->status ?? 'Updated';
                    $newRemarkText = trim($request->remark);
                    
                    // Member ke remark ko ek format de diya
                    $formattedRemark = "{$dateStr} | {$status} | {$newRemarkText}";

                    if (!empty($customer->remark)) {
                        // Purana remark niche, naya upar
                        $data['remark'] = $formattedRemark . "\n---\n" . $customer->remark;
                    } else {
                        $data['remark'] = $formattedRemark;
                    }
                } else {
                    // Agar khali save kiya to purana remark delete na ho
                    unset($data['remark']); 
                }
            }

            // 🔥 2. MAIN TABLE UPDATE (Dono ke liye chalega) 🔥
            $customer->update($data);

            // 🔥 3. AAPKA ORIGINAL EMPLOYEE LOGIC (Sirf Employee ke liye chalega) 🔥
            // Member yahan koi entry nahi karega aur na hi telecaller allocation ko chhuega
            if ($customer->is_member != 1) {
                $user = auth()->user();
                $assigneeId = $user->id;
                $assigneeType = get_class($user);

                if (!empty($data['assigned_telecaller'])) {
                    $assigneeType = 'App\Models\Employee';

                    if (!is_numeric($data['assigned_telecaller'])) {
                        $empId = \Illuminate\Support\Facades\DB::table('adm_regist')
                            ->where('member_id', $data['assigned_telecaller'])
                            ->value('id');

                        if ($empId) $assigneeId = $empId;
                    } else {
                        $assigneeId = $data['assigned_telecaller'];
                    }
                }

                $today = now()->toDateString();

                $telecallerTask = \Illuminate\Support\Facades\DB::table('tasks')
                    ->where('assignee_id', $assigneeId)
                    ->where('assignee_type', $assigneeType)
                    ->whereDate('created_at', $today)
                    ->latest('id')
                    ->first();

                if ($telecallerTask) {
                    $validTaskId = $telecallerTask->id;
                } else {
                    $fallbackTodayTask = \Illuminate\Support\Facades\DB::table('tasks')
                        ->whereDate('created_at', $today)
                        ->latest('id')
                        ->first();

                    if ($fallbackTodayTask) {
                        $validTaskId = $fallbackTodayTask->id;
                    } else {
                        $fallbackTask = \Illuminate\Support\Facades\DB::table('tasks')->latest('id')->first();
                        $validTaskId = $fallbackTask ? $fallbackTask->id : 1;
                    }
                }

                $allocation = \App\Models\TelecallerAllocation::where('customer_id', $customer->id)->first();

                if ($allocation) {
                    $oldTaskId = $allocation->task_id;

                    $allocation->update([
                        'phase_id'        => $customer->required_for,
                        'assigned_status' => $customer->status,
                        'assignee_id'     => $assigneeId,
                        'assignee_type'   => $assigneeType,
                        'task_id'         => $validTaskId,
                        'call_status'     => 'Pending',
                        'called_at'       => null,
                        'created_at'      => now(),
                        'is_rollover'     => 0
                    ]);

                    if ($validTaskId > 0 && $oldTaskId != $validTaskId) {
                        \Illuminate\Support\Facades\DB::table('tasks')
                            ->where('id', $validTaskId)
                            ->increment('target_count', 1);
                    }
                } elseif (!empty($data['assigned_telecaller'])) {
                    \App\Models\TelecallerAllocation::create([
                        'task_id'         => $validTaskId,
                        'phase_id'        => $customer->required_for,
                        'customer_id'     => $customer->id,
                        'assignee_type'   => $assigneeType,
                        'assignee_id'     => $assigneeId,
                        'call_status'     => 'Pending',
                        'assigned_status' => $customer->status ?? 'General',
                        'remark'          => '✨ [Manual Update] Telecaller ne update karke add kiya.',
                        'is_rollover'     => 0,
                    ]);

                    if ($validTaskId > 0) {
                        \Illuminate\Support\Facades\DB::table('tasks')
                            ->where('id', $validTaskId)
                            ->increment('target_count', 1);
                    }

                    $customer->update(['is_assigned' => 1]);
                }
            }

            return response()->json(['status' => 'success', 'message' => 'Customer Updated Successfully']);
        }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $customer = InterestedCustomer::findOrFail($id);

        if ($context->is_director && $customer->company_id != $context->company_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Action'], 403);
        }

        $customer->delete();
        return response()->json(['status' => 'success', 'message' => 'Customer Deleted Successfully']);
    }

    public function updateEntryStatus(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $isAdmin = $context->is_god || in_array(strtolower($context->role_level), ['ceo', 'developer']);

        if (!$isAdmin && !$context->is_director) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Action'], 403);
        }

        $request->validate(['entry_status' => 'required|in:active,inactive']);
        $customer = InterestedCustomer::findOrFail($id);

        if ($context->is_director && $customer->company_id != $context->company_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope'], 403);
        }

        $customer->update(['entry_status' => $request->entry_status]);
        $statusMsg = $request->entry_status == 'active' ? 'Approved' : 'Rejected';

        return response()->json(['status' => 'success', 'message' => "Lead Request $statusMsg Successfully."]);
    }

    public function assignTelecaller(Request $request)
    {
        $request->validate([
            'id_from' => 'required|integer',
            'id_to' => 'required|integer',
            'telecaller_id' => 'required|string',
        ]);

        $id_from = $request->id_from;
        $id_to = $request->id_to;
        $telecaller_id = $request->telecaller_id;

        $force_assign = filter_var($request->input('force_assign', false), FILTER_VALIDATE_BOOLEAN);

        $alreadyAssigned = \App\Models\InterestedCustomer::whereBetween('id', [$id_from, $id_to])
            ->whereNotNull('called_by')
            ->where('called_by', '!=', '')
            ->pluck('id')
            ->toArray();

        if (count($alreadyAssigned) > 0 && !$force_assign) {
            return response()->json([
                'status' => 'conflict',
                'message' => count($alreadyAssigned) . ' leads pehle se assign hain.',
                'assigned_count' => count($alreadyAssigned),
                'assigned_ids' => $alreadyAssigned
            ]);
        }

        \App\Models\InterestedCustomer::whereBetween('id', [$id_from, $id_to])
            ->update([
                'called_by' => $telecaller_id,
                'assigned_telecaller' => $telecaller_id
            ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Telecaller successfully assign ho gaya hai!'
        ]);
    }

    public function filterReports(Request $request)
    {
        $context = $this->getGlobalContext();
        $isAdmin = $context->is_god || in_array(strtolower($context->role_level), ['ceo', 'developer']);

        $query = InterestedCustomer::with(['branch', 'company'])->where('entry_status', 'active');

        if (!$isAdmin && !$context->is_director) {
            $query->where('company_id', $context->company_id)
                ->where('branch_id', $context->branch_id)
                ->where(function ($q) use ($context) {
                    $q->where('assigned_telecaller', $context->profile_id)
                        ->orWhereNull('assigned_telecaller')
                        ->orWhere('assigned_telecaller', '');
                });
        } elseif ($context->is_director) {
            $query->where('company_id', $context->company_id);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('date', [$request->from_date, $request->to_date]);
        }
        if ($request->filled('followup_month')) $query->where('followup_month', $request->followup_month);
        if ($request->filled('refer_by')) $query->where('refer_by', $request->refer_by);
        if ($request->filled('budget_from') && $request->filled('budget_to')) {
            $query->whereBetween('budget', [$request->budget_from, $request->budget_to]);
        }

        $data = $query->get();
        if ($data->isEmpty()) return response()->json(['status' => false, 'message' => "No records found."]);
        return response()->json(['status' => true, 'data' => $data]);
    }

    public function import(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'leads' => 'required|array',
            'company_id' => 'required',
            'branch_id' => 'nullable',
            'provider_name' => 'required',
            'provider_id' => 'required',
        ]);

        $inserted = 0;
        $duplicates = 0;

        foreach ($request->leads as $row) {
            $mobile = isset($row['mobile']) ? trim($row['mobile']) : null;

            if (!$mobile) {
                continue;
            }

            if (\App\Models\InterestedCustomer::where('mobile', $mobile)->exists()) {
                $duplicates++;
                continue;
            }

            \App\Models\InterestedCustomer::create([
                'company_id' => $request->company_id,
                'branch_id' => $request->branch_id,
                'provider_id' => $request->provider_id,
                'provider_name' => $request->provider_name,
                'is_member' => $request->is_member ? 1 : 0,
                'member_id' => $request->is_member ? $request->member_id : null,

                'cust_name' => $row['cust_name'] ?? 'Unknown',
                'mobile' => $mobile,
                'email' => $row['email'] ?? null,
                'address' => $row['address'] ?? null,
                'remark' => $row['remark'] ?? null,
                'status' => $request->is_member ? 'Pending' : ($row['status'] ?? 'Pending'),
                'entry_status' => 'active',
                'required_for' => $row['required_phase'] ?? ($row['required_for'] ?? null),
                'assigned_telecaller' => $row['assigned_telecaller'] ?? null,
                'reference' => $row['reference'] ?? null,
                'refer_by' => $row['refer_by'] ?? null,
                'date' => date('Y-m-d'),
            ]);

            $inserted++;
        }

        return response()->json([
            'status' => 'success',
            'inserted' => $inserted,
            'db_duplicates' => $duplicates
        ]);
    }

    public function checkMobile(Request $request)
    {
        $query = \App\Models\InterestedCustomer::where('mobile', $request->mobile);

        if ($request->has('exclude_id') && !empty($request->exclude_id)) {
            $query->where('id', '!=', $request->exclude_id);
        }

        $query->where('is_member', 1);

        $exists = $query->exists();

        return response()->json(['exists' => $exists]);
    }

    public function getReportEmployees(Request $request)
    {
        $branches = $request->branches ?? [];
        $depts = $request->depts ?? [];

        $query = \Illuminate\Support\Facades\DB::table('adm_regist');

        if (!empty($branches)) {
            if (in_array("", $branches)) {
                $query->where(function ($q) use ($branches) {
                    $q->whereIn('branch_id', array_filter($branches))
                        ->orWhereNull('branch_id')
                        ->orWhere('branch_id', '');
                });
            } else {
                $query->whereIn('branch_id', $branches);
            }
        }

        if (!empty($depts)) {
            $query->whereIn('department_id', $depts);
        }

        $emps = $query->select('id', 'member_id', 'full_name')->get();

        return response()->json(['success' => true, 'data' => $emps, 'departments' => $depts]);
    }

    public function generatePerformanceReport(Request $request)
    {
        $emps = $request->employees ?? [];
        $from = $request->from_date;
        $to = $request->to_date;

        $query = \App\Models\InterestedCustomer::query();

        if ($from) $query->whereDate('created_at', '>=', $from);
        if ($to) $query->whereDate('created_at', '<=', $to);

        if (!empty($emps)) {
            $query->whereIn('assigned_telecaller', $emps);
        }

        $report = $query->select('assigned_telecaller', DB::raw('count(*) as total'))
            ->groupBy('assigned_telecaller')
            ->get();

        return response()->json(['success' => true, 'data' => $report]);
    }

    public function allocateFreshCustomers(Request $request)
    {
        $telecallerId = $request->input('telecaller_id');
        $targetCount = (int) $request->input('target_count', 10);
        $providerId = $request->input('provider_id');

        $assignedCount = 0;
        $allocatedIds = [];

        if (!empty($providerId)) {
            $providerLeads = \App\Models\InterestedCustomer::where('provider_id', $providerId)
                ->where('entry_status', 'active')
                ->whereNull('assigned_telecaller')
                ->orderBy('id', 'asc')
                ->limit($targetCount)
                ->pluck('id')
                ->toArray();

            $allocatedIds = array_merge($allocatedIds, $providerLeads);
        }

        $remainingCount = $targetCount - count($allocatedIds);
        if ($remainingCount > 0) {
            $fallbackLeads = \App\Models\InterestedCustomer::whereNull('assigned_telecaller')
                ->where('entry_status', 'active')
                ->when(!empty($providerId), function ($query) use ($providerId) {
                    return $query->where(function ($q) use ($providerId) {
                        $q->where('provider_id', '!=', $providerId)
                            ->orWhereNull('provider_id');
                    });
                })
                ->orderBy('id', 'asc')
                ->limit($remainingCount)
                ->pluck('id')
                ->toArray();

            $allocatedIds = array_merge($allocatedIds, $fallbackLeads);
        }

        if (!empty($allocatedIds)) {
            \App\Models\InterestedCustomer::whereIn('id', $allocatedIds)->update([
                'assigned_telecaller' => $telecallerId,
                'updated_at' => now()
            ]);
            $assignedCount = count($allocatedIds);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Successfully allocated {$assignedCount} leads!",
            'allocated_count' => $assignedCount
        ]);
    }

    public function getMemberLeadsSummary($member_id)
    {
        $summary = \App\Models\InterestedCustomer::where('is_member', 1)
            ->where('member_id', $member_id)
            ->select('status', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    public function getMemberPortalLeads(Request $request)
        {
            $context = $this->getGlobalContext();
            $role = strtolower($context->role_level ?? '');
            $isAdmin = $context->is_god || in_array($role, ['ceo', 'developer', 'admin', 'superadmin', 'manager']);

            // 🔥 BASE QUERY: is_member hamesha 1 rahega
            $query = \App\Models\InterestedCustomer::query()->where('is_member', 1);

            // 🔥 ADMIN VS MEMBER DATA VISIBILITY 🔥
            if (!$isAdmin) {
                // Member ko strict sirf apna data dikhega
                $memberId = $context->profile_id ?? $request->member_id;
                if (empty($memberId)) {
                    return response()->json(['success' => true, 'current_page' => 1, 'last_page' => 1, 'data' => []]);
                }
                $query->where('member_id', $memberId);
            }
            // NOTE: Admin ke case me ye condition bypass hogi, usko 'is_member = 1' wali SAARI leads dikhengi

            if ($request->filled('mobile')) {
                $searchMobile = trim($request->mobile);
                $query->where(function ($q) use ($searchMobile) {
                    $q->where('mobile', 'like', '%' . $searchMobile . '%')->orWhere('alternate_no', 'like', '%' . $searchMobile . '%');
                });
            }
            if ($request->filled('name')) $query->where('cust_name', 'like', '%' . trim($request->name) . '%');
            if ($request->filled('address')) $query->where('address', 'like', '%' . trim($request->address) . '%');
            if ($request->filled('status')) $query->where('status', $request->status);
            if ($request->filled('date')) $query->whereDate('created_at', $request->date);

            $today = now()->toDateString();
            $threeDaysAgo = now()->subDays(3)->toDateString();
            $rolloverStatuses = "('Busy', 'Switch Off', 'Switched Off', 'DND/Call Rejected', 'Not Reachable', 'Not Answering')";
            $priorityStatuses = "('Follow Up', 'Interested', 'Highly Interested', 'Connected', 'Call Back Requested')";

            $query->orderByRaw("
                CASE 
                    WHEN status IN $priorityStatuses AND (followup_date IS NULL OR followup_date <= ?) THEN 1
                    WHEN followup_date IS NOT NULL AND followup_date <= ? THEN 2
                    WHEN status IN $rolloverStatuses AND DATE(updated_at) >= ? THEN 3
                    WHEN status IN ('Pending', 'General') THEN 4 ELSE 5
                END ASC
            ", [$today, $today, $threeDaysAgo])
                ->orderBy('followup_date', 'asc')->orderBy('updated_at', 'desc')->orderBy('id', 'desc');

            $leads = $query->paginate(10); // 10 ke chunks me load

            return response()->json([
                'success' => true,
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
                'data' => $leads->items()
            ]);
        }

    public function downloadMemberTemplate()
    {
        $context = $this->getGlobalContext();

        $query = \App\Models\Phase::where('company_id', $context->company_id);
        if ($context->branch_id) {
            $query->where('branch_id', $context->branch_id);
        }
        $phaseNames = $query->pluck('phase_name')->toArray();

        $phaseHelpText = !empty($phaseNames) ? implode(' | ', $phaseNames) : 'Any Phase';

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=Member_Leads_Template.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['cust_name', 'mobile', 'email', 'address', 'remark', 'required_phase', 'reference', 'refer_by'];

        $callback = function () use ($columns, $phaseHelpText) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, [
                'Satyam Singh',
                '9999999999',
                'satyam@email.com',
                'Patna, Bihar',
                'Call after 5PM',
                $phaseHelpText,
                'Facebook Ads',
                'Self'
            ]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
