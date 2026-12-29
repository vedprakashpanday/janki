<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerAgreement;
use App\Models\CustomerAllotment;
use App\Models\Director;
use App\Models\PropertyUnit;
use App\Models\ReceiptVoucher;
use App\Models\SuperAdmin;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Browsershot\Browsershot;
use Illuminate\Validation\Rule;

class CustomerAllotmentApiController extends Controller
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
    // 1. NEXT REF NO. GENERATOR (SEPARATE SERIES FOR ALLOTMENT)
    // ========================================================

    public function getNextRefNo(Request $request)
    {
        $companyId     = $request->company_id;
        $bookingId     = $request->booking_id;
        $allotmentDate = $request->allotment_date ?: ($request->agreement_date ?: now()->toDateString());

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

        $year = Carbon::parse($allotmentDate)->format('Y');

        $maxSeries = (int) (CustomerAllotment::withoutGlobalScope('tenant_company_scope')->max('series_no') ?? 0);

        $nextSeries = $maxSeries + 1;

        $refNo = "{$compCode}/{$projCode}/{$nextSeries}/P-{$phaseDigit}/{$year}";

        return response()->json([
            'status'    => 'success',
            'series_no' => $nextSeries,
            'ref_no'    => $refNo,
        ]);
    }

    // ========================================================
    // 2. LISTINGS (ALLOTMENTS ONLY + COMBINED "ALL" TAB)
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

        $query = CustomerAllotment::with([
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


        if (!$isAdminPower) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }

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
                $q->where('ref_no', 'LIKE', "%{$search}%")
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
                'data'     => $this->transformRows($rows, 'allotment'),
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
            'data'            => $this->transformRows($rows, 'allotment'),
        ]);
    }

    /**
     * Combined "All" Tab Listing (Agreements + Allotments together with `record_type`)
     */
    public function combinedList(Request $request)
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
        $relations = [
            'company:id,company_name,company_code',
            'branch:id,branch_name',
            'project:id,project_name,project_code',
            'phase:id,phase_name',
            'customer:id,customer_name,customer_id,customer_mobile',
            'booking:id,booking_number,passbook_no,temp_plot,total_area,net_payable',
            'booking.bookingUnits.propertyUnit:id,unit_number',
        ];

        $rawSearch = is_array($request->input('search'))
            ? $request->input('search.value')
            : $request->input('mobile_search');
        $search = trim((string) $rawSearch);

        // 1. Agreements Query
        $agQuery = CustomerAgreement::with($relations);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $agQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$isAdminPower) {
            $agQuery->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }
        if ($request->filled('company_id')) {
            $agQuery->where('company_id', $request->company_id);
        }
        if ($request->filled('status')) {
            $agQuery->where('status', $request->status);
        }
        $totalAg = (clone $agQuery)->count();

        if ($search !== '') {
            $agQuery->where(function ($q) use ($search) {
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
            });
            if (stripos('agreement', $search) !== false) {
                $agQuery->orWhereNotNull('id');
            }
        }

        // 2. Allotments Query
        $alQuery = CustomerAllotment::with($relations);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $alQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!$isAdminPower) {
            $alQuery->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }
        if ($request->filled('company_id')) {
            $alQuery->where('company_id', $request->company_id);
        }
        if ($request->filled('status')) {
            $alQuery->where('status', $request->status);
        }
        $totalAl = (clone $alQuery)->count();

        if ($search !== '') {
            $alQuery->where(function ($q) use ($search) {
                $q->where('ref_no', 'LIKE', "%{$search}%")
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
                if (stripos('allotment', $search) !== false) {
                    $q->orWhereNotNull('id');
                }
            });
        }

        $agRows = $this->transformRows($agQuery->get(), 'agreement');
        $alRows = $this->transformRows($alQuery->get(), 'allotment');

        $merged = array_merge($agRows, $alRows);
        usort($merged, function ($a, $b) {
            return strcmp((string) ($b['sort_ts'] ?? ''), (string) ($a['sort_ts'] ?? ''));
        });

        $totalData = $totalAg + $totalAl;
        $totalFiltered = count($merged);

        if ($request->input('is_mobile') === 'true') {
            $page  = max(1, (int) $request->input('page', 1));
            $limit = max(1, min(50, (int) $request->input('limit', 10)));
            $offset = ($page - 1) * $limit;
            $slice = array_slice($merged, $offset, $limit);
            $hasMore = ($offset + $limit) < $totalFiltered;

            return response()->json([
                'status'   => 'success',
                'data'     => array_values($slice),
                'has_more' => $hasMore,
                'total'    => $totalFiltered,
            ]);
        }

        $start  = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $paged  = ($length === -1) ? $merged : array_slice($merged, $start, $length);

        return response()->json([
            'draw'            => intval($request->input('draw', 0)),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data'            => array_values($paged),
        ]);
    }

    private function transformRows($rows, string $recordType): array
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
            $printHistory = array_reverse($printHistory);

            $docNo = $recordType === 'allotment' ? ($r->ref_no ?? '-') : ($r->agreement_no ?? '-');
            $rawDate = $recordType === 'allotment' ? $r->allotment_date : $r->agreement_date;

            $result[] = [
                'uid'                => $recordType . '_' . $r->id,
                'id'                 => $r->id,
                'record_type'        => $recordType,
                'agreement_no'       => $docNo,
                'ref_no'             => $docNo,
                'agreement_date'     => $rawDate ? Carbon::parse($rawDate)->format('d/m/Y') : '-',
                'agreement_date_raw' => $rawDate ? Carbon::parse($rawDate)->format('Y-m-d') : '',
                'company_name'       => $r->company->company_name ?? '-',
                'company_code'       => $r->company->company_code ?? '-',
                'branch_name'        => $r->branch ? $r->branch->branch_name : 'Head Office',
                'customer_name'      => $r->customer->customer_name ?? '-',
                'customer_id_code'   => $r->customer->customer_id ?? '-',
                'customer_mobile'    => $r->customer->customer_mobile ?? '-',
                'passbook_no'        => $r->passbook_no ?: ($r->booking->passbook_no ?? '-'),
                'booking_number'     => $r->booking->booking_number ?? '-',
                'plot_numbers'       => !empty($plotNumbers) ? implode(', ', $plotNumbers) : '-',
                'khata_no'           => $r->khata_no ?? '-',
                'khesra_no'          => $r->khesra_no ?? '-',
                'status'             => $r->status,
                'created_audit'      => $createdAudit,
                'print_history'      => $printHistory,
                'print_count'        => count($printHistory),
                'latest_print_audit' => $printHistory[0] ?? null,
                'sort_ts'            => $r->created_at ? Carbon::parse($r->created_at)->format('Y-m-d H:i:s') . '_' . str_pad((string) $r->id, 8, '0', STR_PAD_LEFT) : '',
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
            'edit_id'        => 'nullable|integer',
            'ref_no'         => 'required|string|max:150',
            'allotment_date' => 'required|date',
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


        $docData     = $this->buildAllotmentDocumentData($validated, false);
        $rendered    = $this->renderAllotmentHtml($docData, (int) $validated['company_id'], false);
        $defaultHtml = $rendered['html'];
        $finalHtml   = $defaultHtml;
        $hasCustom   = false;

        if (!empty($validated['edit_id'])) {
            $existing = CustomerAllotment::find((int) $validated['edit_id']);
            if ($existing && !empty($existing->custom_html)) {
                $oldDocData = $this->buildAllotmentDocumentData([
                    'id'             => $existing->id,
                    'ref_no'         => $existing->ref_no,
                    'allotment_date' => Carbon::parse($existing->allotment_date)->format('Y-m-d'),
                    'company_id'     => $existing->company_id,
                    'branch_id'      => $existing->branch_id === null ? 'HO' : (string) $existing->branch_id,
                    'signatories'    => $this->normalizeSignatoryValues($existing->signatories ?? []),
                    'customer_id'    => $existing->customer_id,
                    'booking_id'     => $existing->booking_id,
                    'khata_no'       => $existing->khata_no,
                    'khesra_no'      => $existing->khesra_no,
                ], false);

                $oldFields = $this->extractAllotmentFieldMap($oldDocData);
                $newFields = $this->extractAllotmentFieldMap($docData);

                $changedFields = [];
                foreach ($newFields as $k => $v) {
                    if (!isset($oldFields[$k]) || $oldFields[$k]['value'] !== $v['value']) {
                        $changedFields[$k] = $v;
                    }
                }

                $oldBranch = $existing->branch_id === null ? 'HO' : (string) $existing->branch_id;
                $newBranchRaw = $validated['branch_id'] ?? 'HO';
                $newBranch = ($newBranchRaw === '' || $newBranchRaw === null || $newBranchRaw === 'null') ? 'HO' : (string) $newBranchRaw;
                $headerChanged = ((int) $existing->company_id !== (int) $validated['company_id']) || ($oldBranch !== $newBranch);

                $finalHtml = (!empty($changedFields) || $headerChanged)
                    ? $this->syncDynamicFieldsIntoCustomHtml(
                        $existing->custom_html,
                        $changedFields,
                        $headerChanged ? ($docData['watermark_logo'] ?? null) : null,
                        'data-al-field',
                        $headerChanged ? ($docData['header_html'] ?? null) : null
                    )
                    : $existing->custom_html;

                $hasCustom = true;
            }
        }

        return response()->json([
            'status'                  => 'success',
            'data'                    => $this->stripModelsFromDocData($docData),
            'html'                    => $finalHtml,
            'default_html'            => $defaultHtml,
            'has_custom_html'         => $hasCustom,
            'used_finalized_template' => $rendered['used_finalized_template'],
            'system_default_html'     => view('admin.customer_agreements._allotment_pages', ['doc' => $docData])->render(),
        ]);
    }


    public function show($id)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $allotment = CustomerAllotment::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $allotment->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        $actorId = $this->resolveCurrentActorId();

        if (!$isAdminPower && (($allotment->created_by['member_id'] ?? '') !== $actorId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $payload = [
            'id'             => $allotment->id,
            'ref_no'         => $allotment->ref_no,
            'series_no'      => $allotment->series_no,
            'allotment_date' => Carbon::parse($allotment->allotment_date)->format('Y-m-d'),
            'company_id'     => $allotment->company_id,
            'branch_id'      => $allotment->branch_id === null ? 'HO' : (string) $allotment->branch_id,
            'signatories'    => $this->normalizeSignatoryValues($allotment->signatories ?? []),
            'customer_id'    => $allotment->customer_id,
            'booking_id'     => $allotment->booking_id,
            'khata_no'       => $allotment->khata_no,
            'khesra_no'      => $allotment->khesra_no,
            'status'         => $allotment->status,
        ];

        $docData = $this->buildAllotmentDocumentData($payload, false);
        $rendered = $this->renderAllotmentHtml($docData, (int) $allotment->company_id, false);
        $defaultHtml = $rendered['html'];
        $hasCustomHtml = !empty($allotment->custom_html);
        $html = $hasCustomHtml ? $allotment->custom_html : $defaultHtml;

        return response()->json([
            'status'                  => 'success',
            'record'                  => $payload,
            'document'                => $this->stripModelsFromDocData($docData),
            'html'                    => $html,
            'default_html'            => $defaultHtml,
            'has_custom_html'         => $hasCustomHtml,
            'used_finalized_template' => $rendered['used_finalized_template'],
            'system_default_html'     => view('admin.customer_agreements._allotment_pages', ['doc' => $docData])->render(),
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
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to create an allotment letter.'], 403);
        }

        $request->validate([
            'ref_no'         => [
                'required',
                'string',
                'max:150',
                Rule::unique('customer_allotments', 'ref_no')->whereNull('deleted_at'),
            ],
            'allotment_date' => 'required|date',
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
        $seriesNo = $this->extractSeriesNumber($request->ref_no);

        DB::beginTransaction();
        try {
            $allotment = CustomerAllotment::create([
                'ref_no'         => trim($request->ref_no),
                'series_no'      => $seriesNo,
                'allotment_date' => $request->allotment_date,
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
                    ? 'Allotment Letter Saved Successfully!'
                    : 'Allotment Letter Request Submitted for Approval!',
                'data'    => $allotment,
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

        $allotment = CustomerAllotment::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $allotment->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $isAdminPower = $this->hasAgreementAdminPower($context);
        $actorId = $this->resolveCurrentActorId();

        if (!$isAdminPower && (($allotment->created_by['member_id'] ?? '') !== $actorId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $request->validate([
            'ref_no'         => [
                'required',
                'string',
                'max:150',
                Rule::unique('customer_allotments', 'ref_no')->whereNull('deleted_at')->ignore($id),
            ],
            'allotment_date' => 'required|date',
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
        $seriesNo = $this->extractSeriesNumber($request->ref_no, (int) $allotment->series_no);

        $allotment->update([
            'ref_no'         => trim($request->ref_no),
            'series_no'      => $seriesNo,
            'allotment_date' => $request->allotment_date,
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
                : $allotment->custom_html,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Allotment Letter Updated Successfully!',
            'data'    => $allotment,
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

        $allotment = CustomerAllotment::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $allotment->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $allotment->update([
            'status'      => 'active',
            'approved_by' => $this->resolveCurrentActorId(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Allotment Letter Approved Successfully!']);
    }

    public function reject($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'rej')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $allotment = CustomerAllotment::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $allotment->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $allotment->update(['status' => 'inactive']);

        return response()->json(['status' => 'success', 'message' => 'Allotment Letter Rejected!']);
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $allotment = CustomerAllotment::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $allotment->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $actorId = $this->resolveCurrentActorId();

        if (!$this->hasAgreementAdminPower($context) && (($allotment->created_by['member_id'] ?? '') !== $actorId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $allotment->deleted_by = $actorId;
        $allotment->save();
        $allotment->delete();

        return response()->json(['status' => 'success', 'message' => 'Allotment Letter Deleted Successfully!']);
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canPerm($context, 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1']);
        $actorId = $this->resolveCurrentActorId();

        $query = CustomerAllotment::whereIn('id', $request->ids);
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

        return response()->json(['status' => 'success', 'message' => count($rows) . ' Allotment Letter(s) Deleted Successfully!']);
    }

    public function bulkForceDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAgreementAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admins can permanently delete allotment letters.'], 403);
        }

        $request->validate(['ids' => 'required|array|min:1']);
        $delQuery = CustomerAllotment::withTrashed()->whereIn('id', $request->ids);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $delQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $count = $delQuery->forceDelete();


        return response()->json(['status' => 'success', 'message' => "{$count} Allotment Letter(s) Permanently Deleted!"]);
    }

    // ========================================================
    // 5. FINALIZE MASTER TEMPLATE (ALLOTMENT)
    // ========================================================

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
            $deactivateQuery = DB::table('customer_allotment_templates')->where('is_active', 1);
            if ($targetCompanyId === null) {
                $deactivateQuery->whereNull('company_id');
            } else {
                $deactivateQuery->where('company_id', $targetCompanyId);
            }
            $deactivateQuery->update(['is_active' => 0, 'updated_at' => now()]);

            DB::table('customer_allotment_templates')->insert([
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
                ? 'Allotment Master Template finalized for ALL companies! Ab aage ke sabhi allotment letters isi layout me generate honge.'
                : 'Allotment Master Template finalized for this company!';

            return response()->json(['status' => 'success', 'message' => $scopeMsg]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function resetFinalizedTemplate(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->hasAgreementAdminPower($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;

        $q = DB::table('customer_allotment_templates')->where('is_active', 1);
        if ($companyId) {
            $q->where(function ($sub) use ($companyId) {
                $sub->where('company_id', $companyId)->orWhereNull('company_id');
            });
        }
        $q->update(['is_active' => 0, 'updated_at' => now()]);

        return response()->json(['status' => 'success', 'message' => 'Finalized Allotment Master Template cleared.']);
    }

    // ========================================================
    // 6. SPATIE BROWSERSHOT PDF PRINT (SINGLE & BULK)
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

        $allotment = CustomerAllotment::findOrFail($id);
        if ($context->is_director && !$this->isCompanyAllowed($context, $allotment->company_id)) {
            abort(403, 'Unauthorized Company Scope.');
        }

        $actorId = $this->resolveCurrentActorId();

        if (!$this->hasAgreementAdminPower($context) && (($allotment->created_by['member_id'] ?? '') !== $actorId)) {
            abort(403, 'Unauthorized Document Access.');
        }

        $this->recordPrintAudit($allotment, $actorId);

        $docData = $this->buildAllotmentDocumentDataFromModel($allotment, true);
        $documents = [$docData];

        if ($request->boolean('html')) {
            return view('admin.customer_agreements.allotment_print', compact('documents'));
        }

        $html = view('admin.customer_agreements.allotment_print', compact('documents'))->render();
        $pdfBinary = $this->renderHtmlToPdfWithBrowsershot($html);

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $allotment->ref_no ?: ('Allotment_' . $allotment->id));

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
            abort(400, 'No allotment letters selected for printing.');
        }

        $actorId = $this->resolveCurrentActorId();
        $query = CustomerAllotment::whereIn('id', $ids);
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if (!$this->hasAgreementAdminPower($context)) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(created_by, '$.member_id')) = ?", [$actorId]);
        }

        $allotments = $query->orderBy('id', 'asc')->get();
        if ($allotments->isEmpty()) {
            abort(404, 'No accessible allotment letters found.');
        }

        $documents = [];
        foreach ($allotments as $al) {
            $this->recordPrintAudit($al, $actorId);
            $documents[] = $this->buildAllotmentDocumentDataFromModel($al, true);
        }

        if ($request->boolean('html')) {
            return view('admin.customer_agreements.allotment_print', compact('documents'));
        }

        $html = view('admin.customer_agreements.allotment_print', compact('documents'))->render();
        $pdfBinary = $this->renderHtmlToPdfWithBrowsershot($html);

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Allotment_Letters_Bulk_' . date('Ymd_His') . '.pdf"',
        ]);
    }

    private function recordPrintAudit(CustomerAllotment $allotment, string $actorId): void
    {
        $history = is_array($allotment->printed_by) ? $allotment->printed_by : [];
        $history[] = [
            'datetimestamp' => now()->format('Y-m-d H:i:s'),
            'member_id'     => $actorId,
        ];
        $allotment->printed_by = $history;
        $allotment->save();
    }

    private function renderHtmlToPdfWithBrowsershot(string $html): string
    {
        $runDir   = storage_path('app/browsershot-chrome/' . uniqid('al_', true));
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
    // 7. UNIFIED 4-PAGE ALLOTMENT DOCUMENT DATA BUILDER
    // ========================================================

    private function buildAllotmentDocumentDataFromModel(CustomerAllotment $allotment, bool $forPdf = false): array
    {
        $docData = $this->buildAllotmentDocumentData([
            'id'             => $allotment->id,
            'ref_no'         => $allotment->ref_no,
            'allotment_date' => Carbon::parse($allotment->allotment_date)->format('Y-m-d'),
            'company_id'     => $allotment->company_id,
            'branch_id'      => $allotment->branch_id === null ? 'HO' : (string) $allotment->branch_id,
            'signatories'    => $this->normalizeSignatoryValues($allotment->signatories ?? []),
            'customer_id'    => $allotment->customer_id,
            'booking_id'     => $allotment->booking_id,
            'khata_no'       => $allotment->khata_no,
            'khesra_no'      => $allotment->khesra_no,
        ], $forPdf);

        if (!empty($allotment->custom_html)) {
            $customHtml = $this->sanitizeAgreementHtml($allotment->custom_html);
            if ($forPdf) {
                $customHtml = $this->inlineCompanyLogoForPdf($customHtml, $docData['company_model'] ?? null, $docData['watermark_logo'] ?? null);
            }
            $docData['custom_html'] = $customHtml;
        } else {
            $rendered = $this->renderAllotmentHtml($docData, (int) $allotment->company_id, $forPdf);
            if ($rendered['used_finalized_template']) {
                $docData['custom_html'] = $rendered['html'];
            }
        }

        return $docData;
    }

    private function buildAllotmentDocumentData(array $input, bool $forPdf = false): array
    {
        $company     = Company::findOrFail($input['company_id']);
        $headCompany = Company::where('is_head', 1)->first() ?? $company;
        $branchIdRaw = $input['branch_id'] ?? null;
        $branchModel = ($branchIdRaw && $branchIdRaw !== 'HO' && $branchIdRaw !== 'null')
            ? Branch::find($branchIdRaw)
            : null;

        $customer = Customer::findOrFail($input['customer_id']);
        $booking  = Booking::with([
            'project',
            'phase',
            'emiPlan',
            'bookingUnits.propertyUnit.project',
            'bookingUnits.propertyUnit.phase',
        ])->findOrFail($input['booking_id']);

        $allotmentDate = Carbon::parse($input['allotment_date']);

        // Watermark Logo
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

        // Company Contact Line
        $companyPhones = array_filter([
            trim((string) ($company->phone ?? '')),
            trim((string) ($company->whatsapp_no ?? '')),
        ]);
        $companyPhoneText = implode(' & ', $companyPhones);

        // Multiple Directors / CEOs
        $parsedSignatories = $this->parseSignatoriesForStorage($input['signatories'] ?? []);
        $signatoryDetails = [];

        foreach ($parsedSignatories as $sig) {
            $person = ($sig['type'] === 'ceo')
                ? SuperAdmin::where('ceo_id', $sig['id'])->first()
                : Director::where('director_id', $sig['id'])->first();

            if ($person) {
                $age = null;
                if (!empty($person->dob)) {
                    try {
                        $dobDate = Carbon::parse($person->dob)->startOfDay();
                        $refDate = $allotmentDate->copy()->startOfDay();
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

        // Project, Phase, Units & Area
        $project = $booking->project;
        $phase   = $booking->phase;

        $bookingUnits = $booking->bookingUnits ?? collect();
        $unitNumbers  = [];
        $matchedPropertyUnits = collect();
        $sumAreaTaken = 0.0;

        if ($bookingUnits->isNotEmpty()) {
            foreach ($bookingUnits as $bu) {
                $sumAreaTaken += (float) ($bu->area_taken ?? 0);
                if ($bu->propertyUnit) {
                    $uNum = (string) $bu->propertyUnit->unit_number;
                    if ($bu->propertyUnit->is_sliced) {
                        $uNum .= ' (Part)';
                    }
                    $unitNumbers[] = $uNum;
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
        $plotNumbersStr = !empty($unitNumbers) ? implode(' & ', $unitNumbers) : 'N/A';

        $totalAreaNum = $sumAreaTaken > 0 ? $sumAreaTaken : (float) ($booking->total_area ?? 0);

        // Plot Dimensions: Total Area / 45.25 rounded to 1 decimal (e.g., 1425 / 45.25 = 31.491 -> 31.5*45.25)
        $plotDimensions = 'N/A';
        if ($totalAreaNum > 0) {
            $frontWidth = round($totalAreaNum / 45.25, 1);
            $frontStr   = rtrim(rtrim(number_format($frontWidth, 1, '.', ''), '0'), '.');
            $plotDimensions = "{$frontStr}*45.25";
        }

        // Charge Name (e.g., West Facing): First matched booking_unit -> property_units.charge_ids -> property_charges.charge_name
        $chargeName = '';
        $firstUnit  = $matchedPropertyUnits->first();
        if ($firstUnit && !empty($firstUnit->charge_ids)) {
            $chargeIds = is_string($firstUnit->charge_ids)
                ? (json_decode($firstUnit->charge_ids, true) ?? [])
                : (is_array($firstUnit->charge_ids) ? $firstUnit->charge_ids : [$firstUnit->charge_ids]);

            $firstChargeId = is_array($chargeIds) ? reset($chargeIds) : $chargeIds;
            if (!empty($firstChargeId)) {
                $chargeName = (string) (DB::table('property_charges')->where('id', $firstChargeId)->value('charge_name') ?? '');
            }
        }

        // Road Width detection from unit boundaries (fallback: 20 Feet)
        $roadWidth = '20 Feet';
        if ($firstUnit) {
            $rawBounds = ($firstUnit->is_sliced && !empty($firstUnit->virtual_boundaries))
                ? $firstUnit->virtual_boundaries
                : $firstUnit->boundaries;
            $bData = is_string($rawBounds) ? (json_decode($rawBounds, true) ?? []) : (is_array($rawBounds) ? $rawBounds : []);
            foreach (['north', 'south', 'east', 'west'] as $dir) {
                $val = (string) ($bData[$dir] ?? '');
                if (preg_match('/(\d+)\s*feet\s*road/i', $val, $rm)) {
                    $roadWidth = $rm[1] . ' Feet';
                    break;
                }
            }
        }

        // Property Type & Category (e.g., Villa - Duplex)
        $typeName = '';
        if (!empty($booking->property_type_id)) {
            $typeName = trim((string) (DB::table('property_types')->where('id', $booking->property_type_id)->value('type_name') ?? ''));
        }
        $categoryName = '';
        if (!empty($booking->property_category_id)) {
            $categoryName = trim((string) (DB::table('property_categories')->where('id', $booking->property_category_id)->value('category_name') ?? ''));
        }

        $typeCategoryDisplay = trim(implode(' – ', array_filter([$typeName, $categoryName])));
        $unitDescriptor = trim(implode(' ', array_filter([$categoryName, $typeName]))) ?: 'Plot/Villa';

        // Project & Phase Names
        $projectName   = $project ? strtoupper(trim($project->project_name)) : '';
        $phaseName     = $phase ? strtoupper(trim($phase->phase_name)) : '';
        $phaseLocation = $phase ? trim((string) $phase->phase_location) : '';

        // 10% Allotment / 25% Agreement Financial Calculation
        $netPayable = (float) ($booking->net_payable ?? 0);

        $receiptsQuery = ReceiptVoucher::where('company_id', $booking->company_id)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNull('admission_no')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->whereDate('receipt_date', '<=', $allotmentDate->toDateString())
            ->where(function ($q) use ($booking) {
                $q->where('booking_id', $booking->id);
                if (!empty($booking->passbook_no)) {
                    $q->orWhere(function ($sq) use ($booking) {
                        $sq->where('passbook_no', $booking->passbook_no)
                            ->where('customer_id', $booking->customer_id);
                    });
                }
            });

        $paidAmount = (float) $receiptsQuery->sum('amount');
        $paidPercent = $netPayable > 0 ? round(($paidAmount / $netPayable) * 100) : 10;

        // 25% Agreement Milestone & Further Sum Required
        $milestone25Amount = round($netPayable * 0.25);
        $furtherAmount     = max(0, $milestone25Amount - $paidAmount);
        $furtherPercent    = $netPayable > 0 ? max(0, 25 - (int) $paidPercent) : 15;
        $remainingBalance  = max(0, $netPayable - $milestone25Amount);

        $bookingDate = $booking->booking_date ? Carbon::parse($booking->booking_date) : $allotmentDate->copy();

        // Customer Guardian
        $fatherVal = trim((string) ($customer->father_name ?? ''));
        $spouseVal = trim((string) ($customer->spouse_name ?? ''));
        $guardianLabel = 'S/O';
        $guardianName  = $fatherVal;

        if ($fatherVal === '' || strtoupper($fatherVal) === 'N/A' || strtoupper($fatherVal) === 'NA') {
            if ($spouseVal !== '' && strtoupper($spouseVal) !== 'N/A') {
                $guardianLabel = (strtolower((string) $customer->gender) === 'female') ? 'W/O' : 'C/O';
                $guardianName  = $spouseVal;
            } else {
                $guardianName = '';
            }
        }

        // Render PrintHeader Component HTML
        $headerHtml = '';

        return [
            'ref_no'         => trim((string) $input['ref_no']),
            'allotment_date' => $allotmentDate->format('d-m-Y'),
            'watermark_logo' => $logoUrl,
            'header_html'    => $headerHtml,
            'company_model'  => $company,
            'branch_model'   => $branchModel,
            'company'        => [
                'name'       => strtoupper((string) $company->company_name),
                'cin_no'     => strtoupper((string) ($company->cin_no ?? '')),
                'address'    => (string) ($company->address ?? ''),
                'phone_text' => $companyPhoneText,
                'email'      => (string) ($company->email ?? ''),
            ],
            'signatories'    => $signatoryDetails,
            'customer'       => [
                'name'                  => (string) $customer->customer_name,
                'guardian_label'        => $guardianLabel,
                'guardian_name'         => $guardianName,
                'communication_address' => (string) ($customer->communication_address ?: ($customer->correspondence_address ?? '')),
                'mobile'                => (string) ($customer->customer_mobile ?? ''),
            ],
            'property'       => [
                'khata_no'              => trim((string) $input['khata_no']),
                'khesra_no'             => trim((string) $input['khesra_no']),
                'project_name'          => $projectName,
                'phase_name'            => $phaseName,
                'phase_location'        => $phaseLocation,
                'plot_numbers'          => $plotNumbersStr,
                'plot_dimensions'       => $plotDimensions,
                'total_area'            => $this->formatCleanArea($totalAreaNum),
                'charge_name'           => $chargeName,
                'type_name'             => $typeName,
                'category_name'         => $categoryName,
                'type_category_display' => $typeCategoryDisplay,
                'unit_descriptor'       => $unitDescriptor,
                'road_width'            => $roadWidth,
                'passbook_no'           => (string) ($booking->passbook_no ?? ''),
                'booking_date'          => $bookingDate->format('d-m-Y'),
                'net_payable'           => $this->formatIndianNumber($netPayable),
                'net_payable_words'     => $this->numberToRupeesIndianWords($netPayable),
            ],
            'payments'       => [
                'paid_amount'           => $this->formatIndianNumber($paidAmount),
                'paid_amount_words'     => $this->numberToRupeesIndianWords($paidAmount),
                'paid_percent'          => (string) $paidPercent,
                'further_amount'        => $this->formatIndianNumber($furtherAmount),
                'further_amount_words'  => $this->numberToRupeesIndianWords($furtherAmount),
                'further_percent'       => (string) $furtherPercent,
                'milestone_25_amount'   => $this->formatIndianNumber($milestone25Amount),
                'milestone_25_words'    => $this->numberToRupeesIndianWords($milestone25Amount),
                'remaining_balance'     => $this->formatIndianNumber($remainingBalance),
                'remaining_words'       => $this->numberToRupeesIndianWords($remainingBalance),
            ],
        ];
    }

    private function renderAllotmentHtml(array $docData, int $companyId, bool $forPdf = false): array
    {
        $activeTemplate = null;
        if (Schema::hasTable('customer_allotment_templates')) {
            $activeTemplate = DB::table('customer_allotment_templates')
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
                'html'                    => view('admin.customer_agreements._allotment_pages', ['doc' => $docData])->render(),
                'used_finalized_template' => false,
            ];
        }

        $comp = $docData['company'] ?? [];
        $sigs = $docData['signatories'] ?? [];
        $cust = $docData['customer'] ?? [];
        $prop = $docData['property'] ?? [];
        $pay  = $docData['payments'] ?? [];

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

        $chargeDisplay = !empty($prop['charge_name']) ? '(' . e($prop['charge_name']) . '), ' : '';
        $typeCatDisplay = !empty($prop['type_category_display']) ? e($prop['type_category_display']) . ', ' : '';

        $replacements = [
            '[[PRINT_HEADER]]'                         => $docData['header_html'] ?? '',
            '[[FIELD:ref_no]]'                         => e($docData['ref_no'] ?? ''),
            '[[FIELD:allotment_date]]'                 => e($docData['allotment_date'] ?? ''),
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
            '[[FIELD:customer_mobile]]'                => e($cust['mobile'] ?? ''),
            '[[FIELD:unit_descriptor]]'                => e($prop['unit_descriptor'] ?? ''),
            '[[FIELD:plot_numbers]]'                   => e($prop['plot_numbers'] ?? ''),
            '[[FIELD:khata_no]]'                       => e($prop['khata_no'] ?? ''),
            '[[FIELD:khesra_no]]'                      => e($prop['khesra_no'] ?? ''),
            '[[FIELD:project_name]]'                   => e($prop['project_name'] ?? ''),
            '[[FIELD:phase_name]]'                     => e($prop['phase_name'] ?? ''),
            '[[FIELD:plot_dimensions]]'                => e($prop['plot_dimensions'] ?? ''),
            '[[FIELD:total_area]]'                     => e($prop['total_area'] ?? ''),
            '[[FIELD:charge_badge]]'                   => $chargeDisplay,
            '[[FIELD:type_category_badge]]'            => $typeCatDisplay,
            '[[FIELD:road_width]]'                     => e($prop['road_width'] ?? '20 Feet'),
            '[[FIELD:phase_location]]'                 => e($prop['phase_location'] ?? ''),
            '[[FIELD:passbook_no]]'                    => e($prop['passbook_no'] ?? ''),
            '[[FIELD:booking_date]]'                   => e($prop['booking_date'] ?? ''),
            '[[FIELD:net_payable]]'                    => e($prop['net_payable'] ?? '0'),
            '[[FIELD:net_payable_words]]'              => e($prop['net_payable_words'] ?? ''),
            '[[FIELD:paid_amount]]'                    => e($pay['paid_amount'] ?? '0'),
            '[[FIELD:paid_amount_words]]'              => e($pay['paid_amount_words'] ?? ''),
            '[[FIELD:paid_percent]]'                   => e($pay['paid_percent'] ?? '10'),
            '[[FIELD:further_amount]]'                 => e($pay['further_amount'] ?? '0'),
            '[[FIELD:further_amount_words]]'           => e($pay['further_amount_words'] ?? ''),
            '[[FIELD:further_percent]]'                => e($pay['further_percent'] ?? '15'),
            '[[FIELD:milestone_25_amount]]'            => e($pay['milestone_25_amount'] ?? '0'),
            '[[FIELD:milestone_25_words]]'             => e($pay['milestone_25_words'] ?? ''),
            '[[FIELD:remaining_balance]]'              => e($pay['remaining_balance'] ?? '0'),
            '[[FIELD:remaining_words]]'                => e($pay['remaining_words'] ?? ''),
        ];

        $html = strtr($activeTemplate->template_html, $replacements);

        if (!empty($docData['watermark_logo'])) {
            $html = str_replace('[[WATERMARK_LOGO]]', $docData['watermark_logo'], $html);
        } else {
            $html = preg_replace('/<div class="a4-watermark">.*?<\/div>/is', '', $html);
        }

        if ($forPdf) {
            $html = $this->inlineCompanyLogoForPdf($html, $docData['company_model'] ?? null, $docData['watermark_logo'] ?? null);
        }

        return [
            'html'                    => $html,
            'used_finalized_template' => true,
        ];
    }

    // ========================================================
    // 8. SANITIZERS & FORMATTER HELPERS
    // ========================================================

    private function stripModelsFromDocData(array $docData): array
    {
        unset($docData['company_model'], $docData['branch_model'], $docData['header_html']);
        return $docData;
    }

    private function inlineCompanyLogoForPdf(string $html, ?Company $company, ?string $base64Logo): string
    {
        if (!$company || empty($company->company_logo) || empty($base64Logo)) {
            return $html;
        }
        $assetUrl = asset($company->company_logo);
        return str_replace($assetUrl, $base64Logo, $html);
    }

    private function sanitizeAgreementHtml(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/\scontenteditable\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/\sspellcheck\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

        return trim($clean);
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

    private function extractSeriesNumber(string $refNo, int $fallback = 0): int
    {
        $parts = explode('/', trim($refNo));
        if (isset($parts[2]) && preg_match('/(\d+)/', $parts[2], $m)) {
            return (int) $m[1];
        }
        if ($fallback > 0) {
            return $fallback;
        }
        return (int) (CustomerAllotment::withoutGlobalScope('tenant_company_scope')->max('series_no') ?? 0) + 1;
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

    private function numberToRupeesIndianWords(float $amount): string
    {
        $no = (int) floor(abs($amount));
        $paise = (int) round((abs($amount) - $no) * 100);

        if ($no === 0 && $paise === 0) {
            return 'Rupees Zero Only';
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

        $convertInt = function (int $num) use (&$convertInt, $words, $twoDigits): string {
            $segments = [];
            $crore = (int) floor($num / 10000000);
            $num %= 10000000;
            if ($crore > 0) {
                $segments[] = $convertInt($crore) . ' Crore';
            }

            $lakh = (int) floor($num / 100000);
            $num %= 100000;
            if ($lakh > 0) {
                $segments[] = $twoDigits($lakh) . ' Lakh';
            }

            $thousand = (int) floor($num / 1000);
            $num %= 1000;
            if ($thousand > 0) {
                $segments[] = $twoDigits($thousand) . ' Thousand';
            }

            $hundred = (int) floor($num / 100);
            $num %= 100;
            if ($hundred > 0) {
                $segments[] = $words[$hundred] . ' Hundred';
            }

            if ($num > 0) {
                $segments[] = $twoDigits($num);
            }

            return trim(implode(' ', $segments));
        };

        $text = 'Rupees ' . $convertInt($no);
        if ($paise > 0) {
            $text .= ' and ' . $twoDigits($paise) . ' Paise';
        }

        return trim($text) . ' Only';
    }

    private function extractAllotmentFieldMap(array $docData): array
    {
        $comp = $docData['company'] ?? [];
        $sigs = $docData['signatories'] ?? [];
        $cust = $docData['customer'] ?? [];
        $prop = $docData['property'] ?? [];
        $pay  = $docData['payments'] ?? [];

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

        $chargeDisplay  = !empty($prop['charge_name']) ? '(' . $prop['charge_name'] . '), ' : '';
        $typeCatDisplay = !empty($prop['type_category_display']) ? $prop['type_category_display'] . ', ' : '';

        return [
            'ref_no'                         => ['value' => (string) ($docData['ref_no'] ?? ''), 'is_html' => false],
            'allotment_date'                 => ['value' => (string) ($docData['allotment_date'] ?? ''), 'is_html' => false],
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
            'customer_mobile'                => ['value' => (string) ($cust['mobile'] ?? ''), 'is_html' => false],
            'unit_descriptor'                => ['value' => (string) ($prop['unit_descriptor'] ?? ''), 'is_html' => false],
            'plot_numbers'                   => ['value' => (string) ($prop['plot_numbers'] ?? ''), 'is_html' => false],
            'khata_no'                       => ['value' => (string) ($prop['khata_no'] ?? ''), 'is_html' => false],
            'khesra_no'                      => ['value' => (string) ($prop['khesra_no'] ?? ''), 'is_html' => false],
            'project_name'                   => ['value' => (string) ($prop['project_name'] ?? ''), 'is_html' => false],
            'phase_name'                     => ['value' => (string) ($prop['phase_name'] ?? ''), 'is_html' => false],
            'plot_dimensions'                => ['value' => (string) ($prop['plot_dimensions'] ?? ''), 'is_html' => false],
            'total_area'                     => ['value' => (string) ($prop['total_area'] ?? ''), 'is_html' => false],
            'charge_badge'                   => ['value' => $chargeDisplay, 'is_html' => false],
            'type_category_badge'            => ['value' => $typeCatDisplay, 'is_html' => false],
            'road_width'                     => ['value' => (string) ($prop['road_width'] ?? '20 Feet'), 'is_html' => false],
            'phase_location'                 => ['value' => (string) ($prop['phase_location'] ?? ''), 'is_html' => false],
            'passbook_no'                    => ['value' => (string) ($prop['passbook_no'] ?? ''), 'is_html' => false],
            'booking_date'                   => ['value' => (string) ($prop['booking_date'] ?? ''), 'is_html' => false],
            'net_payable'                    => ['value' => (string) ($prop['net_payable'] ?? '0'), 'is_html' => false],
            'net_payable_words'              => ['value' => (string) ($prop['net_payable_words'] ?? ''), 'is_html' => false],
            'paid_amount'                    => ['value' => (string) ($pay['paid_amount'] ?? '0'), 'is_html' => false],
            'paid_amount_words'              => ['value' => (string) ($pay['paid_amount_words'] ?? ''), 'is_html' => false],
            'paid_percent'                   => ['value' => (string) ($pay['paid_percent'] ?? '10'), 'is_html' => false],
            'further_amount'                 => ['value' => (string) ($pay['further_amount'] ?? '0'), 'is_html' => false],
            'further_amount_words'           => ['value' => (string) ($pay['further_amount_words'] ?? ''), 'is_html' => false],
            'further_percent'                => ['value' => (string) ($pay['further_percent'] ?? '15'), 'is_html' => false],
            'milestone_25_amount'            => ['value' => (string) ($pay['milestone_25_amount'] ?? '0'), 'is_html' => false],
            'milestone_25_words'             => ['value' => (string) ($pay['milestone_25_words'] ?? ''), 'is_html' => false],
            'remaining_balance'              => ['value' => (string) ($pay['remaining_balance'] ?? '0'), 'is_html' => false],
            'remaining_words'                => ['value' => (string) ($pay['remaining_words'] ?? ''), 'is_html' => false],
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
