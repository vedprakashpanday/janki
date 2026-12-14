<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeclarationForm;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeclarationFormApiController extends Controller
{
    /**
     * Unified Permission Checker (RBAC + GBAC + DBAC + God Mode)
     */
    private function checkPermission(string $action): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if ($context && ($context->is_god || $this->hasModuleAdminPower($context, 'declaration_form') || $this->hasModuleAdminPower($context, 'declaration_dir'))) {
            return true;
        }

        $livePerms = self::getLiveActivePermissions($user);

        if ($action === 'add') {
            return in_array('declaration_form_add_direct', $livePerms)
                || in_array('declaration_form_add_request', $livePerms)
                || in_array('declaration_dir_add_direct', $livePerms)
                || in_array('declaration_dir_add_request', $livePerms)
                || ($context && $context->is_member); // Members hamesha request submit kar sakte hain
        }

        return in_array("declaration_form_{$action}", $livePerms)
            || in_array("declaration_dir_{$action}", $livePerms);
    }

    /**
     * Shared Query Builder for Today (index) & All-Time (directory)
     */
    private function buildScopedQuery(Request $request, bool $todayOnly = false)
    {
        $context = $this->getGlobalContext();

        $query = DeclarationForm::with([
            'company:id,company_name,company_code',
            'branch:id,branch_name',
            'customer:id,customer_name,customer_id,customer_code,company_id,branch_id,team_head',
            'managingDirector:id,full_name,ceo_id',
        ]);

        if ($todayOnly) {
            $query->whereDate('created_at', now()->toDateString());
        }

        // Visibility Scoping
        // Visibility Scoping
        if (!$context->is_god) {
            if ($context->is_member) {
                $profileId = (string) $context->profile_id;
                $wildcardId = str_replace('/', '%', $profileId);
                $downlineIds = [];
                $this->getAllDownlineIds($profileId, $downlineIds);
                $allAllowedMembers = array_unique(array_merge([$profileId], $downlineIds));

                $query->where(function ($q) use ($profileId, $wildcardId, $allAllowedMembers) {
                    $q->where('created_by', $profileId)
                        ->orWhere('declaration_form', 'LIKE', '%' . $wildcardId . '%')
                        ->orWhereHas('customer', function ($cq) use ($profileId, $allAllowedMembers) {
                            $cq->where('team_head', $profileId)
                                ->orWhere('created_by', $profileId)
                                ->orWhereIn('member_id', $allAllowedMembers);
                        });
                });
            } elseif ($context->is_employee) {
                $query->where('created_by', (string) $context->profile_id);
            } elseif ($context->is_director) {
                $query->where('company_id', $context->company_id);
            }
        }

        return $query;
    }

    private function getAllDownlineIds($sponsorId, &$allIds = [])
    {
        $children = Member::where('sponsor_id', $sponsorId)->pluck('member_id')->toArray();
        foreach ($children as $childId) {
            if (!in_array($childId, $allIds)) {
                $allIds[] = $childId;
                $this->getAllDownlineIds($childId, $allIds);
            }
        }
        return $allIds;
    }

    private function getLoggedInMemberPosition($context): int
    {
        if (!$context || !$context->is_member || empty($context->profile_id)) {
            return 12;
        }
        $member = Member::where('member_id', $context->profile_id)->first();
        if ($member && !empty($member->designation_id)) {
            $desig = Designation::find($member->designation_id);
            if ($desig && !empty($desig->position)) {
                return (int) $desig->position;
            }
        }
        return 12;
    }


    private function formatCommissionRows(array $rawRows): array
    {
        $allDesigs = Designation::where('status', 'active')->get()->keyBy('id');
        $uniqueByPos = $allDesigs->unique('position')->values();

        $formatted = [];
        foreach ($rawRows as $row) {
            $fromId = $row['designation_from'] ?? null;
            $toId   = $row['designation_to'] ?? null;
            $type   = strtolower($row['discount_type'] ?? 'both');

            $fromObj = $fromId ? $allDesigs->get($fromId) : null;
            $toObj   = $toId ? $allDesigs->get($toId) : null;

            $plotSum = 0;
            $constSum = 0;

            if ($fromObj && $toObj) {
                if ((int) $fromObj->id === (int) $toObj->id) {
                    // Same designation ID -> No sum, direct value
                    if (in_array($type, ['plot', 'both'])) {
                        $plotSum = round((float) ($fromObj->plot_commission ?? 0), 2);
                    }
                    if (in_array($type, ['construction', 'both'])) {
                        $constSum = round((float) ($fromObj->construction_commission ?? 0), 2);
                    }
                } else {
                    // Different IDs -> Same department ke andar range sum
                    $minPos = min((int) $fromObj->position, (int) $toObj->position);
                    $maxPos = max((int) $fromObj->position, (int) $toObj->position);

                    $rangeDesigs = $allDesigs->filter(function ($d) use ($fromObj, $minPos, $maxPos) {
                        $p = (int) $d->position;
                        return $d->department_id == $fromObj->department_id
                            && $p >= $minPos
                            && $p <= $maxPos;
                    })->unique('position');

                    if (in_array($type, ['plot', 'both'])) {
                        $plotSum = round((float) $rangeDesigs->sum('plot_commission'), 2);
                    }
                    if (in_array($type, ['construction', 'both'])) {
                        $constSum = round((float) $rangeDesigs->sum('construction_commission'), 2);
                    }
                }
            }

            $formatted[] = [
                'member_id'        => $row['member_id'] ?? '',
                'designation_from' => $fromId,
                'designation_to'   => $toId,
                'discount_type'    => $type,
                'commission'       => [
                    'plot'         => $plotSum,
                    'construction' => $constSum,
                ],
            ];
        }

        return $formatted;
    }

    private function handleListing(Request $request, bool $todayOnly)
    {
        $context = $this->getGlobalContext();
        $baseQuery = $this->buildScopedQuery($request, $todayOnly);
        $totalData = (clone $baseQuery)->count();

        // Search Filter
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $baseQuery->where(function ($q) use ($search) {
                $q->where('token_no', 'LIKE', "%{$search}%")
                    ->orWhere('pb_no', 'LIKE', "%{$search}%")
                    ->orWhere('created_by', 'LIKE', "%{$search}%")
                    ->orWhere('status', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_code', 'LIKE', "%{$search}%")
                            ->orWhere('customer_id', 'LIKE', "%{$search}%");
                    });
            });
        }

        $totalFiltered = (clone $baseQuery)->count();

        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        if ($length != -1) {
            $baseQuery->offset($start)->limit($length);
        }

        $records = $baseQuery->orderBy('id', 'desc')->get();

        return response()->json([
            'draw'               => intval($request->input('draw', 0)),
            'recordsTotal'       => $totalData,
            'recordsFiltered'    => $totalFiltered,
            'data'               => $records,
            'permissions'        => $context->permissions ?? [],
            'is_god'             => $context->is_god ?? false,
            'is_member'          => $context->is_member ?? false,
            'profile_id'         => $context->profile_id ?? null,
            'logged_in_position' => $this->getLoggedInMemberPosition($context),
        ]);
    }

    // 1. Today's Declaration Forms
    public function index(Request $request)
    {
        return $this->handleListing($request, true);
    }

    // 2. All-Time Directory
    public function directory(Request $request)
    {
        return $this->handleListing($request, false);
    }

    // 3. Cascading Customers Dropdown (Company + Branch + Role Scoped)
    public function getCustomers(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = Customer::where('status', 'active');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->has('branch_id')) {
            $bId = $request->branch_id;
            if (empty($bId) || $bId === 'null' || $bId === 'HO') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $bId);
            }
        }

        // Member ko sirf wahi customers dikhenge jinke member_id ya team_head me uski member_id ho
        // Member ko khud ke + direct/indirect downline ke customers dikhenge
        if (!$context->is_god && $context->is_member) {
            $memId = (string) $context->profile_id;
            $downlineIds = [];
            $this->getAllDownlineIds($memId, $downlineIds);
            $allAllowedMembers = array_unique(array_merge([$memId], $downlineIds));

            $query->where(function ($q) use ($memId, $allAllowedMembers) {
                $q->whereIn('member_id', $allAllowedMembers)
                    ->orWhere('team_head', $memId)
                    ->orWhere('created_by', $memId);
            });
        }


        $customers = $query->orderBy('customer_name', 'asc')
            ->get(['id', 'customer_name', 'customer_id', 'customer_code', 'team_head', 'member_id']);

        return response()->json(['status' => 'success', 'data' => $customers]);
    }

    // 4. Customer ID (PK) se receipt_vouchers me Passbook No. check karna
    public function getCustomerPassbook($customerId)
    {
        $passbookNo = DB::table('receipt_vouchers')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('passbook_no')
            ->where('passbook_no', '!=', '')
            ->orderBy('id', 'desc')
            ->value('passbook_no');

        return response()->json([
            'status'      => 'success',
            'found'       => !empty($passbookNo),
            'passbook_no' => $passbookNo ?: null,
        ]);
    }

    // 5. Managing Directors (Super Admins) Dropdown
    public function getManagingDirectors()
    {
        $mds = DB::table('super_admins')
            ->select('id', 'full_name', 'ceo_id')
            ->orderBy('full_name', 'asc')
            ->get();

        return response()->json(['status' => 'success', 'data' => $mds]);
    }

    // 6. Store New Declaration Form
    public function store(Request $request)
    {
        if (!$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate([
            'company_id'      => 'required|integer',
            'customer_id'     => 'required|integer',
            'submission_date' => 'nullable|date',
            'rows'            => 'required',
        ]);

        $context = $this->getGlobalContext();
        $livePerms = self::getLiveActivePermissions(auth()->user());

        $hasDirect = $context->is_god
            || in_array('declaration_form_add_direct', $livePerms)
            || in_array('declaration_dir_add_direct', $livePerms);

        // Member hamesha pending submit karega; employee ko add_direct ho tabhi active
        $finalStatus = (!$context->is_member && $hasDirect) ? 'active' : 'pending';

        $rows = is_string($request->rows) ? json_decode($request->rows, true) : $request->rows;
        if (!is_array($rows) || empty($rows)) {
            return response()->json(['status' => 'error', 'message' => 'At least one declaration row is required.'], 422);
        }

        $branchId = ($request->branch_id === '' || $request->branch_id === 'null' || $request->branch_id === 'HO')
            ? null
            : $request->branch_id;

        DB::beginTransaction();
        try {
            $token = 'DELF-' . rand(1000, 9999);

            $form = DeclarationForm::create([
                'company_id'           => $request->company_id,
                'branch_id'            => $branchId,
                'customer_id'          => $request->customer_id,
                'pb_no'                => $request->pb_no ?: null,
                'managing_director_id' => $request->managing_director_id ?: null,
                'submission_date'      => $request->filled('submission_date') ? $request->submission_date : null,
                'declaration_form'     => [
                    'commissions'    => $this->formatCommissionRows($rows),
                    'cadre_discount' => [],
                    'site_visit'     => $request->filled('site_visit_member_id')
                        ? ['member_id' => $request->site_visit_member_id]
                        : null,
                ],
                'token_no'             => $token,
                'status'               => $finalStatus,
                'created_by'           => (string) ($context->profile_id ?? auth()->id()),
            ]);

            // Customer record me latest declaration_token link kar dein
            Customer::where('id', $request->customer_id)->update([
                'declaration_token' => $token,
            ]);

            DB::commit();

            $msg = $finalStatus === 'pending'
                ? "Declaration Form submitted for approval! Token: {$token}"
                : "Declaration Form saved successfully! Token: {$token}";

            return response()->json([
                'status'   => 'success',
                'message'  => $msg,
                'token_no' => $token,
                'data'     => $form,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 7. Show Single Declaration Form (For Edit & View)
    public function show($id)
    {
        $form = DeclarationForm::with([
            'company',
            'branch',
            'customer.teamHeadMember',
            'managingDirector',
        ])->findOrFail($id);

        $rows = $form->declaration_rows;
        $memberIds = collect($rows)->pluck('member_id')->filter()->unique()->toArray();
        $membersMap = Member::whereIn('member_id', $memberIds)->pluck('member_name', 'member_id')->toArray();

        $enrichedRows = array_map(function ($r) use ($membersMap) {
            $mId = $r['member_id'] ?? '';
            $r['member_name'] = $membersMap[$mId] ?? '';
            return $r;
        }, $rows);

        $siteVisitId = $form->structured_payload['site_visit']['member_id'] ?? '';
        $siteVisitName = $siteVisitId ? (Member::where('member_id', $siteVisitId)->value('member_name') ?? '') : '';

        $context = $this->getGlobalContext();

        return response()->json([
            'status'                 => 'success',
            'data'                   => $form,
            'rows'                   => $enrichedRows,
            'site_visit_member_id'   => $siteVisitId,
            'site_visit_member_name' => $siteVisitName,
            'logged_in_position'     => $this->getLoggedInMemberPosition($context),
        ]);
    }

    // 8. Update Declaration Form
    public function update(Request $request, $id)
    {
        if (!$this->checkPermission('edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to edit!'], 403);
        }

        $request->validate([
            'company_id'      => 'required|integer',
            'customer_id'     => 'required|integer',
            'submission_date' => 'nullable|date',
            'rows'            => 'required',
        ]);

        $form = DeclarationForm::findOrFail($id);
        $rows = is_string($request->rows) ? json_decode($request->rows, true) : $request->rows;

        if (!is_array($rows) || empty($rows)) {
            return response()->json(['status' => 'error', 'message' => 'At least one declaration row is required.'], 422);
        }

        $branchId = ($request->branch_id === '' || $request->branch_id === 'null' || $request->branch_id === 'HO')
            ? null
            : $request->branch_id;

        $existingPayload = $form->structured_payload;
        $existingPayload['commissions'] = $this->formatCommissionRows($rows);
        $existingPayload['site_visit'] = $request->filled('site_visit_member_id')
            ? ['member_id' => $request->site_visit_member_id]
            : null;

        $form->update([
            'company_id'           => $request->company_id,
            'branch_id'            => $branchId,
            'customer_id'          => $request->customer_id,
            'pb_no'                => $request->pb_no ?: null,
            'managing_director_id' => $request->managing_director_id ?: null,
            'submission_date'      => $request->filled('submission_date') ? $request->submission_date : null,
            'declaration_form'     => $existingPayload,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Declaration Form updated successfully!',
            'data'    => $form,
        ]);
    }

    // 9. Approve (Pending -> Active)
    public function approve($id)
    {
        if (!$this->checkPermission('appr')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to approve!'], 403);
        }

        $form = DeclarationForm::findOrFail($id);
        $form->update(['status' => 'active']);

        return response()->json(['status' => 'success', 'message' => 'Declaration Form Approved!']);
    }

    // 10. Reject (Pending -> Inactive)
    public function reject($id)
    {
        if (!$this->checkPermission('rej')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to reject!'], 403);
        }

        $form = DeclarationForm::findOrFail($id);
        $form->update(['status' => 'inactive']);

        return response()->json(['status' => 'success', 'message' => 'Declaration Form Rejected!']);
    }

    // 11. Soft Delete Single
    public function destroy($id)
    {
        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete!'], 403);
        }

        DeclarationForm::findOrFail($id)->delete();
        return response()->json(['status' => 'success', 'message' => 'Declaration Form deleted!']);
    }

    // 12. Bulk Soft Delete
    public function bulkDelete(Request $request)
    {
        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete!'], 403);
        }

        $request->validate(['ids' => 'required|array']);
        DeclarationForm::whereIn('id', $request->ids)->delete();

        return response()->json(['status' => 'success', 'message' => count($request->ids) . ' Declaration Forms deleted!']);
    }

    // 13. Admin-Only Permanent Bulk Delete
    public function forceBulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$context->is_god) {
            return response()->json(['status' => 'error', 'message' => 'Only Admin can permanently delete!'], 403);
        }

        $request->validate(['ids' => 'required|array']);
        DeclarationForm::withTrashed()->whereIn('id', $request->ids)->forceDelete();

        return response()->json(['status' => 'success', 'message' => count($request->ids) . ' Declaration Forms permanently deleted!']);
    }

    /**
     * Helper: Print & Blank PDF dono ke liye data prepare karna
     */
    private function preparePrintData($companyId, $branchId, $customerId, $form = null, $isBlank = false)
    {
        $company = \App\Models\Company::find($companyId ?: 1);
        $branch = $branchId ? \App\Models\Branch::find($branchId) : null;
        $customer = $customerId ? Customer::with('teamHeadMember')->find($customerId) : null;

        // Associate / Marketing / Sales department ke saare active designations (Pos <= 12)
        $designations = Designation::where('status', 'active')
            ->whereNotNull('position')
            ->where('position', '<=', 12)
            ->whereHas('department', function ($q) use ($companyId) {
                $q->where(function ($sub) {
                    $sub->where('department_name', 'LIKE', '%associate%')
                        ->orWhere('department_name', 'LIKE', '%marketing%')
                        ->orWhere('department_name', 'LIKE', '%sales%');
                });
                if ($companyId) {
                    $q->where(function ($subQ) use ($companyId) {
                        $subQ->whereNull('company_ids')
                            ->orWhereJsonContains('company_ids', 'all')
                            ->orWhereJsonContains('company_ids', (string) $companyId)
                            ->orWhereJsonContains('company_ids', (int) $companyId);
                    });
                }
            })
            ->orderBy('position', 'desc')
            ->get(['id', 'designation_name', 'position', 'plot_commission', 'construction_commission'])
            ->unique('designation_name')
            ->values();

        // Online mode ke liye har designation par assigned member map karna
        $rowsData = [];
        if (!$isBlank && $form) {
            $rawRows = $form->declaration_rows;
            $memberIds = collect($rawRows)->pluck('member_id')->filter()->unique()->toArray();
            $membersMap = Member::whereIn('member_id', $memberIds)->pluck('member_name', 'member_id')->toArray();

            $desigPosMap = Designation::pluck('position', 'id')->toArray();

            foreach ($designations as $desig) {
                $pos = (int) $desig->position;
                $plotMembers  = [];
                $constMembers = [];

                foreach ($rawRows as $r) {
                    $fromPos = isset($r['designation_from']) ? (int) ($desigPosMap[$r['designation_from']] ?? 0) : 0;
                    $toPos   = isset($r['designation_to']) ? (int) ($desigPosMap[$r['designation_to']] ?? 0) : 0;
                    if ($fromPos === 0 && $toPos === 0) continue;

                    $minP = min($fromPos, $toPos);
                    $maxP = max($fromPos, $toPos);

                    if ($pos >= $minP && $pos <= $maxP) {
                        $mId      = $r['member_id'] ?? '';
                        $mName    = $membersMap[$mId] ?? '';
                        $safeName = e($mName);
                        $safeId   = e($mId);
                        $label    = $mName
                            ? "<div style='line-height:1.25;'>{$safeName}<br><span style='font-size:10px;font-weight:500;'>({$safeId})</span></div>"
                            : "<div>{$safeId}</div>";
                        $cType = $r['discount_type'] ?? 'both';

                        if ($cType === 'plot' || $cType === 'both') {
                            $plotMembers[$mId] = $label;
                        }
                        if ($cType === 'construction' || $cType === 'both') {
                            $constMembers[$mId] = $label;
                        }
                    }
                }

                $rowsData[] = [
                    'designation_name' => $desig->designation_name,
                    'plot'             => !empty($plotMembers) ? implode('<br>', array_values($plotMembers)) : '',
                    'construction'     => !empty($constMembers) ? implode('<br>', array_values($constMembers)) : '',
                    'signature'        => '', // Hamesha blank (manual signature ke liye)
                ];
            }
        } else {
            // Blank Download Mode: Sirf Designations aayenge, baaki sab blank
            foreach ($designations as $desig) {
                $rowsData[] = [
                    'designation_name' => $desig->designation_name,
                    'plot'             => '',
                    'construction'     => '',
                    'signature'        => '',
                ];
            }
        }

        // Passbook No.
        $passbookNo = $form->pb_no ?? null;
        if (empty($passbookNo) && $customer) {
            $passbookNo = DB::table('receipt_vouchers')
                ->where('customer_id', $customer->id)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->orderBy('id', 'desc')
                ->value('passbook_no');
        }

        // Team Head Name (Single Line)
        $teamHeadText = '';
        if ($customer && $customer->teamHeadMember) {
            $teamHeadText = e($customer->teamHeadMember->member_name . ' (' . $customer->teamHeadMember->member_id . ')');
        } elseif ($customer && $customer->team_head) {
            $teamHeadText = e($customer->team_head);
        }

        // Managing Director Name (2 lines)
        $mdText = '';
        if ($form && $form->managingDirector) {
            $mdText = e($form->managingDirector->full_name)
                . ' (' . e($form->managingDirector->ceo_id) . ')';
        }

        // Site Visit Member: member_name (member_id)
        $siteVisitText = '';
        if (!$isBlank && $form) {
            $svId = $form->structured_payload['site_visit']['member_id'] ?? null;
            if (!empty($svId)) {
                $svMember = Member::where('member_id', $svId)->first();
                $siteVisitText = $svMember
                    ? $svMember->member_name . ' (' . $svMember->member_id . ')'
                    : $svId;
            }
        }

        return [
            'company'        => $company,
            'branch'         => $branch,
            'customer'       => $customer,
            'passbookNo'     => $passbookNo,
            'tokenNo'        => $form ? $form->token_no : ' ',
            'createdAt'      => $form && $form->created_at ? $form->created_at->format('d-m-Y h:i A') : now()->format('d-m-Y h:i A'),
            'submissionDate' => (!$isBlank && $form && !empty($form->submission_date))
                ? \Carbon\Carbon::parse($form->submission_date)->format('d-m-Y')
                : null,
            'rowsData'       => $rowsData,
            'teamHeadText'   => $isBlank ? '' : $teamHeadText,
            'mdText'         => $isBlank ? '' : $mdText,
            'isBlank'        => $isBlank,
            'siteVisitText'  => $isBlank ? '' : $siteVisitText,
        ];
    }

    // 14. Print Preview (Online Filled Form)
    public function printPreview(Request $request, $id)
    {
        $form = DeclarationForm::with(['company', 'branch', 'customer.teamHeadMember', 'managingDirector'])->findOrFail($id);
        $companyId = $form->company_id ?: ($form->customer->company_id ?? 1);
        $branchId  = $form->branch_id ?: ($form->customer->branch_id ?? null);

        $data = $this->preparePrintData($companyId, $branchId, $form->customer_id, $form, false);
        $data['isModalView'] = $request->boolean('modal');

        return view('admin.declaration_forms.print', $data);
    }

    // 15. Blank Declaration Form PDF Download (Fast Single-Page Browsershot)
    public function downloadBlankPdf(Request $request)
    {
        $companyId  = $request->company_id ?: 1;
        $branchId   = ($request->branch_id === '' || $request->branch_id === 'null' || $request->branch_id === 'HO') ? null : $request->branch_id;
        $customerId = $request->customer_id ?: null;

        $data = $this->preparePrintData($companyId, $branchId, $customerId, null, true);
        $data['isModalView'] = false;
        $data['isPdf']       = true;

        $cust       = $data['customer'];
        $safeName   = ($cust && !empty(trim((string) $cust->customer_name)))
            ? preg_replace('/[\/\\\\:*?"<>|]+/', '-', trim((string) $cust->customer_name))
            : '';
        $safeCustId = ($cust && !empty(trim((string) $cust->customer_id)))
            ? preg_replace('/[\/\\\\:*?"<>|]+/', '-', trim((string) $cust->customer_id))
            : '';
        $safePb     = !empty(trim((string) ($data['passbookNo'] ?? '')))
            ? preg_replace('/[\/\\\\:*?"<>|]+/', '-', trim((string) $data['passbookNo']))
            : '';

        $baseTitle = 'Declaration Form';
        if ($safeName !== '') {
            if ($safeCustId !== '') {
                $baseTitle .= " - {$safeName}({$safeCustId})";
                if ($safePb !== '') {
                    $baseTitle .= "-{$safePb}";
                }
            } else {
                $baseTitle .= " - {$safeName}";
            }
        }
        $fileName = $baseTitle . '.pdf';

        // 5-Minute Smart Cache
        $cacheDir = storage_path('app/temp_pdfs');
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
        $cacheKey  = 'decl_blank_' . md5("{$companyId}_{$branchId}_{$customerId}_" . count($data['rowsData']));
        $cachedPdf = $cacheDir . '/' . $cacheKey . '.pdf';

        if (file_exists($cachedPdf) && (time() - filemtime($cachedPdf)) < 300) {
            return response(file_get_contents($cachedPdf), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        }

        $html = view('admin.declaration_forms.print', $data)->render();

        // Scripts hatao taaki external CDN wait na ho
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);

        // Local company logo ko Base64 me embed karo
        if ($data['company'] && !empty($data['company']->company_logo)) {
            $logoFile = public_path($data['company']->company_logo);
            if (file_exists($logoFile)) {
                $mime    = mime_content_type($logoFile) ?: 'image/png';
                $b64Logo = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoFile));
                $escapedPath = preg_quote(ltrim($data['company']->company_logo, '/'), '/');
                $html = preg_replace('/src=["\'][^"\']*' . $escapedPath . '["\']/i', 'src="' . $b64Logo . '"', $html);
            }
        }

        // Bachi hui external http/https image URLs hatao
        $html = preg_replace('/src=["\']https?:\/\/[^"\']*["\']/i', 'src=""', $html);

        $tmpDir = '/tmp/chrome_pdf_' . uniqid();
        @mkdir($tmpDir, 0777, true);

        try {
            $pdf = \Spatie\Browsershot\Browsershot::html($html)
                ->setChromePath('/usr/bin/google-chrome')
                ->setEnvironmentOptions([
                    'HOME'            => $tmpDir,
                    'XDG_CONFIG_HOME' => $tmpDir,
                    'XDG_CACHE_HOME'  => $tmpDir,
                ])
                ->newHeadless()
                ->noSandbox()
                ->ignoreHttpsErrors()
                ->setOption('waitUntil', 'domcontentloaded')
                ->addChromiumArguments([
                    'disable-setuid-sandbox',
                    'disable-dev-shm-usage',
                    'disable-gpu',
                    'disable-crash-reporter',
                    'disable-extensions',
                    'disable-background-networking',
                    'disable-default-apps',
                    'disable-sync',
                    'disable-translate',
                    'disable-component-update',
                    'metrics-recording-only',
                    'mute-audio',
                    'no-default-browser-check',
                    'no-first-run',
                ])
                ->userDataDir($tmpDir)
                ->timeout(45)
                ->format('A4')
                ->margins(0, 0, 0, 0)
                ->showBackground()
                ->pdf();

            @file_put_contents($cachedPdf, $pdf);

            return response($pdf, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmpDir);
        }
    }
}
