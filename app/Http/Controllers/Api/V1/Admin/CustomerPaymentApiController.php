<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerAgreement;
use App\Models\CustomerAllotment;
use App\Models\CustomerPayment;
use App\Models\DebitVoucher;
use App\Models\DeclarationForm;
use App\Models\Designation;
use App\Models\Member;
use App\Models\Phase;
use App\Models\Project;
use App\Models\PropertyUnit;
use App\Models\ReceiptVoucher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Browsershot\Browsershot;

class CustomerPaymentApiController extends Controller
{
    // ========================================================
    // AUTH, RBAC & ACTOR HELPERS (PREFIX: cust_pay)
    // ========================================================

    private function hasAdminPower($context = null): bool
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context) {
            return false;
        }

        return (bool) (
            $context->is_god
            || $context->is_director
            || !empty($context->is_privileged)
            || in_array(strtolower((string) ($context->role_level ?? '')), ['ceo', 'director', 'admin', 'developer', 'delegated_admin', 'scoped_admin'], true)
            || $this->hasModuleAdminPower($context, 'cust_pay')
        );
    }

    private function canPerm($context, string $action): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminPower($context)) {
            return true;
        }

        $perms = $context->permissions ?? [];
        return in_array("cust_pay_{$action}", $perms, true);
    }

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

    /**
     * Resolve Approver / Signatory Name + optional Signature Image URL across adm_regist, directors, super_admins, users
     */
    private function resolveApproverSignaturesMap(array $ids, bool $forPdf = false): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map(fn($v) => trim((string) $v), $ids))));
        if (empty($cleanIds)) {
            return [];
        }

        $result = [];
        $sigCandidates = ['signature', 'sign', 'signature_path', 'digital_signature', 'sign_path'];

        $tables = [
            ['table' => 'adm_regist',   'id' => 'member_id',   'name' => 'full_name'],
            ['table' => 'employees',    'id' => 'member_id',   'name' => 'full_name'],
            ['table' => 'super_admins', 'id' => 'ceo_id',      'name' => 'full_name'],
            ['table' => 'directors',    'id' => 'director_id', 'name' => 'full_name'],
        ];

        $resolveImg = function (?string $path) use ($forPdf): ?string {
            $path = trim((string) ($path ?? ''));
            if ($path === '') {
                return null;
            }
            $full = public_path(ltrim($path, '/'));
            if (!file_exists($full) || !is_file($full)) {
                return null;
            }
            if ($forPdf) {
                $mime = mime_content_type($full) ?: 'image/png';
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($full));
            }
            return asset(ltrim($path, '/'));
        };

        foreach ($tables as $cfg) {
            if (!Schema::hasTable($cfg['table'])) {
                continue;
            }
            $sigCol = null;
            foreach ($sigCandidates as $cand) {
                if (Schema::hasColumn($cfg['table'], $cand)) {
                    $sigCol = $cand;
                    break;
                }
            }

            $cols = [$cfg['id'] . ' as uid', $cfg['name'] . ' as uname'];
            if ($sigCol) {
                $cols[] = $sigCol . ' as usig';
            }

            $rows = DB::table($cfg['table'])->whereIn($cfg['id'], $cleanIds)->get($cols);
            foreach ($rows as $row) {
                $key = (string) $row->uid;
                if (!isset($result[$key])) {
                    $fullName = trim((string) ($row->uname ?? ''));
                    $result[$key] = [
                        'name'    => $fullName !== '' ? "{$fullName} ({$key})" : $key,
                        'sig_url' => $sigCol ? $resolveImg($row->usig ?? null) : null,
                    ];
                }
            }
        }

        $numericIds = array_values(array_filter($cleanIds, fn($v) => ctype_digit($v)));
        if (!empty($numericIds)) {
            if (Schema::hasTable('adm_regist')) {
                foreach (DB::table('adm_regist')->whereIn('id', $numericIds)->get(['id', 'member_id', 'full_name']) as $row) {
                    $key = (string) $row->id;
                    if (!isset($result[$key])) {
                        $fullName = trim((string) ($row->full_name ?? ''));
                        $dispId   = trim((string) ($row->member_id ?: $key));
                        $result[$key] = [
                            'name'    => $fullName !== '' ? "{$fullName} ({$dispId})" : $dispId,
                            'sig_url' => null,
                        ];
                    }
                }
            }
            if (Schema::hasTable('users')) {
                foreach (DB::table('users')->whereIn('id', $numericIds)->pluck('name', 'id') as $k => $v) {
                    $key = (string) $k;
                    if (!isset($result[$key])) {
                        $fullName = trim((string) $v);
                        $result[$key] = [
                            'name'    => $fullName !== '' ? "{$fullName} ({$key})" : $key,
                            'sig_url' => null,
                        ];
                    }
                }
            }
        }

        return $result;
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

    private function normalizeBranchId($raw): ?int
    {
        if ($raw === null || $raw === '' || $raw === 'HO' || $raw === 'null') {
            return null;
        }
        return (int) $raw;
    }

    // ========================================================
    // 1. INIT CONTEXT & CASCADING DROPDOWN APIS
    // ========================================================

    public function initContext()
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $isAdmin = $this->hasAdminPower($context);
        $canView = $this->canPerm($context, 'view');
        $canPrint = $this->canPerm($context, 'print');

        $canSelectAllCompanies = (bool) ($context->is_god || $context->role_level === 'ceo' || $context->role_level === 'developer');

        $companiesQuery = Company::query()->orderBy('company_name', 'asc');
        if (!$canSelectAllCompanies && !empty($context->company_id)) {
            $companiesQuery->where('id', $context->company_id);
        }
        $companies = $companiesQuery->get(['id', 'company_name', 'company_code']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'is_admin_power'           => $isAdmin,
                'can_select_all_companies' => $canSelectAllCompanies,
                'default_company_id'       => $context->company_id ?? ($companies->first()->id ?? null),
                'default_branch_id'        => $context->branch_id ?? null,
                'companies'                => $companies,
                'permissions'              => [
                    'can_view'          => $canView,
                    'can_print'         => $canPrint,
                    'can_edit'          => $isAdmin,
                    'can_edit_vouchers' => $isAdmin,
                    'can_delete'        => $isAdmin,
                    'can_force_delete'  => $isAdmin,
                ],
            ],
        ]);
    }

    public function getBranches(Request $request)
    {
        $companyId = $request->company_id;
        $list = [
            ['id' => 'HO', 'text' => 'Head Office'],
        ];

        if ($companyId) {
            $branches = Branch::where('company_id', $companyId)
                ->when(Schema::hasColumn('branches', 'status'), fn($q) => $q->where('status', 'active'))
                ->orderBy('branch_name', 'asc')
                ->get(['id', 'branch_name']);

            foreach ($branches as $b) {
                $list[] = ['id' => (string) $b->id, 'text' => $b->branch_name];
            }
        }

        return response()->json(['status' => 'success', 'data' => $list]);
    }

    public function getProjects(Request $request)
    {
        $companyId = $request->company_id;
        if (!$companyId) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $branchId = $this->normalizeBranchId($request->branch_id);

        $query = Project::where('company_id', $companyId)
            ->when(Schema::hasColumn('projects', 'status'), fn($q) => $q->where('status', 'active'));

        if ($request->has('branch_id')) {
            if ($branchId === null) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $branchId);
            }
        }

        $projects = $query->orderBy('project_name', 'asc')->get(['id', 'project_name', 'project_code']);

        $data = $projects->map(fn($p) => [
            'id'   => (string) $p->id,
            'text' => $p->project_code ? "{$p->project_name} ({$p->project_code})" : $p->project_name,
        ])->values();

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function getPhases(Request $request)
    {
        $projectId = $request->project_id;
        if (!$projectId) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $phases = Phase::where('project_id', $projectId)
            ->when(Schema::hasColumn('phases', 'status'), fn($q) => $q->where('status', 'active'))
            ->orderBy('phase_name', 'asc')
            ->get(['id', 'phase_name']);

        $data = $phases->map(fn($ph) => [
            'id'   => (string) $ph->id,
            'text' => $ph->phase_name,
        ])->values();

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function getCustomers(Request $request)
    {
        $companyId = $request->company_id;
        if (!$companyId) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $branchId  = $this->normalizeBranchId($request->branch_id);
        $projectId = $request->filled('project_id') ? (int) $request->project_id : null;
        $phaseId   = $request->filled('phase_id') ? (int) $request->phase_id : null;
        $search    = trim((string) $request->q);

        $rvQuery = DB::table('receipt_vouchers as rv')
            ->leftJoin('bookings as b', 'b.id', '=', 'rv.booking_id')
            ->join('customers as c', 'c.id', '=', 'rv.customer_id')
            ->whereNull('rv.deleted_at')
            ->where('rv.status', '!=', 'cancelled')
            ->where('rv.company_id', $companyId)
            ->whereNotNull('rv.customer_id');

        if ($request->has('branch_id')) {
            if ($branchId === null) {
                $rvQuery->whereNull('rv.branch_id');
            } else {
                $rvQuery->where('rv.branch_id', $branchId);
            }
        }

        if ($projectId) {
            $rvQuery->where(function ($q) use ($projectId) {
                $q->where('rv.project_id', $projectId)
                    ->orWhere('b.project_id', $projectId);
            });
        }

        if ($phaseId) {
            $rvQuery->where(function ($q) use ($phaseId) {
                $q->where('rv.phase_id', $phaseId)
                    ->orWhere('b.phase_id', $phaseId);
            });
        }

        if ($search !== '') {
            $rvQuery->where(function ($q) use ($search) {
                $q->where('c.customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('c.customer_code', 'LIKE', "%{$search}%")
                    ->orWhere('c.customer_id', 'LIKE', "%{$search}%")
                    ->orWhere('rv.passbook_no', 'LIKE', "%{$search}%")
                    ->orWhere('b.passbook_no', 'LIKE', "%{$search}%");
            });
        }

        $rows = $rvQuery
            ->select([
                'c.id as customer_id',
                'c.customer_name',
                'c.customer_code',
                'c.customer_id as customer_uid',
                DB::raw('MAX(rv.booking_id) as booking_id'),
                DB::raw("COALESCE(NULLIF(MAX(rv.passbook_no), ''), NULLIF(MAX(b.passbook_no), ''), '') as passbook_no"),
            ])
            ->groupBy('c.id', 'c.customer_name', 'c.customer_code', 'c.customer_id', 'rv.booking_id')
            ->orderBy('c.customer_name', 'asc')
            ->limit(100)
            ->get();

        $seen = [];
        $results = [];

        foreach ($rows as $row) {
            $pb = trim((string) ($row->passbook_no ?? ''));
            $dedupeKey = $row->customer_id . '_' . $pb;

            if (isset($seen[$dedupeKey])) {
                if (empty($results[$seen[$dedupeKey]]['booking_id']) && !empty($row->booking_id)) {
                    $results[$seen[$dedupeKey]]['booking_id'] = (int) $row->booking_id;
                }
                continue;
            }

            $code = trim((string) ($row->customer_code ?: ($row->customer_uid ?? '')));
            $pbPart = $pb !== '' ? "-{$pb}" : '';
            $displayText = "{$row->customer_name} ({$code}{$pbPart})";

            $optionKey = $row->customer_id . '|' . ($row->booking_id ?: '0') . '|' . $pb;

            $seen[$dedupeKey] = count($results);
            $results[] = [
                'id'            => $optionKey,
                'text'          => $displayText,
                'customer_id'   => (int) $row->customer_id,
                'booking_id'    => $row->booking_id ? (int) $row->booking_id : null,
                'passbook_no'   => $pb !== '' ? $pb : null,
                'customer_name' => $row->customer_name,
                'customer_code' => $code,
            ];
        }

        return response()->json(['status' => 'success', 'data' => $results]);
    }

    // ========================================================
    // 2. LISTING (DATATABLES + MOBILE CARDS)
    // ========================================================

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        if (!$this->canPerm($context, 'view')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $isAdmin = $this->hasAdminPower($context);

        $query = CustomerPayment::with([
            'company:id,company_name,company_code',
            'branch:id,branch_name',
            'project:id,project_name,project_code',
            'phase:id,phase_name',
            'customer:id,customer_name,customer_code,customer_id,customer_mobile',
            'booking:id,booking_number,passbook_no,booking_date,temp_plot,total_area,net_payable',
            'booking.bookingUnits.propertyUnit:id,unit_number',
        ]);

        if ((!$isAdmin || $context->is_director) && !empty($context->company_id)) {
            $query->where('company_id', $context->company_id);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('branch_id')) {
            $bId = $this->normalizeBranchId($request->branch_id);
            if ($bId === null) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $bId);
            }
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('phase_id')) {
            $query->where('phase_id', $request->phase_id);
        }

        $totalData = (clone $query)->count();

        $rawSearch = is_array($request->input('search'))
            ? $request->input('search.value')
            : $request->input('mobile_search');
        $search = trim((string) $rawSearch);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('passbook_no', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_code', 'LIKE', "%{$search}%")
                            ->orWhere('customer_id', 'LIKE', "%{$search}%")
                            ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('project', fn($pq) => $pq->where('project_name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('phase', fn($phq) => $phq->where('phase_name', 'LIKE', "%{$search}%"));
            });
        }

        $totalFiltered = (clone $query)->count();
        $query->orderBy('id', 'desc');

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
        $result = [];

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
            $printHistory = array_reverse($printHistory);

            $pb = $r->passbook_no ?: ($r->booking->passbook_no ?? null);
            $totals = $this->quickComputeCustomerBalance(
                (int) $r->company_id,
                (int) $r->customer_id,
                $r->booking_id ? (int) $r->booking_id : null,
                $pb,
                $r->customer->customer_id ?? null,
                $r->customer->customer_code ?? null
            );

            $result[] = [
                'id'               => $r->id,
                'company_id'       => $r->company_id,
                'company_name'     => $r->company->company_name ?? '-',
                'company_code'     => $r->company->company_code ?? '-',
                'branch_name'      => $r->branch ? $r->branch->branch_name : 'Head Office',
                'project_name'     => $r->project->project_name ?? '-',
                'phase_name'       => $r->phase->phase_name ?? '-',
                'customer_id'      => $r->customer_id,
                'customer_name'    => $r->customer->customer_name ?? '-',
                'customer_code'    => $r->customer->customer_code ?? ($r->customer->customer_id ?? '-'),
                'customer_uid'     => $r->customer->customer_id ?? '-',
                'customer_mobile'  => $r->customer->customer_mobile ?? '-',
                'passbook_no'      => $pb ?: '-',
                'plot_numbers'     => !empty($plotNumbers) ? implode(', ', $plotNumbers) : '-',
                'cost_of_unit'     => $this->formatIndianNumber((float) ($r->booking->net_payable ?? 0)),
                'total_credit'     => $this->formatIndianNumber($totals['credit']),
                'total_debit'      => $this->formatIndianNumber($totals['debit']),
                'net_balance'      => $this->formatIndianNumber($totals['balance']),
                'created_audit'    => $createdAudit,
                'print_history'    => $printHistory,
                'print_count'      => count($printHistory),
            ];
        }

        return $result;
    }

    private function quickComputeCustomerBalance(
        int $companyId,
        int $customerId,
        ?int $bookingId,
        ?string $passbookNo,
        ?string $customerUid,
        ?string $customerCode = null
    ): array {
        $rvQ = DB::table('receipt_vouchers')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNull('admission_no')
            ->whereRaw("LOWER(TRIM(receipt_type)) != 'admission'");

        if (!empty($passbookNo)) {
            $rvQ->where(function ($q) use ($bookingId, $passbookNo) {
                $q->where('passbook_no', $passbookNo);
                if ($bookingId) {
                    $q->orWhere(function ($sq) use ($bookingId) {
                        $sq->where('booking_id', $bookingId)
                            ->where(function ($pbq) {
                                $pbq->whereNull('passbook_no')->orWhere('passbook_no', '');
                            });
                    });
                }
            });
        } elseif ($bookingId) {
            $rvQ->where('booking_id', $bookingId);
        } else {
            $rvQ->where('customer_id', $customerId);
        }

      $receiptRows = $rvQ->get(['id', 'receipt_date', 'created_at', 'amount']);
        $events      = [];

        foreach ($receiptRows as $r) {
            $amt = (float) ($r->amount ?? 0);
            if ($amt <= 0) continue;
            $dt = $r->receipt_date ?: ($r->created_at ? Carbon::parse($r->created_at)->toDateString() : now()->toDateString());
            $events[] = [
                'date' => Carbon::parse($dt)->format('Y-m-d'),
                'type' => 1,
                'id'   => (int) $r->id,
                'cr'   => $amt,
                'dr'   => 0.0,
                'pct'  => 0.0,
                'pamt' => 0.0,
            ];
        }

        $paidToMatches = array_values(array_unique(array_filter([
            trim((string) ($customerUid ?? '')),
            trim((string) ($customerCode ?? '')),
        ])));

        if (!empty($paidToMatches)) {
            $dvQ = DB::table('debit_vouchers')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereIn('status', ['active', 'approved'])
                ->whereIn('paid_to', $paidToMatches);

            $this->applyRefundOnlyDebitFilter($dvQ);

            $dvCols = ['id', 'voucher_date', 'amount'];
            if (Schema::hasColumn('debit_vouchers', 'penalty_percent')) $dvCols[] = 'penalty_percent';
            if (Schema::hasColumn('debit_vouchers', 'penalty_amount'))  $dvCols[] = 'penalty_amount';

            foreach ($dvQ->get($dvCols) as $d) {
                $amt  = (float) ($d->amount ?? 0);
                $pct  = (float) ($d->penalty_percent ?? 0);
                $pamt = (float) ($d->penalty_amount ?? 0);
                if ($amt <= 0 && $pct <= 0 && $pamt <= 0) continue;
                $dt = $d->voucher_date ?: now()->toDateString();
                $events[] = [
                    'date' => Carbon::parse($dt)->format('Y-m-d'),
                    'type' => 2,
                    'id'   => (int) $d->id,
                    'cr'   => 0.0,
                    'dr'   => $amt,
                    'pct'  => $pct,
                    'pamt' => $pamt,
                ];
            }
        }

        usort($events, fn($a, $b) => [$a['date'], $a['type'], $a['id']] <=> [$b['date'], $b['type'], $b['id']]);

        $credit  = 0.0;
        $debit   = 0.0;
        $balance = 0.0;

        foreach ($events as $ev) {
            if ($ev['type'] === 2) {
                if ($ev['pct'] > 0 && $balance > 0) {
                    $balance = round($balance + round(($balance * $ev['pct']) / 100, 2), 2);
                } elseif ($ev['pamt'] > 0) {
                    $balance = round($balance + round($ev['pamt'], 2), 2);
                }
            }
            $credit  += $ev['cr'];
            $debit   += $ev['dr'];
            $balance  = round($balance + ($ev['cr'] - $ev['dr']), 2);
        }

        return [
            'credit'  => $credit,
            'debit'   => $debit,
            'balance' => $balance,
        ];
    }


    /**
     * Strictly filter debit_vouchers to ONLY Refund entries by matching
     * head_of_account -> ledgers AND tbl_ledger_id -> tbl_ledgers for "refund".
     */
    private function applyRefundOnlyDebitFilter($query): void
    {
        $refundChildIds = Schema::hasTable('tbl_ledgers')
            ? DB::table('tbl_ledgers')
            ->whereRaw("LOWER(ledger_name) LIKE '%refund%'")
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->toArray()
            : [];

        $refundHoaValues = [];
        if (Schema::hasTable('ledgers')) {
            $parentRows = DB::table('ledgers')
                ->whereRaw("LOWER(ledger_name) LIKE '%refund%'")
                ->get(['ledger_code', 'ledger_name']);

            foreach ($parentRows as $row) {
                if (!empty($row->ledger_code)) {
                    $refundHoaValues[] = trim((string) $row->ledger_code);
                }
                if (!empty($row->ledger_name)) {
                    $refundHoaValues[] = trim((string) $row->ledger_name);
                }
            }
            $refundHoaValues = array_values(array_unique(array_filter($refundHoaValues)));
        }

        $query->where(function ($q) use ($refundChildIds, $refundHoaValues) {
            if (!empty($refundChildIds)) {
                $q->orWhereIn('tbl_ledger_id', $refundChildIds);
            }
            if (!empty($refundHoaValues)) {
                $q->orWhereIn('head_of_account', $refundHoaValues);
            }
            // Fallback agar head_of_account varchar me directly 'refund' saved ho
            $q->orWhereRaw("LOWER(COALESCE(head_of_account, '')) LIKE '%refund%'");
        });
    }

    // ========================================================
    // 3. PREVIEW, SHOW, STORE, UPDATE, DELETE
    // ========================================================

    public function previewData(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'view')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $validated = $request->validate([
            'company_id'       => 'required|exists:companies,id',
            'branch_id'        => 'nullable',
            'project_id'       => 'nullable|integer',
            'phase_id'         => 'nullable|integer',
            'customer_id'      => 'required|exists:customers,id',
            'booking_id'       => 'nullable|integer',
            'passbook_no'      => 'nullable|string|max:100',
            'rakwa'            => 'nullable|string|max:150',
            'remarks'          => 'nullable|string',
            'date_of_registry' => 'nullable|date',
            'deed_no'          => 'nullable|string|max:150',
            'link_deed_no'     => 'nullable|string|max:150',
            'dispatch_date'    => 'nullable|date',
        ]);

        $doc = $this->buildPaymentSheetData($validated, false, $this->hasAdminPower($context));
        $html = view('admin.customer_payments._ledger_sheet', ['doc' => $doc])->render();

        return response()->json([
            'status' => 'success',
            'data'   => $this->stripHeavyFromDoc($doc),
            'html'   => $html,
        ]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'view')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate([
            'company_id'       => 'required|exists:companies,id',
            'branch_id'        => 'nullable',
            'project_id'       => 'nullable|integer',
            'phase_id'         => 'nullable|integer',
            'customer_id'      => 'required|exists:customers,id',
            'booking_id'       => 'nullable|integer',
            'passbook_no'      => 'nullable|string|max:100',
            'rakwa'            => 'nullable|string|max:150',
            'remarks'          => 'nullable|string',
            'date_of_registry' => 'nullable|date',
            'deed_no'          => 'nullable|string|max:150',
            'link_deed_no'     => 'nullable|string|max:150',
            'dispatch_date'    => 'nullable|date',
        ]);

        $branchId  = $this->normalizeBranchId($request->branch_id);
        $bookingId = $request->filled('booking_id') && (int) $request->booking_id > 0 ? (int) $request->booking_id : null;
        $passbook  = trim((string) ($request->passbook_no ?? '')) ?: null;

        $booking = $this->resolveBooking((int) $request->customer_id, $bookingId, $passbook, (int) $request->company_id);
        if ($booking) {
            $bookingId = $booking->id;
            if (!$passbook && !empty($booking->passbook_no)) {
                $passbook = (string) $booking->passbook_no;
            }
        }

        $projectId = $request->filled('project_id') ? (int) $request->project_id : ($booking->project_id ?? null);
        $phaseId   = $request->filled('phase_id') ? (int) $request->phase_id : ($booking->phase_id ?? null);

        $existing = CustomerPayment::where('company_id', (int) $request->company_id)
            ->where('customer_id', (int) $request->customer_id)
            ->when($bookingId, fn($q) => $q->where('booking_id', $bookingId))
            ->when(!$bookingId && $passbook, fn($q) => $q->where('passbook_no', $passbook))
            ->first();

        if ($existing) {
            $existing->update([
                'branch_id'        => $branchId,
                'project_id'       => $projectId,
                'phase_id'         => $phaseId,
                'passbook_no'      => $passbook ?: $existing->passbook_no,
                'rakwa'            => $request->filled('rakwa') ? trim($request->rakwa) : $existing->rakwa,
                'remarks'          => $request->filled('remarks') ? trim($request->remarks) : $existing->remarks,
                'date_of_registry' => $request->filled('date_of_registry') ? $request->date_of_registry : $existing->date_of_registry,
                'deed_no'          => $request->filled('deed_no') ? trim($request->deed_no) : $existing->deed_no,
                'link_deed_no'     => $request->filled('link_deed_no') ? trim($request->link_deed_no) : $existing->link_deed_no,
                'dispatch_date'    => $request->filled('dispatch_date') ? $request->dispatch_date : $existing->dispatch_date,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Customer Payment Sheet Loaded & Updated!',
                'data'    => $existing,
            ]);
        }

        $actorId = $this->resolveCurrentActorId();

        $record = CustomerPayment::create([
            'company_id'       => (int) $request->company_id,
            'branch_id'        => $branchId,
            'project_id'       => $projectId,
            'phase_id'         => $phaseId,
            'customer_id'      => (int) $request->customer_id,
            'booking_id'       => $bookingId,
            'passbook_no'      => $passbook,
            'rakwa'            => $request->filled('rakwa') ? trim($request->rakwa) : null,
            'remarks'          => $request->filled('remarks') ? trim($request->remarks) : null,
            'date_of_registry' => $request->filled('date_of_registry') ? $request->date_of_registry : null,
            'deed_no'          => $request->filled('deed_no') ? trim($request->deed_no) : null,
            'link_deed_no'     => $request->filled('link_deed_no') ? trim($request->link_deed_no) : null,
            'dispatch_date'    => $request->filled('dispatch_date') ? $request->dispatch_date : null,
            'status'           => 'active',
            'created_by'       => [
                'datetimestamp' => now()->format('Y-m-d H:i:s'),
                'member_id'     => $actorId,
            ],
            'printed_by'       => [],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Customer Payment Sheet Saved Successfully!',
            'data'    => $record,
        ]);
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'view')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $record = CustomerPayment::findOrFail($id);
        $payload = $this->recordToInputPayload($record);
        $doc = $this->buildPaymentSheetData($payload, false, $this->hasAdminPower($context));
        $html = view('admin.customer_payments._ledger_sheet', ['doc' => $doc])->render();

        return response()->json([
            'status'   => 'success',
            'record'   => $payload,
            'document' => $this->stripHeavyFromDoc($doc),
            'html'     => $html,
        ]);
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can edit customer payment sheets.'], 403);
        }

        $record = CustomerPayment::findOrFail($id);

        $request->validate([
            'company_id'       => 'required|exists:companies,id',
            'branch_id'        => 'nullable',
            'project_id'       => 'nullable|integer',
            'phase_id'         => 'nullable|integer',
            'customer_id'      => 'required|exists:customers,id',
            'booking_id'       => 'nullable|integer',
            'passbook_no'      => 'nullable|string|max:100',
            'rakwa'            => 'nullable|string|max:150',
            'remarks'          => 'nullable|string',
            'date_of_registry' => 'nullable|date',
            'deed_no'          => 'nullable|string|max:150',
            'link_deed_no'     => 'nullable|string|max:150',
            'dispatch_date'    => 'nullable|date',
        ]);

        $branchId  = $this->normalizeBranchId($request->branch_id);
        $bookingId = $request->filled('booking_id') && (int) $request->booking_id > 0 ? (int) $request->booking_id : null;
        $passbook  = trim((string) ($request->passbook_no ?? '')) ?: null;

        $booking = $this->resolveBooking((int) $request->customer_id, $bookingId, $passbook, (int) $request->company_id);
        if ($booking) {
            $bookingId = $booking->id;
            if (!$passbook && !empty($booking->passbook_no)) {
                $passbook = (string) $booking->passbook_no;
            }
        }

        $record->update([
            'company_id'       => (int) $request->company_id,
            'branch_id'        => $branchId,
            'project_id'       => $request->filled('project_id') ? (int) $request->project_id : ($booking->project_id ?? null),
            'phase_id'         => $request->filled('phase_id') ? (int) $request->phase_id : ($booking->phase_id ?? null),
            'customer_id'      => (int) $request->customer_id,
            'booking_id'       => $bookingId,
            'passbook_no'      => $passbook,
            'rakwa'            => $request->filled('rakwa') ? trim($request->rakwa) : null,
            'remarks'          => $request->filled('remarks') ? trim($request->remarks) : null,
            'date_of_registry' => $request->filled('date_of_registry') ? $request->date_of_registry : null,
            'deed_no'          => $request->filled('deed_no') ? trim($request->deed_no) : null,
            'link_deed_no'     => $request->filled('link_deed_no') ? trim($request->link_deed_no) : null,
            'dispatch_date'    => $request->filled('dispatch_date') ? $request->dispatch_date : null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Customer Payment Sheet Updated Successfully!',
            'data'    => $record,
        ]);
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can delete.'], 403);
        }

        $record = CustomerPayment::findOrFail($id);
        $record->deleted_by = $this->resolveCurrentActorId();
        $record->save();
        $record->delete();

        return response()->json(['status' => 'success', 'message' => 'Customer Payment Record Deleted Successfully!']);
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1']);
        $actorId = $this->resolveCurrentActorId();

        $rows = CustomerPayment::whereIn('id', $request->ids)->get();
        foreach ($rows as $row) {
            $row->deleted_by = $actorId;
            $row->save();
            $row->delete();
        }

        return response()->json(['status' => 'success', 'message' => count($rows) . ' Record(s) Deleted Successfully!']);
    }

    public function bulkForceDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete.'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1']);
        $count = CustomerPayment::withTrashed()->whereIn('id', $request->ids)->forceDelete();

        return response()->json(['status' => 'success', 'message' => "{$count} Record(s) Permanently Deleted!"]);
    }

    // ========================================================
    // 4. SPATIE BROWSERSHOT PDF PRINT (SINGLE & BULK)
    // ========================================================

    public function printPdf(Request $request, $id)
    {
        $this->authenticateFromTokenIfNeeded($request);
        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized Access.');
        }

        if (!$this->canPerm($context, 'print')) {
            abort(403, 'Unauthorized! You do not have permission to print Customer Payment Sheets.');
        }

        $record = CustomerPayment::findOrFail($id);
        $this->recordPrintAudit($record, $this->resolveCurrentActorId());

        $documents = [$this->buildPaymentSheetData($this->recordToInputPayload($record), true, false)];

        if ($request->boolean('html')) {
            return view('admin.customer_payments.print', compact('documents'));
        }

        $html = view('admin.customer_payments.print', compact('documents'))->render();
        $pdfBinary = $this->renderHtmlToPdfWithBrowsershot($html);

        $custCode = preg_replace('/[^A-Za-z0-9_\-]/', '_', $documents[0]['customer']['code'] ?: ('Cust_' . $record->id));
        $pbSuffix = !empty($record->passbook_no) ? '_PB_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $record->passbook_no) : '';

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Payment_Sheet_' . $custCode . $pbSuffix . '.pdf"',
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
            abort(403, 'Unauthorized! You do not have permission to print.');
        }

        $rawIds = $request->input('ids', '');
        $ids = is_array($rawIds) ? $rawIds : array_filter(explode(',', (string) $rawIds));
        if (empty($ids)) {
            abort(400, 'No records selected for printing.');
        }

        $records = CustomerPayment::whereIn('id', $ids)->orderBy('id', 'asc')->get();
        if ($records->isEmpty()) {
            abort(404, 'No records found.');
        }

        $actorId = $this->resolveCurrentActorId();
        $documents = [];
        foreach ($records as $rec) {
            $this->recordPrintAudit($rec, $actorId);
            $documents[] = $this->buildPaymentSheetData($this->recordToInputPayload($rec), true, false);
        }

        if ($request->boolean('html')) {
            return view('admin.customer_payments.print', compact('documents'));
        }

        $html = view('admin.customer_payments.print', compact('documents'))->render();
        $pdfBinary = $this->renderHtmlToPdfWithBrowsershot($html);

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Customer_Payment_Sheets_' . date('Ymd_His') . '.pdf"',
        ]);
    }

    private function recordPrintAudit(CustomerPayment $record, string $actorId): void
    {
        $history = is_array($record->printed_by) ? $record->printed_by : [];
        $history[] = [
            'datetimestamp' => now()->format('Y-m-d H:i:s'),
            'member_id'     => $actorId,
        ];
        $record->printed_by = $history;
        $record->save();
    }

    private function renderHtmlToPdfWithBrowsershot(string $html): string
    {
        $runDir   = storage_path('app/browsershot-chrome/' . uniqid('cp_', true));
        $crashDir = $runDir . '/crashes';

        if (!is_dir($crashDir)) {
            mkdir($crashDir, 0775, true);
        }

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
            File::deleteDirectory($runDir);
        }
    }

    // ========================================================
    // 5. MASTER PAYMENT SHEET DATA BUILDER (NEW FORMAT)
    // ========================================================

    private function recordToInputPayload(CustomerPayment $r): array
    {
        return [
            'id'               => $r->id,
            'company_id'       => $r->company_id,
            'branch_id'        => $r->branch_id === null ? 'HO' : (string) $r->branch_id,
            'project_id'       => $r->project_id,
            'phase_id'         => $r->phase_id,
            'customer_id'      => $r->customer_id,
            'booking_id'       => $r->booking_id,
            'passbook_no'      => $r->passbook_no,
            'rakwa'            => $r->rakwa,
            'remarks'          => $r->remarks,
            'date_of_registry' => $r->date_of_registry ? Carbon::parse($r->date_of_registry)->format('Y-m-d') : null,
            'deed_no'          => $r->deed_no,
            'link_deed_no'     => $r->link_deed_no,
            'dispatch_date'    => $r->dispatch_date ? Carbon::parse($r->dispatch_date)->format('Y-m-d') : null,
        ];
    }

    private function resolveBooking(int $customerId, ?int $bookingId, ?string $passbookNo, int $companyId): ?Booking
    {
        $relations = [
            'branch',
            'project',
            'phase',
            'emiPlan',
            'cadreDiscounts',
            'bookingUnits.propertyUnit',
        ];

        if ($bookingId) {
            $found = Booking::with($relations)->find($bookingId);
            if ($found) {
                return $found;
            }
        }

        if (!empty($passbookNo)) {
            $found = Booking::with($relations)
                ->where('company_id', $companyId)
                ->where('customer_id', $customerId)
                ->where('passbook_no', $passbookNo)
                ->where('status', '!=', 'cancelled')
                ->latest('id')
                ->first();
            if ($found) {
                return $found;
            }
        }

        return Booking::with($relations)
            ->where('company_id', $companyId)
            ->where('customer_id', $customerId)
            ->where('status', '!=', 'cancelled')
            ->latest('id')
            ->first();
    }

    private function buildPaymentSheetData(array $input, bool $forPdf = false, bool $canEditVouchers = false): array
    {
        $company     = Company::findOrFail($input['company_id']);
        $branchId    = $this->normalizeBranchId($input['branch_id'] ?? null);
        $branchModel = $branchId ? Branch::find($branchId) : null;
        $customer    = Customer::findOrFail($input['customer_id']);

        $passbookInput = trim((string) ($input['passbook_no'] ?? ''));
        $bookingIdIn   = !empty($input['booking_id']) ? (int) $input['booking_id'] : null;

        $booking = $this->resolveBooking($customer->id, $bookingIdIn, $passbookInput ?: null, $company->id);

        // Passbook resolution
        $passbookNo = $passbookInput ?: ($booking->passbook_no ?? '');
        if ($passbookNo === '') {
            $passbookNo = (string) (DB::table('receipt_vouchers')
                ->where('company_id', $company->id)
                ->where('customer_id', $customer->id)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->orderBy('id', 'desc')
                ->value('passbook_no') ?? '');
        }

        // Booking Branch display
        $bookingBranchName = 'Head Office';
        if ($booking && $booking->branch && !empty($booking->branch->branch_name)) {
            $bookingBranchName = strtoupper(trim($booking->branch->branch_name));
        } elseif ($branchModel && !empty($branchModel->branch_name)) {
            $bookingBranchName = strtoupper(trim($branchModel->branch_name));
        }

        // Booking ID / P.B. No. combined display
        $bookingNumber = ($booking && !empty($booking->booking_number)) ? trim((string) $booking->booking_number) : '';
        $bookingIdPbParts = array_values(array_filter([$bookingNumber, $passbookNo]));
        $bookingIdPbDisplay = !empty($bookingIdPbParts) ? implode(' / ', $bookingIdPbParts) : '-';

        // Project & Phase resolution
        $project = !empty($input['project_id']) ? Project::find($input['project_id']) : ($booking->project ?? null);
        $phase   = !empty($input['phase_id']) ? Phase::find($input['phase_id']) : ($booking->phase ?? null);

        $projectNameOnly = $project ? strtoupper(trim($project->project_name)) : '-';
        $phaseNameOnly   = ($phase && !empty($phase->phase_name)) ? strtoupper(trim($phase->phase_name)) : '-';

        $projectDetailsDisplay = '-';
        if ($projectNameOnly !== '-' && $phaseNameOnly !== '-') {
            $projectDetailsDisplay = "{$projectNameOnly} - {$phaseNameOnly}";
        } elseif ($projectNameOnly !== '-') {
            $projectDetailsDisplay = $projectNameOnly;
        }

        // Watermark & Header Component HTML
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

        $headerHtml = view('components.print-header', [
            'company' => $company,
            'branch'  => $branchModel,
        ])->render();

        if ($forPdf && $logoUrl && !empty($company->company_logo)) {
            $headerHtml = str_replace(asset($company->company_logo), $logoUrl, $headerHtml);
        }

        // --------------------------------------------------------
        // UNITS, AREA, DIMENSION, FACING DIRECTION, TYPE & CATEGORY
        // --------------------------------------------------------
        $unitNumbers = [];
        $matchedPropertyUnits = collect();
        $sumAreaTaken = 0.0;
        $weightedBaseRateSum = 0.0;
        $weightedFinalRateSum = 0.0;
        $hasFinalRateStored = true;

        $emiDiscountPerSqft = ($booking && $booking->emiPlan)
            ? (float) ($booking->emiPlan->rate_discount_per_sqft ?? 0)
            : 0.0;

        if ($booking && $booking->bookingUnits && $booking->bookingUnits->isNotEmpty()) {
            foreach ($booking->bookingUnits as $bu) {
                $area     = (float) ($bu->area_taken ?? 0);
                $baseRate = (float) ($bu->rate_applied ?? 0);

                $sumAreaTaken += $area;
                $weightedBaseRateSum += ($area * $baseRate);

                if ($bu->final_rate !== null) {
                    $weightedFinalRateSum += ($area * (float) $bu->final_rate);
                } else {
                    $hasFinalRateStored = false;
                }

                if ($bu->propertyUnit) {
                    $uNum = (string) $bu->propertyUnit->unit_number;
                    if ($bu->propertyUnit->is_sliced) {
                        $uNum .= ' (Part)';
                    }
                    $unitNumbers[] = $uNum;
                    $matchedPropertyUnits->push($bu->propertyUnit);
                }
            }
        } elseif ($booking && !empty($booking->temp_plot) && !in_array((string) $booking->temp_plot, ['0', '00'], true)) {
            $tempPlots = array_values(array_filter(array_map('trim', explode(',', (string) $booking->temp_plot))));
            $unitNumbers = $tempPlots;

            if ($booking->phase_id && !empty($tempPlots)) {
                $matchedPropertyUnits = PropertyUnit::where('phase_id', $booking->phase_id)
                    ->whereIn('unit_number', $tempPlots)
                    ->get();
            }
        }

        $unitNumbers = array_values(array_unique($unitNumbers));
        $plotNoDisplay = !empty($unitNumbers) ? implode(', ', $unitNumbers) : '-';

        // Unit / Plot Type & Category
        $unitPlotType = '-';
        if ($booking && !empty($booking->property_type_id)) {
            $tName = DB::table('property_types')->where('id', $booking->property_type_id)->value('type_name');
            if (!empty($tName)) {
                $unitPlotType = strtoupper(trim((string) $tName));
            }
        } elseif ($matchedPropertyUnits->isNotEmpty()) {
            $tIds = $matchedPropertyUnits->pluck('property_type_id')->filter()->unique()->values()->toArray();
            if (!empty($tIds)) {
                $tNames = DB::table('property_types')->whereIn('id', $tIds)->pluck('type_name')
                    ->map(fn($v) => strtoupper(trim((string) $v)))->filter()->unique()->values()->toArray();
                if (!empty($tNames)) {
                    $unitPlotType = implode(' & ', $tNames);
                }
            }
        }

        $plotCategory = '-';
        if ($booking && !empty($booking->property_category_id)) {
            $cName = DB::table('property_categories')->where('id', $booking->property_category_id)->value('category_name');
            if (!empty($cName)) {
                $plotCategory = strtoupper(trim((string) $cName));
            }
        } elseif ($matchedPropertyUnits->isNotEmpty()) {
            $cIds = $matchedPropertyUnits->pluck('property_category_id')->filter()->unique()->values()->toArray();
            if (!empty($cIds)) {
                $cNames = DB::table('property_categories')->whereIn('id', $cIds)->pluck('category_name')
                    ->map(fn($v) => strtoupper(trim((string) $v)))->filter()->unique()->values()->toArray();
                if (!empty($cNames)) {
                    $plotCategory = implode(' & ', $cNames);
                }
            }
        }

        // Facing Direction from External Boundaries (Road check -> Single Facing or Corner Facing)
        $phaseIdForBounds = $booking->phase_id ?? ($phase->id ?? null);
        $boundaries = $this->resolveExternalBoundaries($phaseIdForBounds, $matchedPropertyUnits);
        $facingDirection = $this->resolveFacingDirectionFromBoundaries($boundaries);

        // Areas & Dimension
        $landAreaNum = $sumAreaTaken > 0 ? $sumAreaTaken : (float) ($booking->total_area ?? 0);

        $dimensionDisplay = '-';
        if ($landAreaNum > 0) {
            $frontWidth = round($landAreaNum / 45.25, 1);
            $frontStr = rtrim(rtrim(number_format($frontWidth, 1, '.', ''), '0'), '.');
            $dimensionDisplay = "{$frontStr} x 45.25";
        }

        $superBuiltupVal = ($booking && isset($booking->super_builtup_area) && (float) $booking->super_builtup_area > 0)
            ? $this->formatCleanNumber((float) $booking->super_builtup_area)
            : '-';

        // Final Rate & Cost of Unit (net_payable)
        $bookingRateNum = ($sumAreaTaken > 0) ? ($weightedBaseRateSum / $sumAreaTaken) : 0.0;

        $finalRateNum = 0.0;
        if ($sumAreaTaken > 0 && $hasFinalRateStored && $weightedFinalRateSum > 0) {
            $finalRateNum = $weightedFinalRateSum / $sumAreaTaken;
        } elseif ($booking && $bookingRateNum > 0) {
            $stdPercent = (float) ($booking->std_discount_percent ?? 0);
            $stdFlat    = (float) ($booking->std_discount_amount ?? 0);
            $cadrePct   = $booking->cadreDiscounts ? (float) $booking->cadreDiscounts->sum('discount_percentage') : 0.0;
            $flatPerSqft = ($landAreaNum > 0 && $stdFlat > 0) ? ($stdFlat / $landAreaNum) : 0.0;
            $pctFactor   = max(0, 1 - (($stdPercent + $cadrePct) / 100));
            $rateAfterEmi = max(0, $bookingRateNum - $emiDiscountPerSqft);
            $finalRateNum = max(0, ($rateAfterEmi - $flatPerSqft) * $pctFactor);
        } elseif ($booking && $landAreaNum > 0 && (float) ($booking->net_payable ?? 0) > 0) {
            $finalRateNum = (float) $booking->net_payable / $landAreaNum;
        }

        $costOfUnitNum = $booking ? (float) ($booking->net_payable ?? 0) : 0.0;
        if ($costOfUnitNum <= 0 && $booking && $booking->bookingUnits && $booking->bookingUnits->isNotEmpty()) {
            $costOfUnitNum = (float) $booking->bookingUnits->sum(fn($bu) => (float) ($bu->final_total_amount ?? $bu->total_amount ?? 0));
        }

        // --------------------------------------------------------
        // CUSTOMER DETAILS & DYNAMIC COMMUNICATION ADDRESS PARSER
        // --------------------------------------------------------
        $fatherVal = trim((string) ($customer->father_name ?? ''));
        $spouseVal = trim((string) ($customer->spouse_name ?? ''));
        $guardianLabel = 'S/o';
        $guardianName  = $fatherVal;

        if ($fatherVal === '' || in_array(strtoupper($fatherVal), ['N/A', 'NA', '-'], true)) {
            if ($spouseVal !== '' && !in_array(strtoupper($spouseVal), ['N/A', 'NA', '-'], true)) {
                $guardianLabel = (strtolower((string) ($customer->gender ?? '')) === 'female') ? 'W/o' : 'C/o';
                $guardianName  = $spouseVal;
            } else {
                $guardianName = '-';
            }
        } else {
            if (strtolower((string) ($customer->gender ?? '')) === 'female') {
                $guardianLabel = 'D/o';
            }
        }

        $customerCode = trim((string) ($customer->customer_code ?: ($customer->customer_id ?? '')));
        $rawAddress = trim((string) ($customer->communication_address ?: ($customer->correspondence_address ?? '')));
        $addressPairs = $this->parseCommunicationAddressPairs($rawAddress);

        // --------------------------------------------------------
        // AGREEMENT, KHATA, KHESRA & REGISTRY DETAILS
        // --------------------------------------------------------
        $agreement = null;
        if (Schema::hasTable('customer_agreements')) {
            $agQ = CustomerAgreement::where('company_id', $company->id)
                ->where('customer_id', $customer->id);
            if ($booking) {
                $agQ->where('booking_id', $booking->id);
            } elseif ($passbookNo !== '') {
                $agQ->where('passbook_no', $passbookNo);
            }
            $agreement = $agQ->latest('id')->first();
        }

        $khataNo = $agreement->khata_no ?? '';
        $khesraNo = $agreement->khesra_no ?? '';

        if (($khataNo === '' || $khesraNo === '') && Schema::hasTable('customer_allotments')) {
            $alQ = CustomerAllotment::where('company_id', $company->id)
                ->where('customer_id', $customer->id);
            if ($booking) {
                $alQ->where('booking_id', $booking->id);
            } elseif ($passbookNo !== '') {
                $alQ->where('passbook_no', $passbookNo);
            }
            $allot = $alQ->latest('id')->first();
            if ($allot) {
                $khataNo = $khataNo ?: ($allot->khata_no ?? '');
                $khesraNo = $khesraNo ?: ($allot->khesra_no ?? '');
            }
        }

        // --------------------------------------------------------
        // 11-COLUMN DESIGNATION HIERARCHY (FROM DECLARATION FORM)
        // --------------------------------------------------------
        $hierarchyColumns = $this->buildDeclarationHierarchyStrip($customer, $passbookNo, $company->id);

        // --------------------------------------------------------
        // PAYMENT LEDGER TABLE (CREDITS + APPROVED/ACTIVE DEBITS)
        // --------------------------------------------------------
        $ledger = $this->buildPaymentLedgerEntries(
            $company->id,
            $customer,
            $booking,
            $passbookNo,
            $costOfUnitNum,
            $forPdf
        );

        return [
            'header_html'       => $headerHtml,
            'watermark_logo'    => $logoUrl,
            'can_edit_vouchers' => (!$forPdf && $canEditVouchers),
            'property'          => [
                'project_details'  => $projectDetailsDisplay,
                'project_name'     => $projectNameOnly,
                'phase_name'       => $phaseNameOnly,
                'booking_id_pb'    => $bookingIdPbDisplay,
                'booking_number'   => $bookingNumber ?: '-',
                'passbook_no'      => $passbookNo !== '' ? $passbookNo : '-',
                'booking_branch'   => $bookingBranchName,
                'date_of_booking'  => ($booking && $booking->booking_date) ? Carbon::parse($booking->booking_date)->format('d/m/Y') : '-',
                'unit_plot_type'   => $unitPlotType,
                'unit_plot_no'     => $plotNoDisplay,
                'plot_category'    => $plotCategory,
                'facing_direction' => $facingDirection,
                'dimension'        => $dimensionDisplay,
                'total_plot_area'  => $landAreaNum > 0 ? $this->formatCleanNumber($landAreaNum) : '-',
                'carpet_area'      => ($booking && $booking->carpet_area !== null && (float) $booking->carpet_area > 0) ? $this->formatCleanNumber((float) $booking->carpet_area) : '-',
                'builtup_area'     => ($booking && $booking->builtup_area !== null && (float) $booking->builtup_area > 0) ? $this->formatCleanNumber((float) $booking->builtup_area) : '-',
                'super_builtup'    => $superBuiltupVal,
                'final_rate'       => $finalRateNum > 0 ? $this->formatIndianNumber($finalRateNum) : '-',
                'cost_of_unit'     => $costOfUnitNum > 0 ? $this->formatIndianNumber($costOfUnitNum) : '-',
                'total_value'      => '-', // Registry form banne par wahan se aayega
            ],
            'customer'          => [
                'id'             => $customer->id,
                'uid'            => (string) ($customer->customer_id ?? ''),
                'code'           => $customerCode !== '' ? $customerCode : '-',
                'name'           => strtoupper((string) $customer->customer_name),
                'guardian_label' => $guardianLabel,
                'guardian_name'  => $guardianName !== '-' ? strtoupper($guardianName) : '-',
                'dob'            => !empty($customer->dob) ? Carbon::parse($customer->dob)->format('d/m/Y') : '-',
                'mobile'         => trim((string) ($customer->customer_mobile ?? '')) ?: '-',
                'alt_mobile'     => trim((string) ($customer->alternate_mobile ?? '')) ?: '-',
                'address_pairs'  => $addressPairs,
                'raw_address'    => $rawAddress ?: '-',
            ],
            'agreement'         => [
                'agreement_no'     => ($agreement && !empty($agreement->agreement_no)) ? $agreement->agreement_no : '-',
                'agreement_date'   => ($agreement && !empty($agreement->agreement_date)) ? Carbon::parse($agreement->agreement_date)->format('d/m/Y') : '-',
                'khata_no'         => $khataNo !== '' ? $khataNo : '-',
                'khesra_no'        => $khesraNo !== '' ? $khesraNo : '-',
                'rakwa'            => !empty($input['rakwa']) ? trim((string) $input['rakwa']) : '-',
                'remarks'          => !empty($input['remarks']) ? trim((string) $input['remarks']) : '-',
                'date_of_registry' => !empty($input['date_of_registry']) ? Carbon::parse($input['date_of_registry'])->format('d/m/Y') : '-',
                'deed_no'          => !empty($input['deed_no']) ? trim((string) $input['deed_no']) : '-',
                'link_deed_no'     => !empty($input['link_deed_no']) ? trim((string) $input['link_deed_no']) : '-',
                'dispatch_date'    => !empty($input['dispatch_date']) ? Carbon::parse($input['dispatch_date'])->format('d/m/Y') : '-',
            ],
            'hierarchy'         => $hierarchyColumns,
            'ledger_rows'       => $ledger['rows'],
            'ledger_summary'    => $ledger['summary'],
        ];
    }

    /**
     * Exact External Boundary Engine (Same as Agreement & Allotment)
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

            $result[$direction] = trim((string) $externalName);
        }

        return $result;
    }

    /**
     * Boundaries me kis taraf Road hai check karke Facing Direction nikalega:
     * 1 side Road -> "East Facing", 2+ sides Road -> "North & East Facing (Corner)"
     */
    private function resolveFacingDirectionFromBoundaries(array $boundaries): string
    {
        $labels = [
            'east'  => 'East',
            'west'  => 'West',
            'north' => 'North',
            'south' => 'South',
        ];

        $roadDirs = [];
        foreach ($labels as $dirKey => $dirLabel) {
            $val = trim((string) ($boundaries[$dirKey] ?? ''));
            if ($val !== '' && stripos($val, 'road') !== false) {
                $roadDirs[] = $dirLabel;
            }
        }

        if (empty($roadDirs)) {
            return '-';
        }

        if (count($roadDirs) === 1) {
            return $roadDirs[0] . ' Facing';
        }

        return implode(' & ', $roadDirs) . ' Facing (Corner)';
    }

    private function parseCommunicationAddressPairs(string $rawAddress): array
    {
        if ($rawAddress === '') {
            return [];
        }

        if (!str_contains($rawAddress, ':-')) {
            return [['label' => 'Address', 'value' => $rawAddress]];
        }

        $pattern = '/(?:^|,)\s*([^,:]+?)\s*:-\s*/';
        if (!preg_match_all($pattern, $rawAddress, $matches, PREG_OFFSET_CAPTURE)) {
            return [['label' => 'Address', 'value' => $rawAddress]];
        }

        $pairs = [];
        $count = count($matches[0]);

        for ($i = 0; $i < $count; $i++) {
            $label = trim($matches[1][$i][0]);
            $valStart = $matches[0][$i][1] + strlen($matches[0][$i][0]);
            $valEnd = ($i + 1 < $count) ? $matches[0][$i + 1][1] : strlen($rawAddress);

            $value = trim(substr($rawAddress, $valStart, $valEnd - $valStart));
            $value = trim($value, " \t\n\r\0\x0B,");

            if ($label !== '') {
                $pairs[] = [
                    'label' => $label,
                    'value' => $value !== '' ? $value : '-',
                ];
            }
        }

        return $pairs;
    }

    private function buildDeclarationHierarchyStrip(Customer $customer, string $passbookNo, int $companyId): array
    {
        $standardCols = ['S.E.', 'S.S.E.', 'A.M.O.', 'M.O.', 'A.M.M.', 'M.M.', 'C.M.M.', 'A.G.M.', 'D.G.M.', 'G.M.', 'M.D.'];

        $columns = [];
        foreach ($standardCols as $idx => $code) {
            $columns[$idx] = [
                'code'    => $code,
                'members' => [],
            ];
        }

        if (!Schema::hasTable('declaration_forms')) {
            return $columns;
        }

        $declQuery = DeclarationForm::whereNull('deleted_at')
            ->where(function ($q) use ($customer, $passbookNo) {
                $q->where('customer_id', $customer->id);
                if (!empty($customer->declaration_token)) {
                    $q->orWhere('token_no', $customer->declaration_token);
                }
                if ($passbookNo !== '') {
                    $q->orWhere(function ($sq) use ($customer, $passbookNo) {
                        $sq->where('company_id', $customer->company_id)->where('pb_no', $passbookNo);
                    });
                }
            })
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END ASC")
            ->orderBy('id', 'desc');

        $form = $declQuery->first();
        if (!$form) {
            return $columns;
        }

        $rawRows = $form->declaration_rows ?? [];
        if (is_string($rawRows)) {
            $rawRows = json_decode($rawRows, true) ?? [];
        }
        if (empty($rawRows) || !is_array($rawRows)) {
            $payload = is_array($form->declaration_form)
                ? $form->declaration_form
                : (json_decode((string) $form->declaration_form, true) ?? []);
            $rawRows = $payload['commissions'] ?? [];
        }

        if (empty($rawRows) || !is_array($rawRows)) {
            return $columns;
        }

        $desigs = Designation::where('status', 'active')
            ->whereNotNull('position')
            ->where('position', '<=', 12)
            ->whereHas('department', function ($q) use ($companyId) {
                $q->where(function ($sub) {
                    $sub->where('department_name', 'LIKE', '%associate%')
                        ->orWhere('department_name', 'LIKE', '%marketing%')
                        ->orWhere('department_name', 'LIKE', '%sales%');
                });
                $q->where(function ($subQ) use ($companyId) {
                    $subQ->whereNull('company_ids')
                        ->orWhereJsonContains('company_ids', 'all')
                        ->orWhereJsonContains('company_ids', (string) $companyId)
                        ->orWhereJsonContains('company_ids', (int) $companyId);
                });
            })
            ->orderBy('position', 'asc')
            ->get(['id', 'designation_name', 'position'])
            ->unique('position')
            ->values();

        $allDesigPosMap = Designation::pluck('position', 'id')->toArray();

        $normCode = fn(string $s) => strtoupper(preg_replace('/[^A-Z0-9]/i', '', $s));
        $stdNormMap = [];
        foreach ($standardCols as $i => $c) {
            $stdNormMap[$normCode($c)] = $i;
        }

        $posToColIdx = [];
        foreach ($desigs as $i => $d) {
            $pos = (int) $d->position;
            $dNorm = $normCode((string) $d->designation_name);

            if (isset($stdNormMap[$dNorm])) {
                $posToColIdx[$pos] = $stdNormMap[$dNorm];
            } else {
                $matchedIdx = null;
                if (preg_match('/\(([^)]+)\)/', (string) $d->designation_name, $pm)) {
                    $pNorm = $normCode($pm[1]);
                    if (isset($stdNormMap[$pNorm])) {
                        $matchedIdx = $stdNormMap[$pNorm];
                    }
                }
                if ($matchedIdx === null && $i < count($standardCols)) {
                    $matchedIdx = $i;
                }
                if ($matchedIdx !== null) {
                    $posToColIdx[$pos] = $matchedIdx;
                }
            }
        }

        $memberIds = collect($rawRows)->pluck('member_id')->filter()->unique()->values()->toArray();
        $membersMap = Member::whereIn('member_id', $memberIds)->pluck('member_name', 'member_id')->toArray();

        foreach ($rawRows as $r) {
            $mId = trim((string) ($r['member_id'] ?? ''));
            if ($mId === '') {
                continue;
            }

            $fromId = $r['designation_from'] ?? null;
            $toId   = $r['designation_to'] ?? null;
            $fromPos = $fromId ? (int) ($allDesigPosMap[$fromId] ?? 0) : 0;
            $toPos   = $toId ? (int) ($allDesigPosMap[$toId] ?? 0) : 0;
            if ($fromPos === 0 && $toPos === 0) {
                continue;
            }

            $minP = min($fromPos, $toPos);
            $maxP = max($fromPos, $toPos);
            $mName = trim((string) ($membersMap[$mId] ?? ''));

            foreach ($posToColIdx as $pos => $colIdx) {
                if ($pos >= $minP && $pos <= $maxP) {
                    $columns[$colIdx]['members'][$mId] = [
                        'name'      => $mName ?: $mId,
                        'member_id' => $mId,
                    ];
                }
            }
        }

        foreach ($columns as &$col) {
            $col['members'] = array_values($col['members']);
        }
        unset($col);

        return $columns;
    }

    /**
     * Merge Receipt Vouchers (Credit, excluding Admission) + Approved/Active Debit Vouchers (Refund Debit)
     * Exact Mode text, Transaction/Cheque No (no narration), Cumulative Balance, and Approver Signatory
     */
    private function buildPaymentLedgerEntries(
        int $companyId,
        Customer $customer,
        ?Booking $booking,
        string $passbookNo,
        float $costOfUnit,
        bool $forPdf = false
    ): array {
        $events = [];
        $approverIds = [];

        // 1. RECEIPT VOUCHERS (CREDIT — EXCLUDING ADMISSION ₹1,100)
        $rvQuery = ReceiptVoucher::where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNull('admission_no')
            ->whereRaw("LOWER(TRIM(receipt_type)) != 'admission'");

        if ($passbookNo !== '') {
            $rvQuery->where(function ($q) use ($booking, $passbookNo) {
                $q->where('passbook_no', $passbookNo);
                if ($booking) {
                    $q->orWhere(function ($sq) use ($booking) {
                        $sq->where('booking_id', $booking->id)
                            ->where(function ($pbq) {
                                $pbq->whereNull('passbook_no')->orWhere('passbook_no', '');
                            });
                    });
                }
            });
        } elseif ($booking) {
            $rvQuery->where('booking_id', $booking->id);
        } else {
            $rvQuery->where('customer_id', $customer->id);
        }

        $receipts = $rvQuery->orderBy('receipt_date', 'asc')->orderBy('id', 'asc')->get();

        foreach ($receipts as $rv) {
            $amt = (float) ($rv->amount ?? 0);
            if ($amt <= 0) {
                continue;
            }

            $rawDate = $rv->receipt_date ?: ($rv->created_at ? Carbon::parse($rv->created_at)->toDateString() : now()->toDateString());
            $modeText = trim((string) ($rv->payment_mode ?? '')) ?: '-';
            $txNo = trim((string) ($rv->chq_no ?: ($rv->upi_no ?? '')));
            if (strtolower($modeText) === 'cash' && $txNo === '') {
                $txNo = '-';
            } elseif ($txNo === '') {
                $txNo = '-';
            }

            $approverId = trim((string) ($rv->created_by ?? ''));
            if ($approverId !== '') {
                $approverIds[] = $approverId;
            }

            $events[] = [
                'voucher_id'  => (int) $rv->id,
                'sort_date'   => Carbon::parse($rawDate)->format('Y-m-d'),
                'sort_type'   => 1,
                'sort_id'     => (int) $rv->id,
                'entry_type'  => 'credit',
                'date_fmt'    => Carbon::parse($rawDate)->format('d/m/Y'),
                'voucher_no'  => ($rv->receipt_no && (int) $rv->receipt_no > 0) ? (string) $rv->receipt_no : '-',
                'mode_text'   => $modeText,
                'tx_no'       => $txNo,
                'credit_amt'  => $amt,
                'debit_amt'   => 0.0,
                'approver_id' => $approverId,
            ];
        }

        // 2. DEBIT VOUCHERS (REFUND DEBIT — APPROVED / ACTIVE ONLY)
        $paidToMatches = array_values(array_unique(array_filter([
            trim((string) ($customer->customer_id ?? '')),
            trim((string) ($customer->customer_code ?? '')),
        ])));

        if (!empty($paidToMatches)) {
            $dvQuery = DebitVoucher::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereIn('status', ['active', 'approved'])
                ->whereIn('paid_to', $paidToMatches);

            $this->applyRefundOnlyDebitFilter($dvQuery);

            $debits = $dvQuery
                ->orderBy('voucher_date', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($debits as $dv) {
                $amt            = (float) ($dv->amount ?? 0);
                $penaltyPercent = (float) ($dv->penalty_percent ?? 0);
                $penaltyAmount  = (float) ($dv->penalty_amount ?? 0);

                if ($amt <= 0 && $penaltyPercent <= 0 && $penaltyAmount <= 0) {
                    continue;
                }

                $rawDate = $dv->voucher_date ?: now()->toDateString();
                $modeText = trim((string) ($dv->payment_mode ?? '')) ?: '-';
                if (strtolower($modeText) === 'bank transfer' && !empty($dv->type)) {
                    $modeText = trim((string) $dv->type);
                }

                $txNo = trim((string) ($dv->transaction_id ?: ($dv->pay_upi ?? ($dv->chq_no ?? ''))));
                if ($txNo === '') {
                    $txNo = '-';
                }

                $approverId = trim((string) ($dv->approved_by ?: ($dv->authorized_signatory ?? '')));
                if ($approverId !== '') {
                    $approverIds[] = $approverId;
                }

                $events[] = [
                    'voucher_id'      => (int) $dv->id,
                    'sort_date'       => Carbon::parse($rawDate)->format('Y-m-d'),
                    'sort_type'       => 2,
                    'sort_id'         => (int) $dv->id,
                    'entry_type'      => 'debit',
                    'date_fmt'        => Carbon::parse($rawDate)->format('d/m/Y'),
                    'voucher_no'      => trim((string) ($dv->dv_no ?? '')) ?: '-',
                    'mode_text'       => $modeText,
                    'tx_no'           => $txNo,
                    'credit_amt'      => 0.0,
                    'debit_amt'       => $amt,
                    'penalty_percent' => $penaltyPercent,
                    'penalty_amount'  => $penaltyAmount,
                    'approver_id'     => $approverId,
                ];
            }
        }

        // 3. CHRONOLOGICAL SORT & CUMULATIVE RUNNING BALANCE (+ CREDIT, - DEBIT)
        usort($events, function ($a, $b) {
            return [$a['sort_date'], $a['sort_type'], $a['sort_id']]
                <=> [$b['sort_date'], $b['sort_type'], $b['sort_id']];
        });

        $approverMap = $this->resolveApproverSignaturesMap($approverIds, $forPdf);

       $runningBalance = 0.0;
        $totalCredit    = 0.0;
        $totalDebit     = 0.0;
        $totalPenalty   = 0.0;
        $txCount        = 0;
        $formattedRows  = [];

        foreach ($events as $ev) {
            if ($ev['entry_type'] === 'debit') {
                $penPct = (float) ($ev['penalty_percent'] ?? 0);
                $penAmt = (float) ($ev['penalty_amount'] ?? 0);

                $calculatedPenalty = 0.0;
                $penaltyText       = '';

                // Priority: penalty_percent > 0 ho toh current cumulative balance par %, warna penalty_amount > 0 flat
                if ($penPct > 0 && $runningBalance > 0) {
                    $calculatedPenalty = round(($runningBalance * $penPct) / 100, 2);
                    if ($calculatedPenalty > 0) {
                        $pctLabel    = $this->formatCleanNumber($penPct);
                        $penFmt      = $this->formatIndianNumber($calculatedPenalty);
                        $penaltyText = "Adding ₹{$penFmt} as Penalty ({$pctLabel}%)";
                    }
                } elseif ($penAmt > 0) {
                    $calculatedPenalty = round($penAmt, 2);
                    $penFmt            = $this->formatIndianNumber($calculatedPenalty);
                    $penaltyText       = "Adding ₹{$penFmt} as Penalty";
                }

                if ($calculatedPenalty > 0) {
                    $runningBalance = round($runningBalance + $calculatedPenalty, 2);
                    $totalPenalty   = round($totalPenalty + $calculatedPenalty, 2);

                    $formattedRows[] = [
                        'voucher_id'       => $ev['voucher_id'],
                        'entry_type'       => 'penalty',
                        'date'             => $ev['date_fmt'],
                        'receipt_no'       => '-',
                        'mode_text'        => 'Penalty',
                        'tx_no'            => '-',
                        'penalty_text'     => $penaltyText,
                        'penalty_fmt'      => $this->formatIndianNumber($calculatedPenalty),
                        'credit_fmt'       => '',
                        'debit_fmt'        => '',
                        'balance_fmt'      => $this->formatIndianNumber($runningBalance),
                        'verified_by_name' => 'Penalty',
                        'verified_by_sig'  => null,
                    ];
                }
            }

            if ($ev['entry_type'] === 'debit' && $ev['debit_amt'] <= 0) {
                continue;
            }

            $totalCredit    += $ev['credit_amt'];
            $totalDebit     += $ev['debit_amt'];
            $runningBalance  = round($runningBalance + ($ev['credit_amt'] - $ev['debit_amt']), 2);
            $txCount++;

            $apprInfo = ($ev['approver_id'] !== '' && isset($approverMap[$ev['approver_id']]))
                ? $approverMap[$ev['approver_id']]
                : ['name' => $ev['approver_id'] ?: '-', 'sig_url' => null];

            $formattedRows[] = [
                'voucher_id'       => $ev['voucher_id'],
                'entry_type'       => $ev['entry_type'],
                'date'             => $ev['date_fmt'],
                'receipt_no'       => $ev['voucher_no'],
                'mode_text'        => $ev['mode_text'],
                'tx_no'            => $ev['tx_no'],
                'credit_fmt'       => $ev['credit_amt'] > 0 ? $this->formatIndianNumber($ev['credit_amt']) : '',
                'debit_fmt'        => $ev['debit_amt'] > 0 ? $this->formatIndianNumber($ev['debit_amt']) : '',
                'balance_fmt'      => $this->formatIndianNumber($runningBalance),
                'verified_by_name' => $apprInfo['name'] ?: '-',
                'verified_by_sig'  => $apprInfo['sig_url'] ?? null,
            ];
        }

        return [
            'rows'    => $formattedRows,
            'summary' => [
                'total_credit_fmt'  => $this->formatIndianNumber($totalCredit),
                'total_debit_fmt'   => $this->formatIndianNumber($totalDebit),
                'total_penalty_raw' => $totalPenalty,
                'total_penalty_fmt' => $this->formatIndianNumber($totalPenalty),
                'net_balance_fmt'   => $this->formatIndianNumber($runningBalance),
                'due_against_cost'  => $costOfUnit > 0 ? $this->formatIndianNumber(max(0, $costOfUnit - $runningBalance)) : '-',
                'transaction_count' => $txCount,
            ],
        ];
    }

    // ========================================================
    // 6. FORMATTER HELPERS
    // ========================================================

    private function stripHeavyFromDoc(array $doc): array
    {
        unset($doc['header_html']);
        return $doc;
    }

    private function formatCleanNumber(float $val): string
    {
        if (fmod($val, 1.0) == 0.0) {
            return (string) ((int) $val);
        }
        return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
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
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($intPart, 0, -3));
            $formatted = $rest . ',' . $lastThree;
        } else {
            $formatted = $intPart;
        }

        return ($number < 0 ? '-' : '') . $formatted . $decPart;
    }
}
