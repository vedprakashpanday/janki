<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerAgreement;
use App\Models\Director;
use App\Models\Phase;
use App\Models\Project;
use App\Models\PropertyEmiPlan;
use App\Models\PropertyUnit;
use App\Models\ReceiptVoucher;
use App\Models\SuperAdmin;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Browsershot\Browsershot;
use Illuminate\Validation\Rule;

class CustomerAgreementApiController extends Controller
{
    // ========================================================
    // AUTH, RBAC & ACTOR HELPERS
    // ========================================================

    private function hasAgreementAdminPower($context = null): bool
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) {
            return false;
        }

        return (bool) (
            $context->is_god
            || $context->is_director
            || in_array($context->role_level, ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'], true)
            || $this->hasModuleAdminPower($context, 'cust_agree')
        );
    }

    private function canPerm($context, string $action): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAgreementAdminPower($context)) {
            return true;
        }

        $perms = $context->permissions ?? [];
        return in_array("cust_agree_{$action}", $perms, true);
    }

    /**
     * Controller.php me privileged employee is_god branch me chala jata hai,
     * isliye directly auth()->user() se exact member_id / ceo_id / director_id / users.id nikalte hain.
     */
    private function resolveCurrentActorId(): string
    {
        $user = auth()->user();
        if (!$user) {
            return 'SYS';
        }

        $table = $user->getTable();
        if (in_array($table, ['adm_regist', 'employees', 'members'], true)) {
            return (string) ($user->member_id ?: $user->id);
        }
        if ($table === 'super_admins') {
            return (string) ($user->ceo_id ?: $user->id);
        }
        if ($table === 'directors') {
            return (string) ($user->director_id ?: $user->id);
        }

        return (string) $user->id;
    }

    private function canSelectAllCompaniesForAgreement($context): bool
    {
        if (!$context) {
            return false;
        }

        if (!empty($context->is_director)) {
            return false;
        }


        $user = auth()->user();
        $table = $user ? $user->getTable() : '';
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];

        $isTopAdmin = ($user && in_array($user->email ?? '', $developerEmails, true))
            || $table === 'super_admins'
            || ($table === 'users' && in_array(strtolower($user->role ?? ''), ['admin', 'superadmin', 'ceo', 'super_admin'], true));

        if ($isTopAdmin || $context->can_select_all_companies) {
            return true;
        }



        return false;
    }

    private function resolveActorNamesMap(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map(fn($v) => trim((string) $v), $ids))));
        if (empty($cleanIds)) {
            return [];
        }

        $map = [];

        foreach (DB::table('adm_regist')->whereIn('member_id', $cleanIds)->pluck('full_name', 'member_id') as $k => $v) {
            $map[(string) $k] = $v;
        }
        foreach (DB::table('super_admins')->whereIn('ceo_id', $cleanIds)->pluck('full_name', 'ceo_id') as $k => $v) {
            $map[(string) $k] = $map[(string) $k] ?? $v;
        }
        foreach (DB::table('directors')->whereIn('director_id', $cleanIds)->pluck('full_name', 'director_id') as $k => $v) {
            $map[(string) $k] = $map[(string) $k] ?? $v;
        }
        foreach (DB::table('members')->whereIn('member_id', $cleanIds)->pluck('member_name', 'member_id') as $k => $v) {
            $map[(string) $k] = $map[(string) $k] ?? $v;
        }

        $numericIds = array_values(array_filter($cleanIds, fn($v) => ctype_digit($v)));
        if (!empty($numericIds)) {
            foreach (DB::table('users')->whereIn('id', $numericIds)->pluck('name', 'id') as $k => $v) {
                $map[(string) $k] = $map[(string) $k] ?? $v;
            }
            foreach (DB::table('adm_regist')->whereIn('id', $numericIds)->pluck('full_name', 'id') as $k => $v) {
                $map[(string) $k] = $map[(string) $k] ?? $v;
            }
        }

        return $map;
    }

    private function formatAuditEntry(?array $entry, array $nameMap): ?array
    {
        if (empty($entry) || empty($entry['member_id'])) {
            return null;
        }

        $id = (string) $entry['member_id'];
        $rawTs = $entry['datetimestamp'] ?? null;
        $formattedTs = '-';

        if (!empty($rawTs)) {
            try {
                $formattedTs = Carbon::parse($rawTs)->format('d/m/Y, H:i:s');
            } catch (\Throwable $e) {
                $formattedTs = (string) $rawTs;
            }
        }

        $name = $nameMap[$id] ?? $id;

        return [
            'member_id'     => $id,
            'name'          => $name,
            'display'       => $name !== $id ? "{$name} ({$id})" : $id,
            'datetimestamp' => $rawTs,
            'formatted_dt'  => $formattedTs,
        ];
    }

    private function authenticateFromTokenIfNeeded(Request $request): void
    {
        if (!auth()->check() && $request->filled('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token && $token->tokenable) {
                auth()->setUser($token->tokenable);
            }
        }
    }

    // ========================================================
    // 1. INIT CONTEXT & DROPDOWN APIs
    // ========================================================

    public function getInitContext()
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        $perms = $context->permissions ?? [];
        $canAllCompanies = $this->canSelectAllCompaniesForAgreement($context);

        $allowedIds = $this->getAllowedCompanyIds($context);
        $isMultiDir = (bool) ($context->is_director && count($allowedIds) > 1);

        $companiesQuery = Company::where('status', 'active')->orderBy('company_name');
        if ($context->is_director) {
            $companiesQuery->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
        } elseif (!$canAllCompanies) {
            $userCompanyId = auth()->user()->company_id ?? $context->company_id ?? 0;
            $companiesQuery->where('id', $userCompanyId);
        }
        $companies = $companiesQuery->get(['id', 'company_name', 'company_code', 'is_head']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'is_admin_power'           => $isAdminPower,
                'can_select_all_companies' => $canAllCompanies || $isMultiDir,
                'default_company_id'       => $isMultiDir ? null : (!empty($allowedIds) ? $allowedIds[0] : (auth()->user()->company_id ?? $context->company_id)),

                'default_branch_id'        => auth()->user()->branch_id ?? $context->branch_id,
                'actor_id'                 => $this->resolveCurrentActorId(),
                'companies'                => $companies,
                'permissions'              => [
                    'can_view'        => $isAdminPower || in_array('cust_agree_view', $perms, true),
                    'can_add_direct'  => $isAdminPower || in_array('cust_agree_add_direct', $perms, true),
                    'can_add_request' => in_array('cust_agree_add_request', $perms, true),
                    'can_edit'        => $isAdminPower || in_array('cust_agree_edit', $perms, true),
                    'can_delete'      => $isAdminPower || in_array('cust_agree_delete', $perms, true),
                    'can_print'       => $isAdminPower || in_array('cust_agree_print', $perms, true),
                    'can_appr'        => $isAdminPower || in_array('cust_agree_appr', $perms, true),
                    'can_rej'         => $isAdminPower || in_array('cust_agree_rej', $perms, true),
                ],
            ],
        ]);
    }

    public function getBranches(Request $request)
    {
        $companyId = $request->company_id;
        if (empty($companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }


        $company = Company::find($companyId);
        $search = trim((string) $request->q);

        $query = Branch::where('company_id', $companyId)
            ->where('branch_status', 'active');

        if ($search !== '') {
            $query->where('branch_name', 'LIKE', "%{$search}%");
        }

        $branches = $query->orderBy('branch_name')->get(['id', 'branch_name', 'branch_id']);

        $result = [];
        $hoLabel = 'Head Office (' . ($company ? $company->company_name : 'Company') . ')';

        if ($search === '' || stripos($hoLabel, $search) !== false) {
            $result[] = [
                'id'   => 'HO',
                'text' => $hoLabel,
            ];
        }

        foreach ($branches as $b) {
            $result[] = [
                'id'   => (string) $b->id,
                'text' => $b->branch_name,
            ];
        }

        return response()->json(['status' => 'success', 'data' => $result]);
    }

    public function getBoardMembers(Request $request)
    {
        $companyId = $request->company_id;
        if (empty($companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }


        $pivotRows = DB::table('company_director')
            ->where('company_id', $companyId)
            ->get();

        $pivotCeoIds = $pivotRows->pluck('ceo_id')->filter()->unique()->values()->toArray();
        $pivotDirIds = $pivotRows->pluck('director_id')->filter()->unique()->values()->toArray();

        $ceos = SuperAdmin::where('status', 'active')
            ->where(function ($q) use ($companyId, $pivotCeoIds) {
                $q->where('company_id', $companyId);
                if (!empty($pivotCeoIds)) {
                    $q->orWhereIn('id', $pivotCeoIds);
                }
            })
            ->orderBy('full_name')
            ->get(['id', 'ceo_id', 'full_name', 'designation']);

        $directors = Director::where('status', 'active')
            ->where(function ($q) use ($companyId, $pivotDirIds) {
                $q->where('company_id', $companyId);
                if (!empty($pivotDirIds)) {
                    $q->orWhereIn('id', $pivotDirIds);
                }
            })
            ->orderBy('full_name')
            ->get(['id', 'director_id', 'full_name', 'designation']);

        $list = [];
        foreach ($ceos as $c) {
            $list[] = [
                'id'   => 'ceo:' . $c->ceo_id,
                'text' => "{$c->full_name} ({$c->ceo_id})",
                'type' => 'ceo',
                'code' => $c->ceo_id,
            ];
        }
        foreach ($directors as $d) {
            $list[] = [
                'id'   => 'director:' . $d->director_id,
                'text' => "{$d->full_name} ({$d->director_id})",
                'type' => 'director',
                'code' => $d->director_id,
            ];
        }

        return response()->json(['status' => 'success', 'data' => $list]);
    }

    public function getCustomers(Request $request)
    {
        $companyId = $request->company_id;
        $branchId  = $request->branch_id;
        $search    = trim((string) $request->q);

        if (empty($companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }


        $query = Customer::where('status', 'active')
            ->where('company_id', $companyId);

        if ($branchId === '' || $branchId === null || $branchId === 'HO' || $branchId === 'null') {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_id', 'LIKE', "%{$search}%")
                    ->orWhere('customer_code', 'LIKE', "%{$search}%")
                    ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
            });
        }

        $customers = $query->orderBy('customer_name')
            ->limit(30)
            ->get(['id', 'customer_name', 'customer_id']);

        $data = $customers->map(function ($c) {
            return [
                'id'   => $c->id,
                'text' => "{$c->customer_name} ({$c->customer_id})",
            ];
        });

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function getCustomerBookings(Request $request)
    {
        $companyId  = $request->company_id;
        $branchId   = $request->branch_id;
        $customerId = $request->customer_id;

        if (empty($companyId) || empty($customerId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'success', 'data' => []]);
        }


        $query = Booking::with(['project:id,project_name,project_code', 'phase:id,phase_name'])
            ->where('company_id', $companyId)
            ->where('customer_id', $customerId)
            ->where('status', '!=', 'cancelled');

        if ($branchId === '' || $branchId === null || $branchId === 'HO' || $branchId === 'null') {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchId);
        }

        $bookings = $query->orderBy('id', 'desc')->get();

        $data = $bookings->map(function ($b) {
            $pb = $b->passbook_no !== null && $b->passbook_no !== '' ? $b->passbook_no : 'N/A';
            return [
                'id'             => $b->id,
                'passbook_no'    => $b->passbook_no,
                'booking_number' => $b->booking_number,
                'project_id'     => $b->project_id,
                'phase_id'       => $b->phase_id,
                'text'           => "{$pb} ({$b->booking_number})",
            ];
        });

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function getNextAgreementNo(Request $request)
    {
        $companyId     = $request->company_id;
        $bookingId     = $request->booking_id;
        $agreementDate = $request->agreement_date ?: now()->toDateString();

        $company = $companyId ? Company::find($companyId) : null;
        $booking = $bookingId ? Booking::with(['project', 'phase'])->find($bookingId) : null;

        $compCode = $company ? strtoupper(trim($company->company_code)) : 'COMP';
        $projCode = ($booking && $booking->project && !empty($booking->project->project_code))
            ? strtoupper(trim($booking->project->project_code))
            : 'PRJ';

        $phaseDigit = '1';
        if ($booking && $booking->phase && !empty($booking->phase->phase_name)) {
            if (preg_match('/(\d+)/', $booking->phase->phase_name, $m)) {
                $phaseDigit = $m[1];
            }
        }

        $year = Carbon::parse($agreementDate)->format('Y');

        $maxSeries = (int) (CustomerAgreement::withoutGlobalScope('tenant_company_scope')->max('series_no') ?? 0);

        $nextSeries = $maxSeries + 1;

        $agreementNo = "{$compCode}/{$projCode}/{$nextSeries}/P-{$phaseDigit}/{$year}";

        return response()->json([
            'status'       => 'success',
            'series_no'    => $nextSeries,
            'agreement_no' => $agreementNo,
        ]);
    }

    // ========================================================
    // 2. LISTING (DESKTOP DATATABLES + MOBILE CARDS)
    // ========================================================

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        if (!$isAdminPower && !$this->canPerm($context, 'view') && !$this->canPerm($context, 'add_direct') && !$this->canPerm($context, 'add_request')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $actorId = $this->resolveCurrentActorId();

        $query = CustomerAgreement::with([
            'company:id,company_name,company_code',
            'branch:id,branch_name',
            'project:id,project_name,project_code',
            'phase:id,phase_name',
            'customer:id,customer_name,customer_id,customer_mobile',
            'booking:id,booking_number,passbook_no,temp_plot,total_area,net_payable',
            'booking.bookingUnits.propertyUnit:id,unit_number',
        ]);

        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        // Admin / CEO / Director / Privileged -> sabka dikhega; Normal employee -> sirf apna created_by
        if (!$isAdminPower) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }

        // Optional filters
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $totalData = (clone $query)->count();

        $rawSearch = is_array($request->input('search'))
            ? $request->input('search.value')
            : $request->input('mobile_search');
        $search = trim((string) $rawSearch);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('agreement_no', 'LIKE', "%{$search}%")
                    ->orWhere('passbook_no', 'LIKE', "%{$search}%")
                    ->orWhere('khata_no', 'LIKE', "%{$search}%")
                    ->orWhere('khesra_no', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_id', 'LIKE', "%{$search}%")
                            ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('booking', function ($bq) use ($search) {
                        $bq->where('booking_number', 'LIKE', "%{$search}%");
                    });
                if (stripos('agreement', $search) !== false) {
                    $q->orWhereNotNull('id');
                }
            });
        }

        $totalFiltered = (clone $query)->count();
        $query->orderBy('id', 'desc');

        // Mobile pagination
        if ($request->input('is_mobile') === 'true') {
            $page  = max(1, (int) $request->input('page', 1));
            $limit = max(1, min(50, (int) $request->input('limit', 10)));
            $rows  = $query->offset(($page - 1) * $limit)->limit($limit + 1)->get();

            $hasMore = $rows->count() > $limit;
            if ($hasMore) {
                $rows->pop();
            }

            return response()->json([
                'status'   => 'success',
                'data'     => $this->transformListingRows($rows),
                'has_more' => $hasMore,
                'total'    => $totalFiltered,
            ]);
        }

        // Desktop DataTables pagination
        $start  = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        if ($length !== -1) {
            $query->offset($start)->limit($length);
        }

        $rows = $query->get();

        return response()->json([
            'draw'            => intval($request->input('draw', 0)),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data'            => $this->transformListingRows($rows),
        ]);
    }

    private function transformListingRows($rows): array
    {
        $allActorIds = [];
        foreach ($rows as $r) {
            if (is_array($r->created_by) && !empty($r->created_by['member_id'])) {
                $allActorIds[] = $r->created_by['member_id'];
            }
            if (is_array($r->printed_by)) {
                foreach ($r->printed_by as $p) {
                    if (is_array($p) && !empty($p['member_id'])) {
                        $allActorIds[] = $p['member_id'];
                    }
                }
            }
        }

        $nameMap = $this->resolveActorNamesMap($allActorIds);
        $result  = [];

        foreach ($rows as $r) {
            $plotNumbers = [];
            if ($r->booking && $r->booking->bookingUnits && $r->booking->bookingUnits->isNotEmpty()) {
                foreach ($r->booking->bookingUnits as $bu) {
                    if ($bu->propertyUnit && $bu->propertyUnit->unit_number !== '') {
                        $plotNumbers[] = $bu->propertyUnit->unit_number;
                    }
                }
            } elseif ($r->booking && !empty($r->booking->temp_plot) && !in_array((string) $r->booking->temp_plot, ['0', '00'], true)) {
                $plotNumbers[] = $r->booking->temp_plot;
            }

            $createdAudit = $this->formatAuditEntry(is_array($r->created_by) ? $r->created_by : null, $nameMap);

            $printHistory = [];
            if (is_array($r->printed_by)) {
                foreach ($r->printed_by as $pEntry) {
                    if (is_array($pEntry)) {
                        $formatted = $this->formatAuditEntry($pEntry, $nameMap);
                        if ($formatted) {
                            $printHistory[] = $formatted;
                        }
                    }
                }
            }
            // Latest print upar dikhe modal me
            $printHistory = array_reverse($printHistory);

            $result[] = [
                'id'                       => $r->id,
                'agreement_no'             => $r->agreement_no,
                'agreement_date'           => $r->agreement_date ? Carbon::parse($r->agreement_date)->format('d/m/Y') : '-',
                'agreement_date_raw'       => $r->agreement_date ? Carbon::parse($r->agreement_date)->format('Y-m-d') : '',
                'company_name'             => $r->company->company_name ?? '-',
                'company_code'             => $r->company->company_code ?? '-',
                'branch_name'              => $r->branch ? $r->branch->branch_name : 'Head Office',
                'customer_name'            => $r->customer->customer_name ?? '-',
                'customer_id_code'         => $r->customer->customer_id ?? '-',
                'customer_mobile'          => $r->customer->customer_mobile ?? '-',
                'passbook_no'              => $r->passbook_no ?: ($r->booking->passbook_no ?? '-'),
                'booking_number'           => $r->booking->booking_number ?? '-',
                'plot_numbers'             => !empty($plotNumbers) ? implode(', ', $plotNumbers) : '-',
                'khata_no'                 => $r->khata_no ?? '-',
                'khesra_no'                => $r->khesra_no ?? '-',
                'status'                   => $r->status,
                'created_audit'            => $createdAudit,
                'print_history'            => $printHistory,
                'print_count'              => count($printHistory),
                'latest_print_audit'       => $printHistory[0] ?? null,
            ];
        }

        return $result;
    }

    // ========================================================
    // 3. PREVIEW, SHOW, STORE, UPDATE
    // ========================================================

    public function previewData(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'agreement_no'   => 'required|string|max:150',
            'edit_id'        => 'nullable|integer',
            'agreement_date' => 'required|date',
            'company_id'     => 'required|exists:companies,id',
            'branch_id'      => 'nullable',
            'signatories'    => 'required|array|min:1',
            'customer_id'    => 'required|exists:customers,id',
            'booking_id'     => 'required|exists:bookings,id',
            'khata_no'       => 'required|string|max:150',
            'khesra_no'      => 'required|string|max:150',
        ]);

        if ($context->is_director && !$this->isCompanyAllowed($context, $request->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }


        $docData     = $this->buildAgreementDocumentData($validated);
        $rendered    = $this->renderAgreementHtml($docData, (int) $validated['company_id']);
        $defaultHtml = $rendered['html'];
        $finalHtml   = $defaultHtml;
        $hasCustom   = false;

        if (!empty($validated['edit_id'])) {
            $existing = CustomerAgreement::find((int) $validated['edit_id']);
            if ($existing && !empty($existing->custom_html)) {
                $oldDocData = $this->buildAgreementDocumentData([
                    'id'             => $existing->id,
                    'agreement_no'   => $existing->agreement_no,
                    'agreement_date' => Carbon::parse($existing->agreement_date)->format('Y-m-d'),
                    'company_id'     => $existing->company_id,
                    'branch_id'      => $existing->branch_id === null ? 'HO' : (string) $existing->branch_id,
                    'signatories'    => $this->normalizeSignatoryValues($existing->signatories ?? []),
                    'customer_id'    => $existing->customer_id,
                    'booking_id'     => $existing->booking_id,
                    'khata_no'       => $existing->khata_no,
                    'khesra_no'      => $existing->khesra_no,
                ], false);

                $oldFields = $this->extractAgreementFieldMap($oldDocData);
                $newFields = $this->extractAgreementFieldMap($docData);

                $changedFields = [];
                foreach ($newFields as $k => $v) {
                    if (!isset($oldFields[$k]) || $oldFields[$k]['value'] !== $v['value']) {
                        $changedFields[$k] = $v;
                    }
                }

                $companyChanged = ((int) $existing->company_id !== (int) $validated['company_id']);

                $finalHtml = (!empty($changedFields) || $companyChanged)
                    ? $this->syncDynamicFieldsIntoCustomHtml(
                        $existing->custom_html,
                        $changedFields,
                        $companyChanged ? ($docData['watermark_logo'] ?? null) : null,
                        'data-ag-field'
                    )
                    : $existing->custom_html;

                $hasCustom = true;
            }
        }

        return response()->json([
            'status'                  => 'success',
            'data'                    => $docData,
            'html'                    => $finalHtml,
            'default_html'            => $defaultHtml,
            'has_custom_html'         => $hasCustom,
            'used_finalized_template' => $rendered['used_finalized_template'],
            'system_default_html'     => view('admin.customer_agreements._document_pages', ['doc' => $docData])->render(),
        ]);
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $agreement = CustomerAgreement::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $agreement->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        $actorId = $this->resolveCurrentActorId();

        if (!$isAdminPower && (($agreement->created_by['member_id'] ?? '') !== $actorId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $payload = [
            'id'             => $agreement->id,
            'agreement_no'   => $agreement->agreement_no,
            'series_no'      => $agreement->series_no,
            'agreement_date' => Carbon::parse($agreement->agreement_date)->format('Y-m-d'),
            'company_id'     => $agreement->company_id,
            'branch_id'      => $agreement->branch_id === null ? 'HO' : (string) $agreement->branch_id,
            'signatories'    => $this->normalizeSignatoryValues($agreement->signatories ?? []),
            'customer_id'    => $agreement->customer_id,
            'booking_id'     => $agreement->booking_id,
            'khata_no'       => $agreement->khata_no,
            'khesra_no'      => $agreement->khesra_no,
            'status'         => $agreement->status,
        ];

        $docData = $this->buildAgreementDocumentData($payload);
        $rendered = $this->renderAgreementHtml($docData, (int) $agreement->company_id);
        $defaultHtml = $rendered['html'];
        $hasCustomHtml = !empty($agreement->custom_html);
        $html = $hasCustomHtml ? $agreement->custom_html : $defaultHtml;

        return response()->json([
            'status'                  => 'success',
            'record'                  => $payload,
            'document'                => $docData,
            'html'                    => $html,
            'default_html'            => $defaultHtml,
            'has_custom_html'         => $hasCustomHtml,
            'used_finalized_template' => $rendered['used_finalized_template'],
            'system_default_html'     => view('admin.customer_agreements._document_pages', ['doc' => $docData])->render(),
        ]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        $canDirect    = $isAdminPower || $this->canPerm($context, 'add_direct');
        $canRequest   = $this->canPerm($context, 'add_request');

        if (!$canDirect && !$canRequest) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to create an agreement.'], 403);
        }

        $request->validate([
            'agreement_no'   => [
                'required',
                'string',
                'max:150',
                Rule::unique('customer_agreements', 'agreement_no')->whereNull('deleted_at'),
            ],
            'agreement_date' => 'required|date',
            'company_id'     => 'required|exists:companies,id',
            'branch_id'      => 'nullable',
            'signatories'    => 'required|array|min:1',
            'customer_id'    => 'required|exists:customers,id',
            'booking_id'     => 'required|exists:bookings,id',
            'khata_no'       => 'required|string|max:150',
            'khesra_no'      => 'required|string|max:150',
            'custom_html'    => 'nullable|string',
        ]);

        $saveMode = $request->input('save_mode', $canDirect ? 'direct' : 'request');
        $finalStatus = ($saveMode === 'direct' && $canDirect) ? 'active' : 'pending';

        $branchIdRaw = $request->branch_id;
        $branchId = ($branchIdRaw === '' || $branchIdRaw === null || $branchIdRaw === 'HO' || $branchIdRaw === 'null')
            ? null
            : (int) $branchIdRaw;

        $booking = Booking::findOrFail($request->booking_id);
        $actorId = $this->resolveCurrentActorId();
        $seriesNo = $this->extractSeriesNumber($request->agreement_no);

        $parsedSignatories = $this->parseSignatoriesForStorage($request->signatories);

        DB::beginTransaction();
        try {
            $agreement = CustomerAgreement::create([
                'agreement_no'   => trim($request->agreement_no),
                'series_no'      => $seriesNo,
                'agreement_date' => $request->agreement_date,
                'company_id'     => (int) $request->company_id,
                'branch_id'      => $branchId,
                'project_id'     => $booking->project_id,
                'phase_id'       => $booking->phase_id,
                'signatories'    => $parsedSignatories,
                'customer_id'    => (int) $request->customer_id,
                'booking_id'     => (int) $request->booking_id,
                'passbook_no'    => $booking->passbook_no ? (string) $booking->passbook_no : null,
                'khata_no'       => trim($request->khata_no),
                'khesra_no'      => trim($request->khesra_no),
                'custom_html'    => $this->sanitizeAgreementHtml($request->input('custom_html')),
                'status'         => $finalStatus,
                'created_by'     => [
                    'datetimestamp' => now()->format('Y-m-d H:i:s'),
                    'member_id'     => $actorId,
                ],
                'printed_by'     => [],
                'approved_by'    => $finalStatus === 'active' ? $actorId : null,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $finalStatus === 'active'
                    ? 'Customer Agreement Saved Successfully!'
                    : 'Customer Agreement Request Submitted for Approval!',
                'data'    => $agreement,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $agreement = CustomerAgreement::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $agreement->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        $actorId = $this->resolveCurrentActorId();

        if (!$isAdminPower && (($agreement->created_by['member_id'] ?? '') !== $actorId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $request->validate([
            'agreement_no'   => [
                'required',
                'string',
                'max:150',
                Rule::unique('customer_agreements', 'agreement_no')->whereNull('deleted_at')->ignore($id),
            ],
            'agreement_date' => 'required|date',
            'company_id'     => 'required|exists:companies,id',
            'branch_id'      => 'nullable',
            'signatories'    => 'required|array|min:1',
            'customer_id'    => 'required|exists:customers,id',
            'booking_id'     => 'required|exists:bookings,id',
            'khata_no'       => 'required|string|max:150',
            'khesra_no'      => 'required|string|max:150',
            'custom_html'    => 'nullable|string',
        ]);

        $branchIdRaw = $request->branch_id;
        $branchId = ($branchIdRaw === '' || $branchIdRaw === null || $branchIdRaw === 'HO' || $branchIdRaw === 'null')
            ? null
            : (int) $branchIdRaw;

        $booking = Booking::findOrFail($request->booking_id);
        $seriesNo = $this->extractSeriesNumber($request->agreement_no, (int) $agreement->series_no);

        $agreement->update([
            'agreement_no'   => trim($request->agreement_no),
            'series_no'      => $seriesNo,
            'agreement_date' => $request->agreement_date,
            'company_id'     => (int) $request->company_id,
            'branch_id'      => $branchId,
            'project_id'     => $booking->project_id,
            'phase_id'       => $booking->phase_id,
            'signatories'    => $this->parseSignatoriesForStorage($request->signatories),
            'customer_id'    => (int) $request->customer_id,
            'booking_id'     => (int) $request->booking_id,
            'passbook_no'    => $booking->passbook_no ? (string) $booking->passbook_no : null,
            'khata_no'       => trim($request->khata_no),
            'khesra_no'      => trim($request->khesra_no),
            'custom_html'    => $request->exists('custom_html')
                ? $this->sanitizeAgreementHtml($request->input('custom_html'))
                : $agreement->custom_html,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Customer Agreement Updated Successfully!',
            'data'    => $agreement,
        ]);
    }

    // ========================================================
    // 4. APPROVE, REJECT, SOFT DELETE, PERMANENT DELETE
    // ========================================================

    public function approve($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'appr')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $agreement = CustomerAgreement::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $agreement->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $agreement->update([
            'status'      => 'active',
            'approved_by' => $this->resolveCurrentActorId(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Agreement Approved Successfully!']);
    }

    public function reject($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'rej')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $agreement = CustomerAgreement::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $agreement->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $agreement->update([
            'status' => 'inactive',
        ]);

        return response()->json(['status' => 'success', 'message' => 'Agreement Rejected!']);
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $agreement = CustomerAgreement::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $agreement->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $actorId = $this->resolveCurrentActorId();

        if (!$this->hasAgreementAdminPower($context) && (($agreement->created_by['member_id'] ?? '') !== $actorId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $agreement->deleted_by = $actorId;
        $agreement->save();
        $agreement->delete();

        return response()->json(['status' => 'success', 'message' => 'Agreement Deleted Successfully!']);
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1']);
        $actorId = $this->resolveCurrentActorId();

        $query = CustomerAgreement::whereIn('id', $request->ids);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$this->hasAgreementAdminPower($context)) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }

        $rows = $query->get();
        foreach ($rows as $row) {
            $row->deleted_by = $actorId;
            $row->save();
            $row->delete();
        }

        return response()->json(['status' => 'success', 'message' => count($rows) . ' Agreement(s) Deleted Successfully!']);
    }

    public function bulkForceDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAgreementAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete agreements.'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1']);
        $delQuery = CustomerAgreement::withTrashed()->whereIn('id', $request->ids);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $delQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $count = $delQuery->forceDelete();



        return response()->json(['status' => 'success', 'message' => "{$count} Agreement(s) Permanently Deleted!"]);
    }

    // ========================================================
    // 5. SPATIE BROWSERSHOT PDF PRINT (SINGLE & BULK)
    // ========================================================

    public function printPdf(Request $request, $id)
    {
        $this->authenticateFromTokenIfNeeded($request);
        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized Access.');
        }

        if (!$this->canPerm($context, 'print')) {
            abort(403, 'Unauthorized! You do not have print permission.');
        }

        $agreement = CustomerAgreement::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $agreement->company_id)) {
            abort(403, 'Unauthorized Company Scope.');
        }

        $actorId = $this->resolveCurrentActorId();

        if (!$this->hasAgreementAdminPower($context) && (($agreement->created_by['member_id'] ?? '') !== $actorId)) {
            abort(403, 'Unauthorized Document Access.');
        }

        // Log print history into printed_by JSON array
        $this->recordPrintAudit($agreement, $actorId);

        $docData = $this->buildAgreementDocumentDataFromModel($agreement, true);
        $documents = [$docData];

        if ($request->boolean('html')) {
            return view('admin.customer_agreements.print', compact('documents'));
        }

        $html = view('admin.customer_agreements.print', compact('documents'))->render();
        $pdfBinary = $this->renderHtmlToPdfWithBrowsershot($html);

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $agreement->agreement_no ?: ('Agreement_' . $agreement->id));

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeName . '.pdf"',
        ]);
    }

    public function printBulkPdf(Request $request)
    {
        $this->authenticateFromTokenIfNeeded($request);
        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized Access.');
        }

        if (!$this->canPerm($context, 'print')) {
            abort(403, 'Unauthorized! You do not have print permission.');
        }

        $rawIds = $request->input('ids', '');
        $ids = is_array($rawIds) ? $rawIds : array_filter(explode(',', (string) $rawIds));
        if (empty($ids)) {
            abort(400, 'No agreements selected for printing.');
        }

        $actorId = $this->resolveCurrentActorId();
        $query = CustomerAgreement::whereIn('id', $ids);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$this->hasAgreementAdminPower($context)) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }

        $agreements = $query->orderBy('id', 'asc')->get();
        if ($agreements->isEmpty()) {
            abort(404, 'No accessible agreements found.');
        }

        $documents = [];
        foreach ($agreements as $ag) {
            $this->recordPrintAudit($ag, $actorId);
            $documents[] = $this->buildAgreementDocumentDataFromModel($ag, true);
        }

        if ($request->boolean('html')) {
            return view('admin.customer_agreements.print', compact('documents'));
        }

        $html = view('admin.customer_agreements.print', compact('documents'))->render();
        $pdfBinary = $this->renderHtmlToPdfWithBrowsershot($html);

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Customer_Agreements_Bulk_' . date('Ymd_His') . '.pdf"',
        ]);
    }

    private function recordPrintAudit(CustomerAgreement $agreement, string $actorId): void
    {
        $history = is_array($agreement->printed_by) ? $agreement->printed_by : [];
        $history[] = [
            'datetimestamp' => now()->format('Y-m-d H:i:s'),
            'member_id'     => $actorId,
        ];
        $agreement->printed_by = $history;
        $agreement->save();
    }

    private function renderHtmlToPdfWithBrowsershot(string $html): string
    {
        $runDir   = storage_path('app/browsershot-chrome/' . uniqid('run_', true));
        $crashDir = $runDir . '/crashes';

        if (!is_dir($crashDir)) {
            mkdir($crashDir, 0775, true);
        }

        // PHP-FPM (www-data) ke liye writable HOME aur XDG directories set karein
        putenv("HOME={$runDir}");
        putenv("XDG_CONFIG_HOME={$runDir}");
        putenv("XDG_CACHE_HOME={$runDir}");

        try {
            $shot = Browsershot::html($html)
                ->format('A4')
                ->margins(0, 0, 0, 0)
                ->showBackground()
                ->emulateMedia('print')
                ->waitUntilNetworkIdle()
                ->timeout(120)
                ->noSandbox()
                ->addChromiumArguments([
                    'disable-setuid-sandbox',
                    'disable-dev-shm-usage',
                    'disable-gpu',
                    'disable-crash-reporter',
                    'no-crash-upload',
                    'user-data-dir'   => $runDir,
                    'crash-dumps-dir' => $crashDir,
                ]);

            foreach (['/usr/bin/google-chrome', '/usr/bin/google-chrome-stable', '/usr/bin/chromium', '/usr/bin/chromium-browser'] as $chromeBin) {
                if (file_exists($chromeBin)) {
                    $shot->setChromePath($chromeBin);
                    break;
                }
            }

            return $shot->pdf();
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($runDir);
        }
    }

    // ========================================================
    // 6. UNIFIED 5-PAGE DOCUMENT DATA BUILDER
    // ========================================================

    private function buildAgreementDocumentDataFromModel(CustomerAgreement $agreement, bool $forPdf = false): array
    {
        $docData = $this->buildAgreementDocumentData([
            'id'             => $agreement->id,
            'agreement_no'   => $agreement->agreement_no,
            'agreement_date' => Carbon::parse($agreement->agreement_date)->format('Y-m-d'),
            'company_id'     => $agreement->company_id,
            'branch_id'      => $agreement->branch_id === null ? 'HO' : (string) $agreement->branch_id,
            'signatories'    => $this->normalizeSignatoryValues($agreement->signatories ?? []),
            'customer_id'    => $agreement->customer_id,
            'booking_id'     => $agreement->booking_id,
            'khata_no'       => $agreement->khata_no,
            'khesra_no'      => $agreement->khesra_no,
        ], $forPdf);

        if (!empty($agreement->custom_html)) {
            $customHtml = $this->sanitizeAgreementHtml($agreement->custom_html);

            // Browsershot PDF me watermark logo asset URL ko base64 data URI me convert karein
            if ($forPdf && !empty($docData['watermark_logo'])) {
                $company = Company::find($agreement->company_id);
                if ($company && !empty($company->company_logo)) {
                    $assetUrl = asset($company->company_logo);
                    $customHtml = str_replace($assetUrl, $docData['watermark_logo'], $customHtml);
                }
            }

            $docData['custom_html'] = $customHtml;
        } else {
            $rendered = $this->renderAgreementHtml($docData, (int) $agreement->company_id);
            if ($rendered['used_finalized_template']) {
                $docData['custom_html'] = $rendered['html'];
            }
        }

        return $docData;
    }

    public function finalizeTemplate(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || (!$this->hasAgreementAdminPower($context) && !$this->canPerm($context, 'edit') && !$this->canPerm($context, 'add_direct'))) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate([
            'template_html' => 'required|string',
            'scope'         => 'required|in:global,company',
            'company_id'    => 'nullable|integer|exists:companies,id',
        ]);

        $cleanHtml = $this->sanitizeAgreementHtml($request->input('template_html'));
        if (empty($cleanHtml)) {
            return response()->json(['status' => 'error', 'message' => 'Template HTML cannot be empty.'], 422);
        }

        $targetCompanyId = ($request->input('scope') === 'company' && $request->filled('company_id'))
            ? (int) $request->input('company_id')
            : null;

        if ($context->is_director && ($targetCompanyId === null || !$this->isCompanyAllowed($context, $targetCompanyId))) {
            return response()->json(['status' => 'error', 'message' => 'Directors can only finalize templates for their assigned companies.'], 403);
        }


        DB::beginTransaction();
        try {
            $deactivateQuery = DB::table('customer_agreement_templates')->where('is_active', 1);
            if ($targetCompanyId === null) {
                $deactivateQuery->whereNull('company_id');
            } else {
                $deactivateQuery->where('company_id', $targetCompanyId);
            }
            $deactivateQuery->update(['is_active' => 0, 'updated_at' => now()]);

            DB::table('customer_agreement_templates')->insert([
                'company_id'    => $targetCompanyId,
                'template_html' => $cleanHtml,
                'is_active'     => 1,
                'finalized_by'  => json_encode([
                    'datetimestamp' => now()->format('Y-m-d H:i:s'),
                    'member_id'     => $this->resolveCurrentActorId(),
                ]),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            DB::commit();

            $scopeMsg = $targetCompanyId === null
                ? 'Master Template finalized for ALL companies! Ab aage ke sabhi agreements isi layout me generate honge.'
                : 'Master Template finalized for this company! Ab is company ke aage ke sabhi agreements isi layout me generate honge.';

            return response()->json([
                'status'  => 'success',
                'message' => $scopeMsg,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function resetFinalizedTemplate(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAgreementAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can reset the master template.'], 403);
        }

        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;

        $q = DB::table('customer_agreement_templates')->where('is_active', 1);
        if ($companyId) {
            $q->where(function ($sub) use ($companyId) {
                $sub->where('company_id', $companyId)->orWhereNull('company_id');
            });
        }
        $q->update(['is_active' => 0, 'updated_at' => now()]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Finalized Master Template cleared. System default template restored.',
        ]);
    }

    private function renderAgreementHtml(array $docData, int $companyId): array
    {
        $activeTemplate = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('customer_agreement_templates')) {
            $activeTemplate = DB::table('customer_agreement_templates')
                ->where('is_active', 1)
                ->where(function ($q) use ($companyId) {
                    $q->where('company_id', $companyId)->orWhereNull('company_id');
                })
                ->orderByRaw('CASE WHEN company_id = ? THEN 0 ELSE 1 END ASC', [$companyId])
                ->orderBy('id', 'desc')
                ->first();
        }

        if (!$activeTemplate || empty($activeTemplate->template_html)) {
            return [
                'html'                    => view('admin.customer_agreements._document_pages', ['doc' => $docData])->render(),
                'used_finalized_template' => false,
            ];
        }

        $comp   = $docData['company'] ?? [];
        $sigs   = $docData['signatories'] ?? [];
        $cust   = $docData['customer'] ?? [];
        $prop   = $docData['property'] ?? [];
        $pay    = $docData['payments'] ?? [];
        $bounds = $prop['boundaries'] ?? ['north' => 'N/A', 'south' => 'N/A', 'east' => 'N/A', 'west' => 'N/A'];

        // Dynamic Signatories HTML
        if (!empty($sigs)) {
            $sigLines = [];
            foreach ($sigs as $sig) {
                $ageText = !empty($sig['age']) ? e($sig['age']) : '___';
                $gLabel = $sig['guardian_label'] ?? 'S/O';
                $gName  = $sig['guardian_name'] ?? ($sig['father_name'] ?? '');
                $sigLines[] = '<strong>' . e($sig['full_name'] ?? '') . '</strong>, <strong>' . e($gLabel) . '.-</strong> '
                    . e($gName) . ' aged about <strong>' . $ageText
                    . '</strong> years, occupation <strong>Branch Address: -</strong> '
                    . e($sig['branch_address'] ?? '') . ', <strong>Mob. No.-</strong> '
                    . e($sig['contact_no'] ?? '') . ', <strong>Email Id-</strong> '
                    . e($sig['email'] ?? '') . '.';
            }
            $sigsHtml = implode('<br>', $sigLines);
        } else {
            $sigsHtml = '________________________________________________';
        }

        // Dynamic Payments Breakdown Clause HTML
        $paymentsClauseHtml = '';
        if (!empty($pay['has_payments'])) {
            $paymentsClauseHtml = 'and such payment has been successfully made through multiple methods, <strong>'
                . e($pay['breakdown_text'] ?? '') . '.</strong> Bank transfer (UPI/NEFT);';
        }

        $replacements = [
            '[[FIELD:agreement_no]]'                   => e($docData['agreement_no'] ?? ''),
            '[[FIELD:agreement_date]]'                 => e($docData['agreement_date'] ?? ''),
            '[[FIELD:company_name]]'                   => e($comp['name'] ?? ''),
            '[[FIELD:company_cin_no]]'                 => e($comp['cin_no'] ?? ''),
            '[[FIELD:company_address]]'                => e($comp['address'] ?? ''),
            '[[FIELD:company_phone_text]]'             => e($comp['phone_text'] ?? ''),
            '[[FIELD:company_email]]'                  => e($comp['email'] ?? ''),
            '[[FIELD:signatories_block]]'              => $sigsHtml,
            '[[FIELD:customer_name]]'                  => e($cust['name'] ?? ''),
            '[[FIELD:customer_guardian_label]]'        => e($cust['guardian_label'] ?? 'S/O'),
            '[[FIELD:customer_guardian_name]]'         => e($cust['guardian_name'] ?? ''),
            '[[FIELD:customer_communication_address]]' => e($cust['communication_address'] ?? ''),
            '[[FIELD:property_type_name]]'             => e($prop['property_type_name'] ?? 'PLOT & VILLA'),
            '[[FIELD:khata_no]]'                       => e($prop['khata_no'] ?? ''),
            '[[FIELD:khesra_no]]'                      => e($prop['khesra_no'] ?? ''),
            '[[FIELD:project_name]]'                   => e($prop['project_name'] ?? ''),
            '[[FIELD:phase_name]]'                     => e($prop['phase_name'] ?? ''),
            '[[FIELD:plot_numbers]]'                   => e($prop['plot_numbers'] ?? ''),
            '[[FIELD:page2_area]]'                     => e($prop['page2_area'] ?? ''),
            '[[FIELD:page5_area]]'                     => e($prop['page5_area'] ?? ''),
            '[[FIELD:phase_location]]'                 => e($prop['phase_location'] ?? ''),
            '[[FIELD:passbook_no]]'                    => e($prop['passbook_no'] ?? ''),
            '[[FIELD:net_payable]]'                    => e($prop['net_payable'] ?? '0'),
            '[[FIELD:net_payable_words]]'              => e($prop['net_payable_words'] ?? ''),
            '[[FIELD:total_paid]]'                     => e($pay['total_paid'] ?? '0'),
            '[[FIELD:total_paid_words]]'               => e($pay['total_paid_words'] ?? ''),
            '[[FIELD:payments_breakdown_clause]]'      => $paymentsClauseHtml,
            '[[FIELD:remaining_months]]'               => e((string) ($pay['remaining_months'] ?? 0)),
            '[[FIELD:booking_date]]'                   => e($prop['booking_date'] ?? ''),
            '[[FIELD:boundary_north]]'                 => e($bounds['north'] ?? 'N/A'),
            '[[FIELD:boundary_south]]'                 => e($bounds['south'] ?? 'N/A'),
            '[[FIELD:boundary_east]]'                  => e($bounds['east'] ?? 'N/A'),
            '[[FIELD:boundary_west]]'                  => e($bounds['west'] ?? 'N/A'),
        ];

        $html = strtr($activeTemplate->template_html, $replacements);

        // Watermark Logo replace
        if (!empty($docData['watermark_logo'])) {
            $html = str_replace('[[WATERMARK_LOGO]]', $docData['watermark_logo'], $html);
        } else {
            $html = preg_replace('/<div class="a4-watermark">.*?<\/div>/is', '', $html);
        }

        return [
            'html'                    => $html,
            'used_finalized_template' => true,
        ];
    }

    private function sanitizeAgreementHtml(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        // Script tags, inline JS handlers aur editor-only attributes remove karein
        $clean = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/\scontenteditable\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/\sspellcheck\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

        return trim($clean);
    }

    private function buildAgreementDocumentData(array $input, bool $forPdf = false): array
    {
        $company = Company::findOrFail($input['company_id']);
        $headCompany = Company::where('is_head', 1)->first() ?? $company;
        $customer = Customer::findOrFail($input['customer_id']);
        $booking = Booking::with([
            'project',
            'phase',
            'emiPlan',
            'bookingUnits.propertyUnit.project',
            'bookingUnits.propertyUnit.phase',
        ])->findOrFail($input['booking_id']);

        $agreementDate = Carbon::parse($input['agreement_date']);

        // --- Watermark Logo (Base64 for Browsershot reliability + asset URL for web view) ---
        $logoUrl = null;
        if (!empty($company->company_logo)) {
            $fullLogoPath = public_path($company->company_logo);
            if ($forPdf && file_exists($fullLogoPath)) {
                $mime = mime_content_type($fullLogoPath) ?: 'image/webp';
                $logoUrl = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullLogoPath));
            } else {
                $logoUrl = asset($company->company_logo);
            }
        }

        // --- Company Contact Line ---
        $companyPhones = array_filter([
            trim((string) ($company->phone ?? '')),
            trim((string) ($company->whatsapp_no ?? '')),
        ]);
        $companyPhoneText = implode(' & ', $companyPhones);

        // --- Multiple Directors / CEOs ---
        $parsedSignatories = $this->parseSignatoriesForStorage($input['signatories'] ?? []);
        $signatoryDetails = [];

        foreach ($parsedSignatories as $sig) {
            $person = null;
            if ($sig['type'] === 'ceo') {
                $person = SuperAdmin::where('ceo_id', $sig['id'])->first();
            } else {
                $person = Director::where('director_id', $sig['id'])->first();
            }

            if ($person) {
                $age = null;
                if (!empty($person->dob)) {
                    try {
                        $dobDate = Carbon::parse($person->dob)->startOfDay();
                        $refDate = $agreementDate->copy()->startOfDay();
                        $age = $dobDate->lte($refDate) ? (int) $dobDate->diff($refDate)->y : 0;
                    } catch (\Throwable $e) {
                        $age = null;
                    }
                }
                $guardian = $this->resolveSignatoryGuardian($person);
                $signatoryDetails[] = [
                    'full_name'      => strtoupper((string) $person->full_name),
                    'guardian_label' => $guardian['label'],
                    'guardian_name'  => $guardian['name'],
                    'father_name'    => $guardian['name'],
                    'age'            => $age,
                    'branch_address' => (string) ($headCompany->address ?? $company->address ?? ''),
                    'contact_no'     => (string) ($person->contact_no ?? ''),
                    'email'          => (string) ($person->email ?? ''),
                ];
            }
        }

        // --- Project & Phase ---
        $project = $booking->project;
        $phase   = $booking->phase;

        // Property Units & Area (Primary: booking_units, Fallback: temp_plot + bookings.total_area)
        $bookingUnits = $booking->bookingUnits ?? collect();
        $unitNumbers  = [];
        $matchedPropertyUnits = collect();
        $sumAreaTaken = 0.0;

        if ($bookingUnits->isNotEmpty()) {
            foreach ($bookingUnits as $bu) {
                $sumAreaTaken += (float) ($bu->area_taken ?? 0);
                if ($bu->propertyUnit) {
                    $unitNumbers[] = (string) $bu->propertyUnit->unit_number;
                    $matchedPropertyUnits->push($bu->propertyUnit);
                    if (!$project && $bu->propertyUnit->project) {
                        $project = $bu->propertyUnit->project;
                    }
                    if (!$phase && $bu->propertyUnit->phase) {
                        $phase = $bu->propertyUnit->phase;
                    }
                }
            }
        }

        if (empty($unitNumbers) && !empty($booking->temp_plot) && !in_array((string) $booking->temp_plot, ['0', '00'], true)) {
            $tempPlots = array_values(array_filter(array_map('trim', explode(',', (string) $booking->temp_plot))));
            $unitNumbers = $tempPlots;

            if ($booking->phase_id && !empty($tempPlots)) {
                $matchedPropertyUnits = PropertyUnit::where('phase_id', $booking->phase_id)
                    ->whereIn('unit_number', $tempPlots)
                    ->get();
            }
        }

        $unitNumbers = array_values(array_unique($unitNumbers));
        $plotNumbersStr = !empty($unitNumbers) ? implode(', ', $unitNumbers) : 'N/A';

        $page2AreaNum = $sumAreaTaken > 0 ? $sumAreaTaken : (float) ($booking->total_area ?? 0);
        $page5AreaNum = (float) ($booking->total_area ?? 0) > 0 ? (float) $booking->total_area : $sumAreaTaken;

        // Project & Phase Names
        $projectName = $project ? strtoupper(trim($project->project_name)) : '';
        $phaseName   = $phase ? strtoupper(trim($phase->phase_name)) : '';
        $phaseLocation = $phase ? trim((string) $phase->phase_location) : '';

        // --- Property Type Name (bookings.property_type_id -> property_types.type_name UPPERCASE) ---
        $propertyTypeName = '';
        if (!empty($booking->property_type_id)) {
            $typeRow = DB::table('property_types')->where('id', $booking->property_type_id)->value('type_name');
            $propertyTypeName = strtoupper(trim((string) ($typeRow ?? '')));
        }
        // Mixed booking (jahan bookings.property_type_id null ho) ke liye fallback
        if ($propertyTypeName === '' && $matchedPropertyUnits->isNotEmpty()) {
            $unitTypeIds = $matchedPropertyUnits->pluck('property_type_id')->filter()->unique()->values()->toArray();
            if (!empty($unitTypeIds)) {
                $unitTypes = DB::table('property_types')
                    ->whereIn('id', $unitTypeIds)
                    ->pluck('type_name')
                    ->map(fn($t) => strtoupper(trim((string) $t)))
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
                $propertyTypeName = implode(' & ', $unitTypes);
            }
        }
        if ($propertyTypeName === '') {
            $propertyTypeName = 'PLOT & VILLA';
        }

        // --- Consideration (Net Payable) ---
        $netPayable = (float) ($booking->net_payable ?? 0);
        $netPayableFormatted = $this->formatIndianNumber($netPayable);
        $netPayableWords = $this->numberToIndianWords($netPayable);

        // --- Receipts (Cutoff <= agreement_date, excluding Admission / Penalty / Offer) ---
        $receiptsQuery = ReceiptVoucher::where('company_id', $booking->company_id)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNull('admission_no')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->whereDate('receipt_date', '<=', $agreementDate->toDateString())
            ->where(function ($q) use ($booking) {
                $q->where('booking_id', $booking->id);
                if (!empty($booking->passbook_no)) {
                    $q->orWhere(function ($sq) use ($booking) {
                        $sq->where('passbook_no', $booking->passbook_no)
                            ->where('customer_id', $booking->customer_id);
                    });
                }
            })
            ->orderBy('receipt_date', 'asc')
            ->orderBy('id', 'asc');

        $receipts = $receiptsQuery->get();

        $totalPaid = (float) $receipts->sum('amount');
        $totalPaidFormatted = $this->formatIndianNumber($totalPaid);
        $totalPaidWords = $this->numberToIndianWords($totalPaid, true);

        $paymentEntries = [];
        foreach ($receipts as $idx => $rec) {
            $amtStr = $this->formatIndianNumber((float) $rec->amount);
            $recDateStr = $rec->receipt_date ? Carbon::parse($rec->receipt_date)->format('d-m-Y') : '';
            $modeRaw = trim((string) ($rec->payment_mode ?? ''));
            $modeLower = strtolower($modeRaw);
            $refNo = trim((string) ($rec->chq_no ?: ($rec->upi_no ?? '')));

            $prefix = ($idx === 0) ? "Payment of ₹{$amtStr}" : "₹{$amtStr}";

            if ($modeLower === 'cash') {
                $paymentEntries[] = "{$prefix} has been made Through Cash On Date: -{$recDateStr}";
            } elseif (str_contains($modeLower, 'cheque') || str_contains($modeLower, 'chq')) {
                $refPart = $refNo !== '' ? " (Cheque No.- {$refNo})" : '';
                $paymentEntries[] = "{$prefix} has been made Through Cheque{$refPart} On Date: -{$recDateStr}";
            } else {
                $modeLabel = $modeRaw !== '' ? strtoupper($modeRaw) : 'UPI';
                $refPart = $refNo !== '' ? " (Transaction No.- {$refNo})" : '';
                $paymentEntries[] = "{$prefix} has been made Through {$modeLabel}{$refPart} On Date: -{$recDateStr}";
            }
        }
        $paymentBreakdownText = !empty($paymentEntries) ? implode(', ', $paymentEntries) : '';

        // --- Direct EMI Months from bookings.custom_emi_months (No Date Subtraction) ---
        $bookingDate = $booking->booking_date ? Carbon::parse($booking->booking_date) : $agreementDate->copy();

        $remainingMonths = 0;
        if ($booking->custom_emi_months !== null && trim((string) $booking->custom_emi_months) !== '' && (int) $booking->custom_emi_months > 0) {
            $remainingMonths = (int) $booking->custom_emi_months;
        } elseif (!empty($booking->emi_plan_id)) {
            $emiPlan = $booking->emiPlan ?: PropertyEmiPlan::find($booking->emi_plan_id);
            if ($emiPlan) {
                $remainingMonths = (int) ($emiPlan->emi_tenure ?: ($emiPlan->tenure_to ?? 0));
            }
        }
        $tenureTo = $remainingMonths;

        // --- Page 5 Boundaries (Exact viewer.blade.php External Boundary Engine) ---
        $boundaries = $this->resolveExternalBoundaries($booking->phase_id, $matchedPropertyUnits);

        // --- Customer Guardian ---
        $fatherVal = trim((string) ($customer->father_name ?? ''));
        $spouseVal = trim((string) ($customer->spouse_name ?? ''));
        $guardianLabel = 'S/O';
        $guardianName = $fatherVal;

        if ($fatherVal === '' || strtoupper($fatherVal) === 'N/A' || strtoupper($fatherVal) === 'NA') {
            if ($spouseVal !== '' && strtoupper($spouseVal) !== 'N/A') {
                $guardianLabel = (strtolower((string) $customer->gender) === 'female') ? 'W/O' : 'C/O';
                $guardianName = $spouseVal;
            } else {
                $guardianName = '';
            }
        }

        return [
            'agreement_no'           => trim((string) $input['agreement_no']),
            'agreement_date'         => $agreementDate->format('d/m/Y'),
            'watermark_logo'         => $logoUrl,
            'company'                => [
                'name'       => strtoupper((string) $company->company_name),
                'cin_no'     => strtoupper((string) ($company->cin_no ?? '')),
                'address'    => (string) ($company->address ?? ''),
                'phone_text' => $companyPhoneText,
                'email'      => (string) ($company->email ?? ''),
            ],
            'signatories'            => $signatoryDetails,
            'customer'               => [
                'name'                  => (string) $customer->customer_name,
                'guardian_label'        => $guardianLabel,
                'guardian_name'         => $guardianName,
                'communication_address' => (string) ($customer->communication_address ?: ($customer->correspondence_address ?? '')),
            ],
            'property'               => [
                'khata_no'         => trim((string) $input['khata_no']),
                'property_type_name' => $propertyTypeName,
                'khesra_no'        => trim((string) $input['khesra_no']),
                'project_name'     => $projectName,
                'phase_name'       => $phaseName,
                'phase_location'   => $phaseLocation,
                'plot_numbers'     => $plotNumbersStr,
                'page2_area'       => $this->formatCleanArea($page2AreaNum),
                'page5_area'       => $this->formatCleanArea($page5AreaNum),
                'passbook_no'      => (string) ($booking->passbook_no ?? ''),
                'booking_date'     => $bookingDate->format('d/m/Y'),
                'net_payable'      => $netPayableFormatted,
                'net_payable_words' => $netPayableWords,
                'boundaries'       => $boundaries,
            ],
            'payments'               => [
                'total_paid'       => $totalPaidFormatted,
                'total_paid_words' => $totalPaidWords,
                'breakdown_text'   => $paymentBreakdownText,
                'has_payments'     => !empty($paymentEntries),
                'tenure_to'        => $tenureTo,
                'remaining_months' => $remainingMonths,
            ],
        ];
    }

    /**
     * Exact PHP port of viewer.blade.php's getExternalBoundary() logic.
     */
    private function resolveExternalBoundaries($phaseId, $groupUnits): array
    {
        $default = [
            'north' => 'N/A',
            'south' => 'N/A',
            'east'  => 'N/A',
            'west'  => 'N/A',
        ];

        if (empty($phaseId) || $groupUnits->isEmpty()) {
            return $default;
        }

        $phaseUnits = PropertyUnit::where('phase_id', $phaseId)->get();
        $myGroupNames = $groupUnits->pluck('unit_number')->map(fn($n) => (string) $n)->toArray();
        $myGroupIds   = $groupUnits->pluck('id')->toArray();

        $oppositeMap = [
            'east'  => 'west',
            'west'  => 'east',
            'north' => 'south',
            'south' => 'north',
        ];

        $result = [];

        foreach (['north', 'south', 'east', 'west'] as $direction) {
            $externalName = 'N/A';

            foreach ($groupUnits as $u) {
                $rawBounds = ($u->is_sliced && !empty($u->virtual_boundaries))
                    ? $u->virtual_boundaries
                    : $u->boundaries;
                $bData = is_string($rawBounds) ? (json_decode($rawBounds, true) ?? []) : (is_array($rawBounds) ? $rawBounds : []);
                $neighborName = isset($bData[$direction]) ? trim((string) $bData[$direction]) : '';

                if ($neighborName !== '' && !in_array($neighborName, $myGroupNames, true)) {
                    $externalName = $neighborName;
                    break;
                }
            }

            if (
                $externalName !== 'N/A'
                && stripos($externalName, 'road') === false
                && stripos($externalName, 'park') === false
                && stripos($externalName, 'future') === false
            ) {
                $oppositeDir = $oppositeMap[$direction];
                $exactMatch = $phaseUnits->first(function ($u) use ($externalName) {
                    return (string) $u->unit_number === $externalName && !$u->is_sliced;
                });

                if (!$exactMatch) {
                    $touchingPiece = $phaseUnits->first(function ($u) use ($myGroupIds, $externalName, $myGroupNames, $oppositeDir) {
                        if (in_array($u->id, $myGroupIds, true)) {
                            return false;
                        }
                        $uNumStr = (string) $u->unit_number;
                        $uNumDigits = preg_replace('/[A-Za-z]/', '', $uNumStr);
                        if (str_contains($uNumStr, $externalName) || ($uNumDigits !== '' && str_contains($externalName, $uNumDigits))) {
                            $nBounds = ($u->is_sliced && !empty($u->virtual_boundaries))
                                ? $u->virtual_boundaries
                                : $u->boundaries;
                            $nBData = is_string($nBounds) ? (json_decode($nBounds, true) ?? []) : (is_array($nBounds) ? $nBounds : []);
                            $oppVal = isset($nBData[$oppositeDir]) ? trim((string) $nBData[$oppositeDir]) : '';
                            return in_array($oppVal, $myGroupNames, true);
                        }
                        return false;
                    });

                    if ($touchingPiece) {
                        $externalName = (string) $touchingPiece->unit_number;
                    }
                }
            }

            $result[$direction] = $this->formatBoundaryDisplayValue($externalName);
        }

        return $result;
    }

    private function formatBoundaryDisplayValue(string $val): string
    {
        $clean = trim($val);
        if ($clean === '' || strtoupper($clean) === 'N/A') {
            return 'N/A';
        }

        // Agar pure plot numbers hain (e.g., "88", "76A", "242, 243") toh "PLOT NO.-" prefix lagayein
        if (preg_match('/^[0-9]+[A-Za-z0-9]*(\s*,\s*[0-9]+[A-Za-z0-9]*)*$/', $clean)) {
            return 'PLOT NO.-' . strtoupper($clean);
        }

        return strtoupper($clean);
    }

    private function resolveSignatoryGuardian($person): array
    {
        $gender = strtolower(trim((string) ($person->gender ?? '')));
        $father = trim((string) ($person->father_name ?? ''));
        $spouse = trim((string) ($person->spouse_name ?? ''));

        $isEmpty = fn(string $v) => $v === '' || in_array(strtoupper($v), ['N/A', 'NA', '-'], true);
        $hasFather = !$isEmpty($father);
        $hasSpouse = !$isEmpty($spouse);

        if ($gender === 'female' || $gender === 'f') {
            if ($hasSpouse) {
                return ['label' => 'W/O', 'name' => strtoupper($spouse)];
            }
            if ($hasFather) {
                return ['label' => 'D/O', 'name' => strtoupper($father)];
            }
            return ['label' => 'W/O', 'name' => ''];
        }

        if ($hasFather) {
            return ['label' => 'S/O', 'name' => strtoupper($father)];
        }
        if ($hasSpouse) {
            return ['label' => 'W/O', 'name' => strtoupper($spouse)];
        }

        return ['label' => 'S/O', 'name' => ''];
    }

    // ========================================================
    // 7. FORMATTERS & PARSING HELPERS
    // ========================================================

    private function parseSignatoriesForStorage(array $signatories): array
    {
        $parsed = [];
        foreach ($signatories as $item) {
            if (is_array($item) && isset($item['type'], $item['id'])) {
                $parsed[] = [
                    'type' => strtolower(trim((string) $item['type'])),
                    'id'   => trim((string) $item['id']),
                ];
            } elseif (is_string($item) && str_contains($item, ':')) {
                [$type, $code] = explode(':', $item, 2);
                $parsed[] = [
                    'type' => strtolower(trim($type)),
                    'id'   => trim($code),
                ];
            }
        }
        return $parsed;
    }

    private function normalizeSignatoryValues(array $signatories): array
    {
        $vals = [];
        foreach ($signatories as $item) {
            if (is_array($item) && isset($item['type'], $item['id'])) {
                $vals[] = strtolower($item['type']) . ':' . $item['id'];
            } elseif (is_string($item)) {
                $vals[] = $item;
            }
        }
        return $vals;
    }

    private function extractSeriesNumber(string $agreementNo, int $fallback = 0): int
    {
        $parts = explode('/', trim($agreementNo));
        if (isset($parts[2]) && preg_match('/(\d+)/', $parts[2], $m)) {
            return (int) $m[1];
        }
        if ($fallback > 0) {
            return $fallback;
        }
        return (int) (CustomerAgreement::withoutGlobalScope('tenant_company_scope')->max('series_no') ?? 0) + 1;
    }

    private function formatCleanArea(float $area): string
    {
        if (fmod($area, 1.0) == 0.0) {
            return (string) ((int) $area);
        }
        return rtrim(rtrim(number_format($area, 2, '.', ''), '0'), '.');
    }

    private function formatIndianNumber(float $number): string
    {
        $hasDecimals = fmod(abs($number), 1.0) > 0.0001;
        $fixed = number_format(abs($number), $hasDecimals ? 2 : 0, '.', '');
        $parts = explode('.', $fixed);
        $intPart = $parts[0];
        $decPart = isset($parts[1]) ? '.' . $parts[1] : '';

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $formatted = $rest . ',' . $lastThree;
        } else {
            $formatted = $intPart;
        }

        return ($number < 0 ? '-' : '') . $formatted . $decPart;
    }

    private function numberToIndianWords(float $amount, bool $withRupees = false): string
    {
        $no = (int) floor(abs($amount));
        $paise = (int) round((abs($amount) - $no) * 100);

        if ($no === 0 && $paise === 0) {
            return $withRupees ? 'Zero Rupees Only' : 'Zero Only';
        }

        $words = [
            0 => '',
            1 => 'One',
            2 => 'Two',
            3 => 'Three',
            4 => 'Four',
            5 => 'Five',
            6 => 'Six',
            7 => 'Seven',
            8 => 'Eight',
            9 => 'Nine',
            10 => 'Ten',
            11 => 'Eleven',
            12 => 'Twelve',
            13 => 'Thirteen',
            14 => 'Fourteen',
            15 => 'Fifteen',
            16 => 'Sixteen',
            17 => 'Seventeen',
            18 => 'Eighteen',
            19 => 'Nineteen',
            20 => 'Twenty',
            30 => 'Thirty',
            40 => 'Forty',
            50 => 'Fifty',
            60 => 'Sixty',
            70 => 'Seventy',
            80 => 'Eighty',
            90 => 'Ninety',
        ];

        $twoDigits = function (int $n) use ($words): string {
            if ($n < 20) {
                return $words[$n];
            }
            return trim($words[(int) (floor($n / 10) * 10)] . ' ' . $words[$n % 10]);
        };

        $segments = [];
        $crore = (int) floor($no / 10000000);
        $no %= 10000000;
        if ($crore > 0) {
            $segments[] = $this->numberToIndianWords((float) $crore, false);
            $segments[count($segments) - 1] = trim(str_replace('Only', '', $segments[count($segments) - 1])) . ' Crore';
        }

        $lakh = (int) floor($no / 100000);
        $no %= 100000;
        if ($lakh > 0) {
            $segments[] = $twoDigits($lakh) . ' Lac';
        }

        $thousand = (int) floor($no / 1000);
        $no %= 1000;
        if ($thousand > 0) {
            $segments[] = $twoDigits($thousand) . ' Thousand';
        }

        $hundred = (int) floor($no / 100);
        $no %= 100;
        if ($hundred > 0) {
            $segments[] = $words[$hundred] . ' Hundred';
        }

        if ($no > 0) {
            $segments[] = $twoDigits($no);
        }

        $text = trim(implode(' ', $segments));

        if ($withRupees) {
            $text .= ' Rupees';
        }

        if ($paise > 0) {
            $text .= ' and ' . $twoDigits($paise) . ' Paise';
        }

        return trim($text) . ' Only';
    }
    private function extractAgreementFieldMap(array $docData): array
    {
        $comp   = $docData['company'] ?? [];
        $sigs   = $docData['signatories'] ?? [];
        $cust   = $docData['customer'] ?? [];
        $prop   = $docData['property'] ?? [];
        $pay    = $docData['payments'] ?? [];
        $bounds = $prop['boundaries'] ?? ['north' => 'N/A', 'south' => 'N/A', 'east' => 'N/A', 'west' => 'N/A'];

        if (!empty($sigs)) {
            $sigLines = [];
            foreach ($sigs as $sig) {
                $ageText = !empty($sig['age']) ? e($sig['age']) : '___';
                $gLabel = $sig['guardian_label'] ?? 'S/O';
                $gName  = $sig['guardian_name'] ?? ($sig['father_name'] ?? '');
                $sigLines[] = '<strong>' . e($sig['full_name'] ?? '') . '</strong>, <strong>' . e($gLabel) . '.-</strong> '
                    . e($gName) . ' aged about <strong>' . $ageText
                    . '</strong> years, occupation <strong>Branch Address: -</strong> '
                    . e($sig['branch_address'] ?? '') . ', <strong>Mob. No.-</strong> '
                    . e($sig['contact_no'] ?? '') . ', <strong>Email Id-</strong> '
                    . e($sig['email'] ?? '') . '.';
            }
            $sigsHtml = implode('<br>', $sigLines);
        } else {
            $sigsHtml = '________________________________________________';
        }

        $payClauseHtml = !empty($pay['has_payments'])
            ? 'and such payment has been successfully made through multiple methods, <strong>' . e($pay['breakdown_text'] ?? '') . '.</strong> Bank transfer (UPI/NEFT);'
            : '';

        return [
            'agreement_no'                   => ['value' => (string) ($docData['agreement_no'] ?? ''), 'is_html' => false],
            'agreement_date'                 => ['value' => (string) ($docData['agreement_date'] ?? ''), 'is_html' => false],
            'company_name'                   => ['value' => (string) ($comp['name'] ?? ''), 'is_html' => false],
            'company_cin_no'                 => ['value' => (string) ($comp['cin_no'] ?? ''), 'is_html' => false],
            'company_address'                => ['value' => (string) ($comp['address'] ?? ''), 'is_html' => false],
            'company_phone_text'             => ['value' => (string) ($comp['phone_text'] ?? ''), 'is_html' => false],
            'company_email'                  => ['value' => (string) ($comp['email'] ?? ''), 'is_html' => false],
            'signatories_block'              => ['value' => $sigsHtml, 'is_html' => true],
            'customer_name'                  => ['value' => (string) ($cust['name'] ?? ''), 'is_html' => false],
            'customer_guardian_label'        => ['value' => (string) ($cust['guardian_label'] ?? 'S/O'), 'is_html' => false],
            'customer_guardian_name'         => ['value' => (string) ($cust['guardian_name'] ?? ''), 'is_html' => false],
            'customer_communication_address' => ['value' => (string) ($cust['communication_address'] ?? ''), 'is_html' => false],
            'property_type_name'             => ['value' => (string) ($prop['property_type_name'] ?? 'PLOT & VILLA'), 'is_html' => false],
            'khata_no'                       => ['value' => (string) ($prop['khata_no'] ?? ''), 'is_html' => false],
            'khesra_no'                      => ['value' => (string) ($prop['khesra_no'] ?? ''), 'is_html' => false],
            'project_name'                   => ['value' => (string) ($prop['project_name'] ?? ''), 'is_html' => false],
            'phase_name'                     => ['value' => (string) ($prop['phase_name'] ?? ''), 'is_html' => false],
            'plot_numbers'                   => ['value' => (string) ($prop['plot_numbers'] ?? ''), 'is_html' => false],
            'page2_area'                     => ['value' => (string) ($prop['page2_area'] ?? ''), 'is_html' => false],
            'page5_area'                     => ['value' => (string) ($prop['page5_area'] ?? ''), 'is_html' => false],
            'phase_location'                 => ['value' => (string) ($prop['phase_location'] ?? ''), 'is_html' => false],
            'passbook_no'                    => ['value' => (string) ($prop['passbook_no'] ?? ''), 'is_html' => false],
            'net_payable'                    => ['value' => (string) ($prop['net_payable'] ?? '0'), 'is_html' => false],
            'net_payable_words'              => ['value' => (string) ($prop['net_payable_words'] ?? ''), 'is_html' => false],
            'total_paid'                     => ['value' => (string) ($pay['total_paid'] ?? '0'), 'is_html' => false],
            'total_paid_words'               => ['value' => (string) ($pay['total_paid_words'] ?? ''), 'is_html' => false],
            'payments_breakdown_clause'      => ['value' => $payClauseHtml, 'is_html' => true],
            'remaining_months'               => ['value' => (string) ($pay['remaining_months'] ?? '0'), 'is_html' => false],
            'booking_date'                   => ['value' => (string) ($prop['booking_date'] ?? ''), 'is_html' => false],
            'boundary_north'                 => ['value' => (string) ($bounds['north'] ?? 'N/A'), 'is_html' => false],
            'boundary_south'                 => ['value' => (string) ($bounds['south'] ?? 'N/A'), 'is_html' => false],
            'boundary_east'                  => ['value' => (string) ($bounds['east'] ?? 'N/A'), 'is_html' => false],
            'boundary_west'                  => ['value' => (string) ($bounds['west'] ?? 'N/A'), 'is_html' => false],
        ];
    }

    private function syncDynamicFieldsIntoCustomHtml(
        string $customHtml,
        array $changedFields,
        ?string $watermarkLogo,
        string $attrName,
        ?string $headerHtml = null
    ): string {
        $prevErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"/></head><body><div id="__root_wrap__">'
            . $customHtml
            . '</div></body></html>';
        $dom->loadHTML($wrapped);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $xpath = new \DOMXPath($dom);

        if ($headerHtml !== null) {
            $headerNodes = $xpath->query('//*[@data-al-header="1"]');
            if ($headerNodes && $headerNodes->length > 0) {
                foreach ($headerNodes as $hNode) {
                    while ($hNode->firstChild) {
                        $hNode->removeChild($hNode->firstChild);
                    }
                    $fragDom = new \DOMDocument('1.0', 'UTF-8');
                    $pe = libxml_use_internal_errors(true);
                    $fragDom->loadHTML('<?xml encoding="utf-8" ?><html><body><div id="__frag__">' . $headerHtml . '</div></body></html>');
                    libxml_clear_errors();
                    libxml_use_internal_errors($pe);
                    $fXpath = new \DOMXPath($fragDom);
                    $fragRoot = $fXpath->query('//*[@id="__frag__"]')->item(0);
                    if ($fragRoot) {
                        foreach ($fragRoot->childNodes as $child) {
                            $hNode->appendChild($dom->importNode($child, true));
                        }
                    }
                }
            }
        }

        if (!empty($changedFields)) {
            $fieldNodes = $xpath->query('//*[@' . $attrName . ']');
            if ($fieldNodes && $fieldNodes->length > 0) {
                foreach ($fieldNodes as $node) {
                    $key = $node->getAttribute($attrName);
                    if (!array_key_exists($key, $changedFields)) {
                        continue;
                    }
                    $entry = $changedFields[$key];

                    $fmtStyle = '';
                    $fmtNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " ag-fmt ")]', $node);
                    if ($fmtNodes && $fmtNodes->length > 0) {
                        $fmtStyle = (string) $fmtNodes->item(0)->getAttribute('style');
                    }

                    while ($node->firstChild) {
                        $node->removeChild($node->firstChild);
                    }

                    if (!empty($entry['is_html'])) {
                        if ($entry['value'] !== '') {
                            $fragDom = new \DOMDocument('1.0', 'UTF-8');
                            $pe = libxml_use_internal_errors(true);
                            $fragDom->loadHTML('<?xml encoding="utf-8" ?><html><body><div id="__frag__">' . $entry['value'] . '</div></body></html>');
                            libxml_clear_errors();
                            libxml_use_internal_errors($pe);
                            $fXpath = new \DOMXPath($fragDom);
                            $fragRoot = $fXpath->query('//*[@id="__frag__"]')->item(0);
                            if ($fragRoot) {
                                foreach ($fragRoot->childNodes as $child) {
                                    $node->appendChild($dom->importNode($child, true));
                                }
                            }
                        }
                    } else {
                        if ($fmtStyle !== '') {
                            $span = $dom->createElement('span');
                            $span->setAttribute('class', 'ag-fmt');
                            $span->setAttribute('style', $fmtStyle);
                            $span->appendChild($dom->createTextNode((string) $entry['value']));
                            $node->appendChild($span);
                        } else {
                            $node->appendChild($dom->createTextNode((string) $entry['value']));
                        }
                    }
                }
            }
        }

        if (!empty($watermarkLogo)) {
            $wmImgs = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " a4-watermark ")]//img');
            if ($wmImgs && $wmImgs->length > 0) {
                foreach ($wmImgs as $img) {
                    $img->setAttribute('src', $watermarkLogo);
                }
            }
        }

        $rootWrap = $xpath->query('//*[@id="__root_wrap__"]')->item(0);
        if (!$rootWrap) {
            return $customHtml;
        }

        $out = '';
        foreach ($rootWrap->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out) !== '' ? trim($out) : $customHtml;
    }
}
