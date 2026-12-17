<?php

namespace App\Services;

use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class LedgerRegisterService
{
    /**
     * Resolve Date / Month filters with all 4 cases:
     * 1. All blank -> All Time
     * 2. Only From -> From till Today / Current Month end
     * 3. Only To   -> First Entry till To
     * 4. Both      -> Strict [From, To]
     */
    public function resolvePeriod(array $filters): array
    {
        $dateFrom  = trim((string) ($filters['date_from'] ?? ''));
        $dateTo    = trim((string) ($filters['date_to'] ?? ''));
        $monthFrom = trim((string) ($filters['month_from'] ?? ''));
        $monthTo   = trim((string) ($filters['month_to'] ?? ''));

        if ($dateFrom !== '' || $dateTo !== '') {
            $fromCarbon = $dateFrom !== '' ? Carbon::parse($dateFrom)->startOfDay() : null;
            $toCarbon   = $dateTo !== '' ? Carbon::parse($dateTo)->endOfDay() : now()->endOfDay();

            if ($fromCarbon && $fromCarbon->gt($toCarbon)) {
                throw new InvalidArgumentException('Date From cannot be greater than Date To.');
            }

            if ($fromCarbon && $dateTo !== '') {
                $label = $fromCarbon->format('d M Y') . ' to ' . $toCarbon->format('d M Y');
            } elseif ($fromCarbon) {
                $label = $fromCarbon->format('d M Y') . ' to ' . now()->format('d M Y');
            } else {
                $label = 'Up to ' . $toCarbon->format('d M Y');
            }

            return [
                'is_all_time'  => false,
                'date_from'    => $fromCarbon ? $fromCarbon->toDateString() : null,
                'date_to'      => $toCarbon->toDateString(),
                'period_label' => $label,
            ];
        }

        if ($monthFrom !== '' || $monthTo !== '') {
            $fromCarbon = $monthFrom !== ''
                ? Carbon::createFromFormat('Y-m', substr($monthFrom, 0, 7))->startOfMonth()
                : null;
            $toCarbon = $monthTo !== ''
                ? Carbon::createFromFormat('Y-m', substr($monthTo, 0, 7))->endOfMonth()
                : now()->endOfMonth();

            if ($fromCarbon && $fromCarbon->gt($toCarbon)) {
                throw new InvalidArgumentException('Month From cannot be greater than Month To.');
            }

            if ($fromCarbon && $monthTo !== '') {
                $label = $fromCarbon->format('M Y') . ' to ' . $toCarbon->format('M Y');
            } elseif ($fromCarbon) {
                $label = $fromCarbon->format('M Y') . ' to ' . now()->format('M Y');
            } else {
                $label = 'Up to ' . $toCarbon->format('M Y');
            }

            return [
                'is_all_time'  => false,
                'date_from'    => $fromCarbon ? $fromCarbon->toDateString() : null,
                'date_to'      => $toCarbon->toDateString(),
                'period_label' => $label,
            ];
        }

        return [
            'is_all_time'  => true,
            'date_from'    => null,
            'date_to'      => null,
            'period_label' => 'All Time (Till ' . now()->format('d M Y') . ')',
        ];
    }

    /**
     * Dropdown: Head of Accounts (filtered by company_id if provided, else all companies).
     */
    public function getHeadOfAccounts(?int $companyId, string $search = ''): array
    {
        $query = DB::table('ledgers as l')
            ->leftJoin('companies as c', 'l.company_id', '=', 'c.id')
            ->whereRaw('LOWER(COALESCE(l.status, "active")) = ?', ['active']);

        if (Schema::hasColumn('ledgers', 'deleted_at')) {
            $query->whereNull('l.deleted_at');
        }
        if ($companyId !== null) {
            $query->where('l.company_id', $companyId);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('l.ledger_name', 'LIKE', "%{$search}%")
                    ->orWhere('l.ledger_code', 'LIKE', "%{$search}%");
            });
        }

        return $query
            ->orderBy('l.ledger_name', 'asc')
            ->limit(100)
            ->get(['l.id', 'l.company_id', 'l.ledger_name', 'l.ledger_code', 'c.company_code'])
            ->map(function ($r) use ($companyId) {
                $compTag = ($companyId === null && !empty($r->company_code)) ? " [{$r->company_code}]" : '';
                return [
                    'id'          => (int) $r->id,
                    'company_id'  => $r->company_id ? (int) $r->company_id : null,
                    'ledger_code' => $r->ledger_code,
                    'ledger_name' => $r->ledger_name,
                    'text'        => "{$r->ledger_name} ({$r->ledger_code}){$compTag}",
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Dropdown: Child Ledgers strictly dependent on Head of Account ID.
     */
    public function getChildLedgers(int $headOfAccountId): array
    {
        $query = DB::table('tbl_ledgers')
            ->where('head_of_account_id', $headOfAccountId)
            ->whereRaw('LOWER(COALESCE(status, "active")) = ?', ['active']);

        if (Schema::hasColumn('tbl_ledgers', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query
            ->orderBy('ledger_name', 'asc')
            ->get(['id', 'ledger_name', 'ledger_code'])
            ->map(fn($r) => [
                'id'   => (int) $r->id,
                'text' => "{$r->ledger_name} ({$r->ledger_code})",
            ])
            ->values()
            ->all();
    }

    /**
     * Unified Person Search — strictly driven by debit_vouchers (distinct paid_to)
     * Scoped by Company -> Head of Account -> Child Ledger, with 20-per-page pagination.
     */
    public function searchPersons(
        ?int $companyId,
        ?int $headOfAccountId = null,
        ?int $childLedgerId = null,
        string $search = '',
        int $page = 1,
        int $perPage = 20
    ): array {
        $page    = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $search  = trim($search);

        $dvQuery = DB::table('debit_vouchers')
            ->whereNull('deleted_at')
            ->whereNotNull('paid_to')
            ->where('paid_to', '!=', '');

        if ($companyId !== null) {
            $dvQuery->where('company_id', $companyId);
        }

        if ($headOfAccountId !== null) {
            $hoa = DB::table('ledgers')->where('id', $headOfAccountId)->first(['id', 'ledger_name', 'ledger_code']);
            if (!$hoa) {
                return ['results' => [], 'more' => false, 'total' => 0];
            }

            $hoaCode  = trim((string) $hoa->ledger_code);
            $hoaLabel = trim((string) $hoa->ledger_name) . " ({$hoaCode})";
            $childIds = DB::table('tbl_ledgers')->where('head_of_account_id', $hoa->id)->pluck('id')->all();

            $dvQuery->where(function ($q) use ($hoaCode, $hoaLabel, $childIds) {
                $q->where('head_of_account', $hoaCode)
                    ->orWhere('head_of_account', $hoaLabel)
                    ->orWhere('head_of_account', 'LIKE', "%({$hoaCode})%");
                if (!empty($childIds)) {
                    $q->orWhereIn('tbl_ledger_id', $childIds);
                }
            });
        }

        if ($childLedgerId !== null) {
            $dvQuery->where('tbl_ledger_id', $childLedgerId);
        }

        $rawPaidToList = $dvQuery->distinct()->pluck('paid_to');

        $uniqueCodesByUpper = [];
        foreach ($rawPaidToList as $rawVal) {
            $code = $this->extractCodeFromPaidTo((string) $rawVal);
            if ($code === '') {
                continue;
            }
            $upper = strtoupper($code);
            if (!isset($uniqueCodesByUpper[$upper])) {
                $uniqueCodesByUpper[$upper] = $code;
            }
        }

        // Agar TDS Child Ledger selected hai to member_commission_payouts + paid_tds_member JSON wale sabhi members dropdown me aayenge
        if ($childLedgerId !== null && $this->isTdsChildLedger($childLedgerId)) {
            if (Schema::hasTable('member_commission_payouts')) {
                $tdsMemberCodes = DB::table('member_commission_payouts')
                    ->whereIn('payout_type', ['commission', 'advance'])
                    ->where('tds_amount', '>', 0)
                    ->when($companyId !== null, fn($qb) => $qb->where('company_id', $companyId))
                    ->distinct()
                    ->pluck('member_id');

                foreach ($tdsMemberCodes as $mCode) {
                    $c = trim((string) $mCode);
                    if ($c !== '' && !isset($uniqueCodesByUpper[strtoupper($c)])) {
                        $uniqueCodesByUpper[strtoupper($c)] = $c;
                    }
                }
            }

            if (Schema::hasColumn('debit_vouchers', 'paid_tds_member')) {
                $jsonRows = DB::table('debit_vouchers')
                    ->whereNull('deleted_at')
                    ->whereNotNull('paid_tds_member')
                    ->when($companyId !== null, fn($qb) => $qb->where('company_id', $companyId))
                    ->pluck('paid_tds_member');

                foreach ($jsonRows as $rawJson) {
                    $decoded = is_string($rawJson) ? json_decode($rawJson, true) : (is_array($rawJson) ? $rawJson : null);
                    if (!is_array($decoded)) {
                        continue;
                    }
                    foreach (array_keys($decoded) as $mKey) {
                        $c = trim((string) $mKey);
                        if ($c !== '' && !isset($uniqueCodesByUpper[strtoupper($c)])) {
                            $uniqueCodesByUpper[strtoupper($c)] = $c;
                        }
                    }
                }
            }
        }

        if (
            $headOfAccountId === null && $childLedgerId === null
            && Schema::hasTable('receipt_vouchers') && Schema::hasTable('customers')
        ) {
            $rvCustCodes = DB::table('receipt_vouchers as rv')
                ->join('customers as c', 'c.id', '=', 'rv.customer_id')
                ->whereNull('rv.deleted_at')
                ->whereNull('c.deleted_at')
                ->when($companyId !== null, fn($qb) => $qb->where('rv.company_id', $companyId))
                ->distinct()
                ->pluck('c.customer_id');

            foreach ($rvCustCodes as $custCode) {
                $c = trim((string) $custCode);
                if ($c !== '' && !isset($uniqueCodesByUpper[strtoupper($c)])) {
                    $uniqueCodesByUpper[strtoupper($c)] = $c;
                }
            }
        }

        if (empty($uniqueCodesByUpper)) {
            return ['results' => [], 'more' => false, 'total' => 0];
        }

        $codes           = array_values($uniqueCodesByUpper);
        $resolvedByUpper = [];

        $registerEntity = function (string $upperKey, string $type, string $roleLabel, string $code, string $name) use (&$resolvedByUpper) {
            if (isset($resolvedByUpper[$upperKey])) {
                return;
            }
            $cleanName = trim($name);
            $text = ($cleanName !== '' && strtoupper($cleanName) !== strtoupper($code))
                ? "{$cleanName} ({$code}) [{$roleLabel}]"
                : "{$code} [{$roleLabel}]";

            $resolvedByUpper[$upperKey] = [
                'id'   => "{$type}|{$code}",
                'type' => $type,
                'code' => $code,
                'name' => $cleanName !== '' ? $cleanName : $code,
                'text' => $text,
            ];
        };

        if (Schema::hasTable('adm_regist')) {
            foreach (DB::table('adm_regist')->whereIn('member_id', $codes)->get(['member_id', 'full_name']) as $r) {
                $registerEntity(strtoupper($r->member_id), 'employee', 'Employee', $r->member_id, (string) $r->full_name);
            }
        }

        if (Schema::hasTable('members')) {
            foreach (DB::table('members')->whereIn('member_id', $codes)->get(['member_id', 'member_name']) as $r) {
                $registerEntity(strtoupper($r->member_id), 'member', 'Member', $r->member_id, (string) $r->member_name);
            }
        }

        if (Schema::hasTable('customers')) {
            $custRows = DB::table('customers')
                ->where(function ($q) use ($codes) {
                    $q->whereIn('customer_id', $codes)
                        ->orWhereIn('customer_code', $codes);
                })
                ->get(['customer_id', 'customer_code', 'customer_name']);

            foreach ($custRows as $r) {
                if (!empty($r->customer_id) && isset($uniqueCodesByUpper[strtoupper($r->customer_id)])) {
                    $registerEntity(strtoupper($r->customer_id), 'customer', 'Customer', $r->customer_id, (string) $r->customer_name);
                }
                if (!empty($r->customer_code) && isset($uniqueCodesByUpper[strtoupper($r->customer_code)])) {
                    $registerEntity(strtoupper($r->customer_code), 'customer', 'Customer', $r->customer_id ?: $r->customer_code, (string) $r->customer_name);
                }
            }
        }

        if (Schema::hasTable('landowners')) {
            foreach (DB::table('landowners')->whereIn('land_owner_id', $codes)->get(['land_owner_id', 'land_owner_name']) as $r) {
                $registerEntity(strtoupper($r->land_owner_id), 'landowner', 'Landowner', $r->land_owner_id, (string) $r->land_owner_name);
            }
        }

        if (Schema::hasTable('agents')) {
            foreach (DB::table('agents')->whereIn('agent_id', $codes)->get(['agent_id', 'full_name']) as $r) {
                $registerEntity(strtoupper($r->agent_id), 'agent', 'Agent', $r->agent_id, (string) $r->full_name);
            }
        }

        if (Schema::hasTable('vendors')) {
            foreach (DB::table('vendors')->whereIn('vendor_id', $codes)->get(['vendor_id', 'full_name']) as $r) {
                $registerEntity(strtoupper($r->vendor_id), 'vendor', 'Vendor', $r->vendor_id, (string) $r->full_name);
            }
        }

        if (Schema::hasTable('directors')) {
            foreach (DB::table('directors')->whereIn('director_id', $codes)->get(['director_id', 'full_name']) as $r) {
                $registerEntity(strtoupper($r->director_id), 'director', 'Director', $r->director_id, (string) $r->full_name);
            }
        }

        if (Schema::hasTable('super_admins')) {
            foreach (DB::table('super_admins')->whereIn('ceo_id', $codes)->get(['ceo_id', 'full_name']) as $r) {
                $registerEntity(strtoupper($r->ceo_id), 'ceo', 'CEO', $r->ceo_id, (string) $r->full_name);
            }
        }

        if (Schema::hasTable('companies')) {
            $compRows = DB::table('companies')
                ->where(function ($q) use ($codes) {
                    $q->whereIn('company_code', $codes)
                        ->orWhereIn('company_name', $codes);
                })
                ->get(['company_code', 'company_name']);

            foreach ($compRows as $r) {
                $cCode = trim((string) ($r->company_code ?? ''));
                $cName = trim((string) ($r->company_name ?? ''));
                if ($cCode !== '' && isset($uniqueCodesByUpper[strtoupper($cCode)])) {
                    $registerEntity(strtoupper($cCode), 'company', 'Company', $cCode, $cName);
                }
                if ($cName !== '' && isset($uniqueCodesByUpper[strtoupper($cName)])) {
                    $registerEntity(strtoupper($cName), 'company', 'Company', $cName, $cName);
                }
            }
        }

        if (Schema::hasTable('branches') && Schema::hasColumn('branches', 'branch_name')) {
            $hasBrCode = Schema::hasColumn('branches', 'branch_code');
            $brQuery   = DB::table('branches')->where(function ($q) use ($codes, $hasBrCode) {
                $q->whereIn('branch_name', $codes);
                if ($hasBrCode) {
                    $q->orWhereIn('branch_code', $codes);
                }
            });
            $brCols = $hasBrCode ? ['branch_code', 'branch_name'] : ['branch_name'];

            foreach ($brQuery->get($brCols) as $r) {
                $bName = trim((string) ($r->branch_name ?? ''));
                $bCode = $hasBrCode ? trim((string) ($r->branch_code ?? '')) : '';
                if ($bCode !== '' && isset($uniqueCodesByUpper[strtoupper($bCode)])) {
                    $registerEntity(strtoupper($bCode), 'branch', 'Branch', $bCode, $bName);
                }
                if ($bName !== '' && isset($uniqueCodesByUpper[strtoupper($bName)])) {
                    $registerEntity(strtoupper($bName), 'branch', 'Branch', $bName, $bName);
                }
            }
        }

        foreach ($uniqueCodesByUpper as $upperKey => $origCode) {
            if (!isset($resolvedByUpper[$upperKey])) {
                $registerEntity($upperKey, 'other', 'Other', $origCode, $origCode);
            }
        }

        $items = array_values($resolvedByUpper);
        if ($search !== '') {
            $items = array_values(array_filter($items, function ($item) use ($search) {
                return stripos($item['text'], $search) !== false
                    || stripos($item['code'], $search) !== false
                    || stripos($item['name'], $search) !== false;
            }));
        }

        usort($items, fn($a, $b) => strcasecmp($a['name'], $b['name']));

        $total  = count($items);
        $offset = ($page - 1) * $perPage;
        $slice  = array_slice($items, $offset, $perPage);
        $more   = ($offset + $perPage) < $total;

        return [
            'results' => array_values($slice),
            'more'    => $more,
            'total'   => $total,
        ];
    }

    /**
     * Master Report Generator
     */
    public function generateReport(array $params): array
    {
        $companyId       = !empty($params['company_id']) ? (int) $params['company_id'] : null;
        $headOfAccountId = !empty($params['head_of_account_id']) ? (int) $params['head_of_account_id'] : null;
        $childLedgerId   = ($headOfAccountId && !empty($params['tbl_ledger_id'])) ? (int) $params['tbl_ledger_id'] : null;
        $personParam     = trim((string) ($params['person'] ?? ''));

        $personType = '';
        $personCode = '';
        if ($personParam !== '') {
            if (str_contains($personParam, '|')) {
                [$personType, $personCode] = explode('|', $personParam, 2);
                $personType = strtolower(trim($personType));
                $personCode = trim($personCode);
            } else {
                $personCode = $personParam;
                $personType = 'general';
            }
        }

        $period = $this->resolvePeriod($params);

        // Determine Report Mode
        if ($personCode !== '') {
            // Commission Register: strictly when HOA + Commission Child Ledger + Person are ALL selected
            if ($headOfAccountId !== null && $childLedgerId !== null && $this->isCommissionChildLedger($childLedgerId)) {
                return $this->buildCommissionRegisterReport($personType, $personCode, $companyId, $headOfAccountId, $childLedgerId, $period);
            }

            if ($headOfAccountId !== null && $childLedgerId !== null && $this->isTdsChildLedger($childLedgerId)) {
                return $this->buildTdsRegisterReport($personType, $personCode, $companyId, $headOfAccountId, $childLedgerId, $period);
            }

            if ($personType === 'landowner') {
                return $this->buildLandownerOrAgentReport('landowner', $personCode, $companyId, $headOfAccountId, $childLedgerId, $period);
            }
            if ($personType === 'agent') {
                return $this->buildLandownerOrAgentReport('agent', $personCode, $companyId, $headOfAccountId, $childLedgerId, $period);
            }
            if ($personType === 'customer') {
                return $this->buildCustomerLedgerReport($personCode, $companyId, $period);
            }
            return $this->buildGeneralPersonReport($personType, $personCode, $companyId, $headOfAccountId, $childLedgerId, $period);
        }

        if ($childLedgerId !== null) {
            return $this->buildChildLedgerReport($headOfAccountId, $childLedgerId, $companyId, $period);
        }

        if ($headOfAccountId !== null) {
            return $this->buildHeadOfAccountReport($headOfAccountId, $companyId, $period);
        }

        return $this->buildAllExpenseRegister($companyId, $period);
    }

    private function isCommissionChildLedger(int $childLedgerId): bool
    {
        $child = DB::table('tbl_ledgers')->where('id', $childLedgerId)->first(['ledger_name']);
        if (!$child) {
            return false;
        }
        $name = strtolower(trim((string) ($child->ledger_name ?? '')));
        return str_contains($name, 'commission')
            && !str_contains($name, 'tds')
            && !str_contains($name, 'site visit');
    }

    private function isTdsChildLedger(int $childLedgerId): bool
    {
        $child = DB::table('tbl_ledgers')->where('id', $childLedgerId)->first(['ledger_name']);
        if (!$child) {
            return false;
        }
        $name = strtolower(trim((string) ($child->ledger_name ?? '')));
        return str_contains($name, 'tds') || str_contains($name, 't.d.s');
    }

    /**
     * Fetch ALL TDS payment vouchers applicable to a specific member:
     * 1. Direct Member TDS DVs (paid_to matches member + TDS ledger, no paid_tds_member JSON)
     * 2. Vendor / Non-Member TDS DVs where paid_tds_member JSON includes this member_id
     *    (normalized to that member's exact allocated tds_amount & dv_no)
     */
    private function fetchMemberTdsPaymentVouchers(
        string $personCode,
        ?int $companyId,
        array $period,
        array $excludeDvIds = []
    ) {
        $hasJsonCol = Schema::hasColumn('debit_vouchers', 'paid_tds_member');
        $targetUpper = strtoupper(trim($personCode));

        $query = DB::table('debit_vouchers as dv')
            ->leftJoin('tbl_ledgers as tl', 'tl.id', '=', 'dv.tbl_ledger_id')
            ->whereNull('dv.deleted_at')
            ->where(function ($outer) use ($personCode, $hasJsonCol) {
                // Case 1: Direct Member TDS DV
                $outer->where(function ($direct) use ($personCode) {
                    $direct->where(function ($p) use ($personCode) {
                        $p->where('dv.paid_to', $personCode)
                            ->orWhere('dv.paid_to', 'LIKE', "%{$personCode}%");
                    })->where(function ($l) {
                        $l->whereRaw("LOWER(COALESCE(tl.ledger_name, '')) LIKE '%tds%'")
                            ->orWhereRaw("LOWER(COALESCE(dv.head_of_account, '')) LIKE '%tds%'");
                    });
                });

                // Case 2: Vendor / Consolidated TDS DV with paid_tds_member JSON
                if ($hasJsonCol) {
                    $outer->orWhere(function ($jsonQ) use ($personCode) {
                        $jsonQ->whereNotNull('dv.paid_tds_member')
                            ->where('dv.paid_tds_member', 'LIKE', '%"' . $personCode . '"%');
                    });
                }
            })
            ->orderBy('dv.company_id', 'asc')
            ->orderByRaw("COALESCE(CAST(NULLIF(REGEXP_REPLACE(COALESCE(dv.dv_no, ''), '[^0-9]', ''), '') AS UNSIGNED), 0) ASC")
            ->orderBy('dv.dv_no', 'asc')
            ->orderBy('dv.id', 'asc');

        if (!empty($excludeDvIds)) {
            $query->whereNotIn('dv.id', $excludeDvIds);
        }
        if ($companyId !== null) {
            $query->where('dv.company_id', $companyId);
        }
        if (!$period['is_all_time']) {
            if (!empty($period['date_from'])) {
                $query->whereDate('dv.voucher_date', '>=', $period['date_from']);
            }
            if (!empty($period['date_to'])) {
                $query->whereDate('dv.voucher_date', '<=', $period['date_to']);
            }
        }

        $rawRows = $query->select('dv.*', 'tl.ledger_name as _child_ledger_name')->get();
        $normalized = [];

        foreach ($rawRows as $dv) {
            $rawJson = $hasJsonCol ? ($dv->paid_tds_member ?? null) : null;
            $decoded = is_string($rawJson) ? json_decode($rawJson, true) : (is_array($rawJson) ? $rawJson : null);

            if (is_array($decoded) && !empty($decoded)) {
                // Find matching member key case-insensitively inside paid_tds_member JSON
                $matchedEntry = null;
                foreach ($decoded as $mKey => $entryVal) {
                    if (strtoupper(trim((string) $mKey)) === $targetUpper) {
                        $matchedEntry = $entryVal;
                        break;
                    }
                }

                if ($matchedEntry === null) {
                    continue;
                }

                // Support both {"dv_no": "...", "tds_amount": 150} and [{"dv_no": "...", "tds_amount": 150}]
                $entries = (isset($matchedEntry['tds_amount']) || isset($matchedEntry['dv_no']))
                    ? [$matchedEntry]
                    : (is_array($matchedEntry) ? $matchedEntry : []);

                foreach ($entries as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $amt = round((float) ($item['tds_amount'] ?? 0), 2);
                    if ($amt <= 0) {
                        continue;
                    }

                    $cloned = clone $dv;
                    $cloned->amount = $amt;
                    if (!empty($item['dv_no'])) {
                        $cloned->dv_no = (string) $item['dv_no'];
                    }
                    $normalized[] = $cloned;
                }
                continue;
            }

            // Direct Member TDS DV (paid_tds_member is null/empty)
            $ledgerText = strtolower(trim((string) ($dv->_child_ledger_name ?? '') . ' ' . (string) ($dv->head_of_account ?? '')));
            if (!str_contains($ledgerText, 'tds')) {
                continue;
            }

            $paidCode = strtoupper($this->extractCodeFromPaidTo((string) ($dv->paid_to ?? '')));
            if ($paidCode !== $targetUpper && stripos((string) ($dv->paid_to ?? ''), $personCode) === false) {
                continue;
            }

            $normalized[] = $dv;
        }

        return collect($normalized);
    }

    // =========================================================================
    // 1. ALL EXPENSE REGISTER (No HOA, No Ledger, No Person)
    // =========================================================================
    private function buildAllExpenseRegister(?int $companyId, array $period): array
    {
        $vouchers = $this->queryDebitVouchers($companyId, null, null, null, $period);
        $lookups  = $this->buildLookups($vouchers);

        $grouped = $vouchers->groupBy('company_id');
        $blocks  = [];

        foreach ($grouped as $cId => $items) {
            $company  = $this->resolveCompanyMeta((int) $cId);
            $rows     = [];
            $cashSum  = 0.00;
            $bankSum  = 0.00;
            $grandSum = 0.00;
            $sl       = 1;

            foreach ($items as $v) {
                $row = $this->formatStandardVoucherRow($v, $sl++, $lookups);
                if (!$row['is_excluded']) {
                    $cashSum  += $row['cash_amount'];
                    $bankSum  += $row['bank_amount'];
                    $grandSum += $row['amount'];
                }
                $rows[] = $row;
            }

            $blocks[] = [
                'company_id'    => (int) $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'rows'          => $rows,
                'totals'        => [
                    'cash'  => round($cashSum, 2),
                    'bank'  => round($bankSum, 2),
                    'total' => round($grandSum, 2),
                    'count' => count($rows),
                ],
            ];
        }

        return [
            'meta' => [
                'report_type'  => 'all_expense',
                'report_title' => 'ALL EXPENSE REGISTER',
                'subtitle'     => $companyId ? ($blocks[0]['company']['company_name'] ?? 'Selected Company') : 'All Companies',
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // 2. HEAD OF ACCOUNT LEDGER (Company -> Child Ledgers -> Vouchers)
    // =========================================================================
    private function buildHeadOfAccountReport(int $hoaId, ?int $companyId, array $period): array
    {
        $hoa = DB::table('ledgers')->where('id', $hoaId)->first(['id', 'company_id', 'ledger_name', 'ledger_code']);
        if (!$hoa) {
            throw new InvalidArgumentException('Selected Head of Account was not found.');
        }

        $vouchers = $this->queryDebitVouchers($companyId, $hoa, null, null, $period);
        $lookups  = $this->buildLookups($vouchers);

        $blocks = [];
        foreach ($vouchers->groupBy('company_id') as $cId => $compItems) {
            $company      = $this->resolveCompanyMeta((int) $cId);
            $ledgerGroups = [];
            $compCash     = 0.00;
            $compBank     = 0.00;
            $compTotal    = 0.00;

            foreach ($compItems->groupBy(fn($v) => (int) ($v->tbl_ledger_id ?? 0)) as $lId => $lItems) {
                $childMeta = $lookups['child_ledgers'][$lId] ?? null;
                $lName     = $childMeta ? $childMeta->ledger_name : 'General / Unassigned Ledger';
                $lCode     = $childMeta ? ($childMeta->ledger_code ?? '') : '';

                $rows   = [];
                $lCash  = 0.00;
                $lBank  = 0.00;
                $lTotal = 0.00;
                $sl     = 1;

                foreach ($lItems as $v) {
                    $row = $this->formatStandardVoucherRow($v, $sl++, $lookups);
                    if (!$row['is_excluded']) {
                        $lCash  += $row['cash_amount'];
                        $lBank  += $row['bank_amount'];
                        $lTotal += $row['amount'];
                    }
                    $rows[] = $row;
                }

                $compCash  += $lCash;
                $compBank  += $lBank;
                $compTotal += $lTotal;

                $ledgerGroups[] = [
                    'ledger_id'   => $lId,
                    'ledger_name' => $lName,
                    'ledger_code' => $lCode,
                    'rows'        => $rows,
                    'totals'      => [
                        'cash'  => round($lCash, 2),
                        'bank'  => round($lBank, 2),
                        'total' => round($lTotal, 2),
                        'count' => count($rows),
                    ],
                ];
            }

            $blocks[] = [
                'company_id'    => (int) $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'ledgers'       => $ledgerGroups,
                'totals'        => [
                    'cash'  => round($compCash, 2),
                    'bank'  => round($compBank, 2),
                    'total' => round($compTotal, 2),
                ],
            ];
        }

        return [
            'meta' => [
                'report_type'  => 'head_of_account',
                'report_title' => 'HEAD OF ACCOUNT LEDGER',
                'subtitle'     => "{$hoa->ledger_name} ({$hoa->ledger_code})",
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // 3. CHILD LEDGER REPORT (Company-wise Vouchers)
    // =========================================================================
    private function buildChildLedgerReport(int $hoaId, int $childId, ?int $companyId, array $period): array
    {
        $hoa   = DB::table('ledgers')->where('id', $hoaId)->first(['id', 'ledger_name', 'ledger_code']);
        $child = DB::table('tbl_ledgers')->where('id', $childId)->first(['id', 'ledger_name', 'ledger_code']);
        if (!$child) {
            throw new InvalidArgumentException('Selected Child Ledger was not found.');
        }

        $vouchers = $this->queryDebitVouchers($companyId, $hoa, $childId, null, $period);
        $lookups  = $this->buildLookups($vouchers);

        $blocks = [];
        foreach ($vouchers->groupBy('company_id') as $cId => $items) {
            $company  = $this->resolveCompanyMeta((int) $cId);
            $rows     = [];
            $cashSum  = 0.00;
            $bankSum  = 0.00;
            $grandSum = 0.00;
            $sl       = 1;

            foreach ($items as $v) {
                $row = $this->formatStandardVoucherRow($v, $sl++, $lookups);
                if (!$row['is_excluded']) {
                    $cashSum  += $row['cash_amount'];
                    $bankSum  += $row['bank_amount'];
                    $grandSum += $row['amount'];
                }
                $rows[] = $row;
            }

            $blocks[] = [
                'company_id'    => (int) $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'rows'          => $rows,
                'totals'        => [
                    'cash'  => round($cashSum, 2),
                    'bank'  => round($bankSum, 2),
                    'total' => round($grandSum, 2),
                    'count' => count($rows),
                ],
            ];
        }

        return [
            'meta' => [
                'report_type'  => 'child_ledger',
                'report_title' => 'LEDGER REGISTER',
                'subtitle'     => ($hoa ? "{$hoa->ledger_name} → " : '') . "{$child->ledger_name} ({$child->ledger_code})",
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // 4. GENERAL PERSON LEDGER (Employee, Member, Vendor, CEO, Director)
    // =========================================================================
    private function buildGeneralPersonReport(
        string $personType,
        string $personCode,
        ?int $companyId,
        ?int $hoaId,
        ?int $childId,
        array $period
    ): array {
        $hoa      = $hoaId ? DB::table('ledgers')->where('id', $hoaId)->first(['id', 'ledger_name', 'ledger_code']) : null;
        $vouchers = $this->queryDebitVouchers($companyId, $hoa, $childId, $personCode, $period);
        $lookups  = $this->buildLookups($vouchers);

        $personDisplay = $this->resolveSinglePersonLabel($personType, $personCode);

        $sectionMeta = [
            'salary'     => ['title' => 'Salary',               'type' => 'salary'],
            'tds'        => ['title' => 'TDS Payment',          'type' => 'standard'],
            'loan'       => ['title' => 'Advance / Loan',       'type' => 'standard'],
            'commission' => ['title' => 'Commission',           'type' => 'commission'],
            'site_visit' => ['title' => 'Site Visit',           'type' => 'standard'],
            'incentive'  => ['title' => 'Incentive',            'type' => 'standard'],
            'general'    => ['title' => 'Other / General Paid', 'type' => 'standard'],
        ];

        $blocks = [];
        foreach ($vouchers->groupBy('company_id') as $cId => $compItems) {
            $company   = $this->resolveCompanyMeta((int) $cId);
            $secBucket = [];
            $compCash  = 0.00;
            $compBank  = 0.00;
            $compTotal = 0.00;

            foreach ($compItems as $v) {
                $childObj    = $lookups['child_ledgers'][(int) ($v->tbl_ledger_id ?? 0)] ?? null;
                $ledgerLower = strtolower(trim((string) ($v->head_of_account ?? '') . ' ' . ($childObj->ledger_name ?? '')));

                if (str_contains($ledgerLower, 'salary')) {
                    $secKey = 'salary';
                } elseif (str_contains($ledgerLower, 'tds')) {
                    $secKey = 'tds';
                } elseif (str_contains($ledgerLower, 'site visit')) {
                    $secKey = 'site_visit';
                } elseif (str_contains($ledgerLower, 'incentive')) {
                    $secKey = 'incentive';
                } elseif ((int) ($v->is_employee_loan ?? 0) === 1 || (int) ($v->is_member_loan ?? 0) === 1 || str_contains($ledgerLower, 'advance') || str_contains($ledgerLower, 'loan')) {
                    $secKey = 'loan';
                } elseif (str_contains($ledgerLower, 'commission')) {
                    $secKey = 'commission';
                } else {
                    $secKey = 'general';
                }

                $secBucket[$secKey][] = $v;
            }

            $sections = [];
            foreach ($sectionMeta as $sKey => $sInfo) {
                if (empty($secBucket[$sKey])) {
                    continue;
                }

                $rows   = [];
                $sCash  = 0.00;
                $sBank  = 0.00;
                $sTotal = 0.00;
                $sl     = 1;

                foreach ($secBucket[$sKey] as $v) {
                    $row = $this->formatStandardVoucherRow($v, $sl++, $lookups);
                    if (!$row['is_excluded']) {
                        $sCash  += $row['cash_amount'];
                        $sBank  += $row['bank_amount'];
                        $sTotal += $row['amount'];
                    }
                    $rows[] = $row;
                }

                $compCash  += $sCash;
                $compBank  += $sBank;
                $compTotal += $sTotal;

                $sections[] = [
                    'key'    => $sKey,
                    'title'  => $sInfo['title'],
                    'type'   => $sInfo['type'],
                    'rows'   => $rows,
                    'totals' => [
                        'cash'  => round($sCash, 2),
                        'bank'  => round($sBank, 2),
                        'total' => round($sTotal, 2),
                        'count' => count($rows),
                    ],
                ];
            }

            $blocks[] = [
                'company_id'    => (int) $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'sections'      => $sections,
                'totals'        => [
                    'cash'  => round($compCash, 2),
                    'bank'  => round($compBank, 2),
                    'total' => round($compTotal, 2),
                ],
            ];
        }

        return [
            'meta' => [
                'report_type'  => 'person',
                'person_type'  => $personType,
                'report_title' => strtoupper($personType) . ' PAYMENT LEDGER',
                'subtitle'     => $personDisplay,
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // 5. COMMISSION REGISTER (HOA + Commission Ledger + Person -> Member/Vendor/etc.)
    // =========================================================================
    private function buildCommissionRegisterReport(
        string $personType,
        string $personCode,
        ?int $companyId,
        int $hoaId,
        int $childId,
        array $period
    ): array {
        $hoa   = DB::table('ledgers')->where('id', $hoaId)->first(['id', 'ledger_name', 'ledger_code']);
        $child = DB::table('tbl_ledgers')->where('id', $childId)->first(['id', 'ledger_name', 'ledger_code']);

        // 1. Fetch Commission Debit Vouchers (dv_no numeric ASC)
        $commVouchers = $this->queryDebitVouchers($companyId, $hoa, $childId, $personCode, $period);
        $commDvIds    = $commVouchers->pluck('id')->map(fn($id) => (int) $id)->all();

        // 2. Fetch member_commission_payouts rows linked to these Commission DVs
        $payoutByDvId = collect();
        if (!empty($commDvIds) && Schema::hasTable('member_commission_payouts')) {
            $payoutByDvId = DB::table('member_commission_payouts')
                ->whereIn('debit_voucher_id', $commDvIds)
                ->get()
                ->keyBy('debit_voucher_id');
        }

        // 3. Fetch ALL TDS Payment DVs for this person (Direct Member TDS + Vendor paid_tds_member JSON)
        $separateTdsVouchers = $this->fetchMemberTdsPaymentVouchers($personCode, $companyId, $period, $commDvIds);

        // Build staff lookups across both sets
        $lookups = $this->buildLookups($commVouchers->concat($separateTdsVouchers));

        // Group company IDs cleanly
        $allCompIds = $commVouchers->pluck('company_id')
            ->merge($separateTdsVouchers->pluck('company_id'))
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $commByComp = $commVouchers->groupBy(fn($v) => (int) ($v->company_id ?: 1));
        $tdsByComp  = $separateTdsVouchers->groupBy(fn($v) => (int) ($v->company_id ?: 1));

        $blocks = [];

        foreach ($allCompIds as $cId) {
            $company   = $this->resolveCompanyMeta($cId);
            $profile   = $this->resolveCommissionPersonProfile($personType, $personCode, $cId);
            $compComms = $commByComp->get($cId, collect());
            $compTds   = $tdsByComp->get($cId, collect());

            $combinedEvents = [];

            foreach ($compComms as $v) {
                $payout     = $payoutByDvId->get((int) $v->id);
                $st         = strtolower((string) ($v->status ?? 'pending'));
                $payoutSt   = $payout ? strtolower((string) ($payout->status ?? 'active')) : 'active';
                $isExcluded = in_array($st, ['cancelled', 'rejected', 'inactive'], true)
                    || in_array($payoutSt, ['cancelled', 'rejected', 'inactive'], true);

                $isCash = strtoupper(trim((string) ($v->payment_mode ?? ''))) === 'CASH';

                $netAmt = $payout
                    ? round((float) ($payout->amount_paid ?? 0), 2)
                    : round((float) ($v->amount ?? 0), 2);

                $tdsAmt = ($payout && (float) ($payout->tds_amount ?? 0) > 0)
                    ? round((float) $payout->tds_amount, 2)
                    : round((float) ($v->tds_amount ?? 0), 2);

                $grossAmt = ($payout && (float) ($payout->gross_commission ?? 0) > 0)
                    ? round((float) $payout->gross_commission, 2)
                    : ((float) ($v->gross_amount ?? 0) > 0
                        ? round((float) $v->gross_amount, 2)
                        : round($netAmt + $tdsAmt, 2));

                $advCut = $payout
                    ? round((float) ($payout->advance_cut ?? 0), 2)
                    : round((float) ($v->commission_cut_amount ?? 0), 2);

                $apprId = trim((string) ($v->approved_by ?? ''));

                $combinedEvents[] = [
                    'sort_dv_num'      => $this->extractNumericDv($v->dv_no),
                    'sort_dv_str'      => (string) ($v->dv_no ?? ''),
                    'sort_id'          => (int) $v->id,
                    'id'               => (int) $v->id,
                    'voucher_date'     => $v->voucher_date ? Carbon::parse($v->voucher_date)->format('d-M-Y') : '-',
                    'dv_no'            => (string) ($v->dv_no ?? '-'),
                    'net_commission'   => $netAmt,
                    'net_cash'         => $isCash ? $netAmt : 0.00,
                    'net_bank'         => !$isCash ? $netAmt : 0.00,
                    'gross_commission' => $grossAmt,
                    'advance_cut'      => $advCut,
                    'tds_deducted'     => $tdsAmt,
                    'approver_name'    => $apprId !== '' ? ($lookups['staff'][$apprId] ?? $apprId) : '-',
                    'status'           => $st,
                    'is_excluded'      => $isExcluded,
                ];
            }

            // Guarantee strict dv_no ascending order
            usort(
                $combinedEvents,
                fn($a, $b) =>
                [$a['sort_dv_num'], $a['sort_dv_str'], $a['sort_id']]
                    <=>
                    [$b['sort_dv_num'], $b['sort_dv_str'], $b['sort_id']]
            );

            $rows       = [];
            $runningTds = 0.00;
            $sumNet     = 0.00;
            $sumNetCash = 0.00;
            $sumNetBank = 0.00;
            $sumGross   = 0.00;
            $sumAdvCut  = 0.00;
            $sl         = 1;

            foreach ($combinedEvents as $ev) {
                if (!$ev['is_excluded']) {
                    $runningTds = round($runningTds + $ev['tds_deducted'], 2);
                    $sumNet     = round($sumNet + $ev['net_commission'], 2);
                    $sumNetCash = round($sumNetCash + $ev['net_cash'], 2);
                    $sumNetBank = round($sumNetBank + $ev['net_bank'], 2);
                    $sumGross   = round($sumGross + $ev['gross_commission'], 2);
                    $sumAdvCut  = round($sumAdvCut + $ev['advance_cut'], 2);
                }

                $rows[] = [
                    'sl_no'            => $sl++,
                    'id'               => $ev['id'],
                    'voucher_date'     => $ev['voucher_date'],
                    'dv_no'            => $ev['dv_no'],
                    'net_commission'   => $ev['net_commission'],
                    'net_cash'         => $ev['net_cash'],
                    'net_bank'         => $ev['net_bank'],
                    'gross_commission' => $ev['gross_commission'],
                    'advance_cut'      => $ev['advance_cut'],
                    'tds_deducted'     => $ev['tds_deducted'],
                    'total_tds'        => $runningTds,
                    'approver_name'    => $ev['approver_name'],
                    'status'           => $ev['status'],
                    'is_excluded'      => $ev['is_excluded'],
                ];
            }

            // Automatic FIFO Allocation of TDS Payment DVs (Direct + Vendor JSON, with Cash | Bank split)
            $fifo = $this->allocateTdsFifo($rows, $compTds);

            $blocks[] = [
                'company_id'    => $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'profile'       => $profile,
                'rows'          => $rows,
                'tds_vouchers'  => $fifo['tds_vouchers'],
                'totals'        => [
                    'net_commission'   => $sumNet,
                    'net_cash'         => $sumNetCash,
                    'net_bank'         => $sumNetBank,
                    'gross_commission' => $sumGross,
                    'advance_cut'      => $sumAdvCut,
                    'tds_deducted'     => $runningTds,
                    'total_tds'        => $runningTds,
                    'tds_paid'         => $fifo['tds_paid'],
                    'tds_paid_cash'    => $fifo['tds_paid_cash'],
                    'tds_paid_bank'    => $fifo['tds_paid_bank'],
                    'tds_unpaid'       => round($runningTds - $fifo['tds_paid'], 2),
                    'count'            => count($rows),
                ],
            ];
        }

        $personLabel = !empty($blocks)
            ? ($blocks[0]['profile']['name'] . ' (' . $personCode . ')')
            : $this->resolveSinglePersonLabel($personType, $personCode);

        return [
            'meta' => [
                'report_type'  => 'commission_register',
                'person_type'  => $personType,
                'report_title' => 'COMMISSION REGISTER',
                'subtitle'     => $personLabel,
                'ledger_label' => ($hoa ? "{$hoa->ledger_name} → " : '') . ($child ? "{$child->ledger_name} ({$child->ledger_code})" : 'Commission'),
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // 5B. T.D.S REGISTER (HOA + TDS Child Ledger + Person)
    // =========================================================================
    private function buildTdsRegisterReport(
        string $personType,
        string $personCode,
        ?int $companyId,
        int $hoaId,
        int $childId,
        array $period
    ): array {
        $hoa   = DB::table('ledgers')->where('id', $hoaId)->first(['id', 'ledger_name', 'ledger_code']);
        $child = DB::table('tbl_ledgers')->where('id', $childId)->first(['id', 'ledger_name', 'ledger_code']);

        // 1. member_commission_payouts se is person ke saare TDS records (commission & advance)
        $payoutRows = collect();
        if (Schema::hasTable('member_commission_payouts')) {
            $pq = DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'dv.id', '=', 'mcp.debit_voucher_id')
                ->where('mcp.member_id', $personCode)
                ->whereIn('mcp.payout_type', ['commission', 'advance'])
                ->where('mcp.tds_amount', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhereNull('dv.deleted_at');
                });

            if ($companyId !== null) {
                $pq->whereRaw('COALESCE(dv.company_id, mcp.company_id) = ?', [$companyId]);
            }

            if (!$period['is_all_time']) {
                if (!empty($period['date_from'])) {
                    $pq->whereRaw('DATE(COALESCE(dv.voucher_date, mcp.payout_date)) >= ?', [$period['date_from']]);
                }
                if (!empty($period['date_to'])) {
                    $pq->whereRaw('DATE(COALESCE(dv.voucher_date, mcp.payout_date)) <= ?', [$period['date_to']]);
                }
            }

            $payoutRows = $pq->select(
                'mcp.*',
                'dv.dv_no as dv_no',
                'dv.voucher_date as dv_date',
                'dv.company_id as dv_company_id',
                'dv.approved_by as dv_approved_by',
                'dv.status as dv_status',
                'dv.payment_mode as dv_payment_mode'
            )->get();
        }

        $payoutDvIds = $payoutRows->pluck('debit_voucher_id')->filter()->map(fn($id) => (int) $id)->unique()->all();

        // 2. ALL TDS Payment DVs for this person (Direct Member TDS + Vendor paid_tds_member JSON)
        $directTdsDvs = $this->fetchMemberTdsPaymentVouchers($personCode, $companyId, $period, $payoutDvIds);

        // Staff names lookup (Verified By)
        $staffIds = $payoutRows->pluck('dv_approved_by')
            ->merge($directTdsDvs->pluck('approved_by'))
            ->filter()->unique()->values()->all();
        $staffMap = $this->resolveStaffNamesMap($staffIds);

        // Group company IDs
        $allCompIds = $payoutRows->map(fn($r) => (int) ($r->dv_company_id ?: ($r->company_id ?: 1)))
            ->merge($directTdsDvs->map(fn($v) => (int) ($v->company_id ?: 1)))
            ->unique()->sort()->values()->all();

        $blocks = [];

        foreach ($allCompIds as $cId) {
            $company          = $this->resolveCompanyMeta($cId);
            $profile          = $this->resolveCommissionPersonProfile($personType, $personCode, $cId);
            $profile['title'] = 'T.D.S REGISTER';

            $events = [];

            foreach ($payoutRows as $pr) {
                $rowCompId = (int) ($pr->dv_company_id ?: ($pr->company_id ?: 1));
                if ($rowCompId !== $cId) {
                    continue;
                }

                $dvSt       = strtolower((string) ($pr->dv_status ?? 'approved'));
                $mcpSt      = strtolower((string) ($pr->status ?? 'active'));
                $isExcluded = in_array($dvSt, ['cancelled', 'rejected', 'inactive'], true)
                    || in_array($mcpSt, ['cancelled', 'rejected', 'inactive'], true);

                $isCash    = strtoupper(trim((string) ($pr->dv_payment_mode ?? ''))) === 'CASH';
                $paidComm  = round((float) ($pr->amount_paid ?? 0), 2);
                $grossComm = round((float) ($pr->gross_commission ?? 0), 2);
                $advCut    = round((float) ($pr->advance_cut ?? 0), 2);

                $rawDate = $pr->dv_date ?: $pr->payout_date;
                $carbonD = $rawDate ? Carbon::parse($rawDate) : null;
                $apprId  = trim((string) ($pr->dv_approved_by ?? ''));

                $events[] = [
                    'sort_dv_num'           => $this->extractNumericDv($pr->dv_no),
                    'sort_dv_str'           => (string) ($pr->dv_no ?? ''),
                    'sort_id'               => (int) ($pr->debit_voucher_id ?: $pr->id),
                    'id'                    => (int) ($pr->debit_voucher_id ?: 0),
                    'voucher_date'          => $carbonD ? $carbonD->format('d-M-Y') : '-',
                    'dv_no'                 => (string) ($pr->dv_no ?? '-'),
                    'month_year'            => $carbonD ? $carbonD->format('M-Y') : '-',
                    'gross_commission'      => $paidComm,
                    'comm_cash'             => $isCash ? $paidComm : 0.00,
                    'comm_bank'             => !$isCash ? $paidComm : 0.00,
                    'actual_gross_comm'     => $grossComm > 0 ? $grossComm : round($paidComm + (float) ($pr->tds_amount ?? 0), 2),
                    'advance_cut'           => $advCut,
                    'tds_rate'              => round((float) ($pr->tds_percent ?? 0), 2),
                    'tds_deducted'          => round((float) ($pr->tds_amount ?? 0), 2),
                    'verified_by'           => $apprId !== '' ? ($staffMap[$apprId] ?? $apprId) : '-',
                    'status'                => $isExcluded ? ($mcpSt === 'inactive' ? 'inactive' : $dvSt) : $dvSt,
                    'is_excluded'           => $isExcluded,
                ];
            }

            // Strict dv_no numeric ascending sort
            usort(
                $events,
                fn($a, $b) =>
                [$a['sort_dv_num'], $a['sort_dv_str'], $a['sort_id']]
                    <=>
                    [$b['sort_dv_num'], $b['sort_dv_str'], $b['sort_id']]
            );

            $rows           = [];
            $runningTds     = 0.00;
            $sumPaidComm    = 0.00;
            $sumCommCash    = 0.00;
            $sumCommBank    = 0.00;
            $sumActualGross = 0.00;
            $sumAdvCut      = 0.00;
            $sl             = 1;

            foreach ($events as $ev) {
                if (!$ev['is_excluded']) {
                    $runningTds     = round($runningTds + $ev['tds_deducted'], 2);
                    $sumPaidComm    = round($sumPaidComm + $ev['gross_commission'], 2);
                    $sumCommCash    = round($sumCommCash + $ev['comm_cash'], 2);
                    $sumCommBank    = round($sumCommBank + $ev['comm_bank'], 2);
                    $sumActualGross = round($sumActualGross + $ev['actual_gross_comm'], 2);
                    $sumAdvCut      = round($sumAdvCut + $ev['advance_cut'], 2);
                }

                $rows[] = [
                    'sl_no'            => $sl++,
                    'id'               => $ev['id'],
                    'voucher_date'     => $ev['voucher_date'],
                    'dv_no'            => $ev['dv_no'],
                    'month_year'       => $ev['month_year'],
                    'gross_commission' => $ev['gross_commission'],
                    'comm_cash'        => $ev['comm_cash'],
                    'comm_bank'        => $ev['comm_bank'],
                    'tds_rate'         => $ev['tds_rate'],
                    'tds_deducted'     => $ev['tds_deducted'],
                    'gross_tds'        => $runningTds,
                    'verified_by'      => $ev['verified_by'],
                    'status'           => $ev['status'],
                    'is_excluded'      => $ev['is_excluded'],
                ];
            }

            $compTdsDvs = $directTdsDvs->filter(fn($dv) => (int) ($dv->company_id ?: 1) === $cId)->values();
            $fifo       = $this->allocateTdsFifo($rows, $compTdsDvs);

            $blocks[] = [
                'company_id'    => $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'profile'       => $profile,
                'rows'          => $rows,
                'tds_vouchers'  => $fifo['tds_vouchers'],
                'totals'        => [
                    'gross_commission' => $sumPaidComm,
                    'net_commission'   => $sumPaidComm,
                    'net_cash'         => $sumCommCash,
                    'net_bank'         => $sumCommBank,
                    'comm_cash'        => $sumCommCash,
                    'comm_bank'        => $sumCommBank,
                    'actual_gross'     => $sumActualGross,
                    'advance_cut'      => $sumAdvCut,
                    'tds_deducted'     => $runningTds,
                    'gross_tds'        => $runningTds,
                    'total_tds'        => $runningTds,
                    'tds_paid'         => $fifo['tds_paid'],
                    'tds_paid_cash'    => $fifo['tds_paid_cash'],
                    'tds_paid_bank'    => $fifo['tds_paid_bank'],
                    'tds_unpaid'       => round($runningTds - $fifo['tds_paid'], 2),
                    'count'            => count($rows),
                ],
            ];
        }

        $personLabel = !empty($blocks)
            ? ($blocks[0]['profile']['name'] . ' (' . $personCode . ')')
            : $this->resolveSinglePersonLabel($personType, $personCode);

        return [
            'meta' => [
                'report_type'  => 'tds_register',
                'person_type'  => $personType,
                'report_title' => 'T.D.S REGISTER',
                'subtitle'     => $personLabel,
                'ledger_label' => ($hoa ? "{$hoa->ledger_name} → " : '') . ($child ? "{$child->ledger_name} ({$child->ledger_code})" : 'TDS'),
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    /**
     * Automatic FIFO Allocation of TDS Payment Debit Vouchers against Generated TDS rows.
     * Splits each row's settled TDS cleanly into Cash and Bank based on source TDS DVs.
     */
    private function allocateTdsFifo(array &$rows, $tdsVouchers): array
    {
        $pool            = [];
        $tdsPaidVouchers = [];
        $tdsPaidTotal    = 0.00;
        $tdsPaidCashAll  = 0.00;
        $tdsPaidBankAll  = 0.00;

        $sortedTds = collect($tdsVouchers)->sortBy(fn($v) => [
            $this->extractNumericDv($v->dv_no ?? ''),
            (string) ($v->dv_no ?? ''),
            (int) ($v->id ?? 0),
        ]);

        foreach ($sortedTds as $tdv) {
            $st = strtolower((string) ($tdv->status ?? 'pending'));
            if (in_array($st, ['cancelled', 'rejected', 'inactive'], true)) {
                continue;
            }
            $amt = round((float) ($tdv->amount ?? 0), 2);
            if ($amt <= 0) {
                continue;
            }

            $isCash = strtoupper(trim((string) ($tdv->payment_mode ?? ''))) === 'CASH';
            $vDate  = !empty($tdv->voucher_date) ? Carbon::parse($tdv->voucher_date)->format('d-M-Y') : '-';
            $dvNo   = (string) ($tdv->dv_no ?? $tdv->id);

            $pool[] = [
                'id'        => (int) $tdv->id,
                'dv_no'     => $dvNo,
                'is_cash'   => $isCash,
                'mode'      => $isCash ? 'Cash' : 'Bank',
                'remaining' => $amt,
            ];

            $tdsPaidVouchers[] = [
                'id'           => (int) $tdv->id,
                'dv_no'        => $dvNo,
                'voucher_date' => $vDate,
                'mode'         => $isCash ? 'Cash' : 'Bank',
                'amount'       => $amt,
            ];

            $tdsPaidTotal = round($tdsPaidTotal + $amt, 2);
            if ($isCash) {
                $tdsPaidCashAll = round($tdsPaidCashAll + $amt, 2);
            } else {
                $tdsPaidBankAll = round($tdsPaidBankAll + $amt, 2);
            }
        }

        $poolIdx   = 0;
        $poolCount = count($pool);

        foreach ($rows as &$row) {
            $row['tds_dv_no']       = '-';
            $row['tds_dv_refs']     = [];
            $row['tds_paid_cash']   = 0.00;
            $row['tds_paid_bank']   = 0.00;
            $row['tds_paid_part']   = 0.00;
            $row['tds_unpaid_part'] = 0.00;
            $row['tds_status']      = 'na';

            $rowTds = round((float) ($row['tds_deducted'] ?? 0), 2);
            if (!empty($row['is_excluded']) || $rowTds <= 0) {
                continue;
            }

            $need      = $rowTds;
            $allocated = 0.00;
            $paidCash  = 0.00;
            $paidBank  = 0.00;
            $refs      = [];

            while ($need > 0.005 && $poolIdx < $poolCount) {
                $avail = $pool[$poolIdx]['remaining'];
                if ($avail <= 0.005) {
                    $poolIdx++;
                    continue;
                }

                $take = min($need, $avail);
                $pool[$poolIdx]['remaining'] = round($avail - $take, 2);
                $need                        = round($need - $take, 2);
                $allocated                   = round($allocated + $take, 2);

                if ($pool[$poolIdx]['is_cash']) {
                    $paidCash = round($paidCash + $take, 2);
                } else {
                    $paidBank = round($paidBank + $take, 2);
                }

                $refs[] = [
                    'id'        => $pool[$poolIdx]['id'],
                    'dv_no'     => $pool[$poolIdx]['dv_no'],
                    'mode'      => $pool[$poolIdx]['mode'],
                    'allocated' => round($take, 2),
                ];

                if ($pool[$poolIdx]['remaining'] <= 0.005) {
                    $poolIdx++;
                }
            }

            $unpaid = round(max(0.00, $rowTds - $allocated), 2);
            $row['tds_dv_refs']     = $refs;
            $row['tds_paid_cash']   = $paidCash;
            $row['tds_paid_bank']   = $paidBank;
            $row['tds_paid_part']   = $allocated;
            $row['tds_unpaid_part'] = $unpaid;

            if ($allocated <= 0.005) {
                $row['tds_dv_no']  = '-';
                $row['tds_status'] = 'unpaid';
            } elseif ($unpaid <= 0.01) {
                $row['tds_dv_no']  = implode(', ', array_column($refs, 'dv_no'));
                $row['tds_status'] = 'paid';
            } else {
                $dvStr             = implode(', ', array_column($refs, 'dv_no'));
                $row['tds_dv_no']  = $dvStr . ' (Part: ₹' . number_format($allocated, 2) . ')';
                $row['tds_status'] = 'partial';
            }
        }
        unset($row);

        return [
            'tds_paid'      => $tdsPaidTotal,
            'tds_paid_cash' => $tdsPaidCashAll,
            'tds_paid_bank' => $tdsPaidBankAll,
            'tds_vouchers'  => $tdsPaidVouchers,
        ];
    }

    private function resolveCommissionPersonProfile(string $personType, string $personCode, int $companyId): array
    {
        $record      = null;
        $resolvedAs  = $personType;
        $name        = $personCode;
        $designation = '-';
        $rawAddr     = '';
        $mob1        = '';
        $mob2        = '';
        $isLandowner = false;

        // 1. Try Members table first (primary for Commission Register)
        if (($personType === 'member' || $personType === 'general' || $personType === '') && Schema::hasTable('members')) {
            $record = DB::table('members')
                ->where('member_id', $personCode)
                ->orderByRaw('CASE WHEN company_id = ? THEN 0 ELSE 1 END', [$companyId])
                ->first();
            if ($record) {
                $resolvedAs  = 'member';
                $name        = $record->member_name ?: $personCode;
                $designation = $this->resolveDesignationName($record->designation_id ?? null, $record->designation ?? null, 'Associate');
                $rawAddr     = ($record->communication_address ?? '') ?: (($record->correspondence_address ?? '') ?: ($record->address ?? ''));
                $mob1        = trim((string) ($record->mobile ?? ''));
                $mob2        = trim((string) ($record->alternate_mobile ?? ''));
            }
        }

        // 2. Vendor fallback (e.g. vendor paid under commission ledger)
        if (!$record && ($personType === 'vendor' || $personType === 'general') && Schema::hasTable('vendors')) {
            $record = DB::table('vendors')->where('vendor_id', $personCode)->first();
            if ($record) {
                $resolvedAs  = 'vendor';
                $name        = $record->full_name ?: $personCode;
                $designation = trim((string) ($record->vendor_type ?? '')) !== '' ? $record->vendor_type : 'Vendor';
                $rawAddr     = ($record->communication_address ?? '') ?: ($record->correspondence_address ?? '');
                $mob1        = trim((string) ($record->contact_no ?? ''));
                $mob2        = trim((string) ($record->alternate_no ?? ''));
            }
        }

        // 3. Employee fallback
        if (!$record && ($personType === 'employee' || $personType === 'general') && Schema::hasTable('adm_regist')) {
            $record = DB::table('adm_regist')->where('member_id', $personCode)->first();
            if ($record) {
                $resolvedAs  = 'employee';
                $name        = $record->full_name ?: $personCode;
                $designation = $this->resolveDesignationName($record->designation_id ?? null, $record->designation ?? null, 'Employee');
                $rawAddr     = ($record->communication_address ?? '') ?: ($record->correspondence_address ?? '');
                $mob1        = trim((string) ($record->contact_no ?? ''));
                $mob2        = trim((string) ($record->alternate_no ?? ''));
            }
        }

        // 4. Customer fallback
        if (!$record && ($personType === 'customer' || $personType === 'general') && Schema::hasTable('customers')) {
            $record = DB::table('customers')
                ->where('customer_id', $personCode)
                ->orWhere('customer_code', $personCode)
                ->first();
            if ($record) {
                $resolvedAs  = 'customer';
                $name        = $record->customer_name ?: $personCode;
                $designation = 'Customer';
                $rawAddr     = ($record->communication_address ?? '') ?: (($record->correspondence_address ?? '') ?: ($record->address ?? ''));
                $mob1        = trim((string) ($record->customer_mobile ?? ''));
                $mob2        = trim((string) ($record->alternate_mobile ?? ''));
            }
        }

        // 5. Agent fallback
        if (!$record && ($personType === 'agent' || $personType === 'general') && Schema::hasTable('agents')) {
            $record = DB::table('agents')->where('agent_id', $personCode)->first();
            if ($record) {
                $resolvedAs  = 'agent';
                $name        = $record->full_name ?: $personCode;
                $designation = 'Agent';
                $rawAddr     = ($record->communication_address ?? '') ?: ($record->correspondence_address ?? '');
                $mob1        = trim((string) ($record->contact_no ?? ''));
                $mob2        = trim((string) ($record->alternate_no ?? ''));
            }
        }

        // 6. Director / CEO fallback
        if (!$record && Schema::hasTable('directors')) {
            $record = DB::table('directors')->where('director_id', $personCode)->first();
            if ($record) {
                $resolvedAs  = 'director';
                $name        = $record->full_name ?: $personCode;
                $designation = $record->designation ?: 'Director';
                $rawAddr     = $record->communication_address ?? '';
                $mob1        = trim((string) ($record->contact_no ?? ''));
                $mob2        = trim((string) ($record->alternate_no ?? ''));
            }
        }

        if (!$record && Schema::hasTable('super_admins')) {
            $record = DB::table('super_admins')->where('ceo_id', $personCode)->first();
            if ($record) {
                $resolvedAs  = 'ceo';
                $name        = $record->full_name ?: $personCode;
                $designation = 'CEO';
                $rawAddr     = $record->communication_address ?? '';
                $mob1        = trim((string) ($record->contact_no ?? ''));
                $mob2        = trim((string) ($record->alternate_no ?? ''));
            }
        }

        $addr      = $this->parseStructuredAddress($rawAddr, $record, $isLandowner);
        $validMobs = array_values(array_unique(array_filter(
            [$mob1, $mob2],
            fn($m) => $m !== '' && $m !== '0000000000'
        )));
        $contNo = !empty($validMobs) ? implode(' / ', $validMobs) : '-';

        return [
            'title'         => 'COMMISSION REGISTER',
            'role'          => $resolvedAs,
            'name'          => $name,
            'person_code'   => $personCode,
            'designation'   => $designation,
            'father_spouse' => $this->resolveFatherOrSpouseName($record),
            'moh_vill'      => $addr['moh_vill'],
            'ward'          => $addr['ward'],
            'panchayat'     => $addr['panchayat'],
            'po'            => $addr['po'],
            'ps'            => $addr['ps'],
            'block_circle'  => $addr['block_circle'],
            'district'      => $addr['district'],
            'state'         => $addr['state'],
            'pin'           => $addr['pin'],
            'contact_no'    => $contNo,
            'dob'           => ($record && !empty($record->dob)) ? Carbon::parse($record->dob)->format('d-M-Y') : '-',
            'email'         => ($record && trim((string) ($record->email ?? '')) !== '') ? trim((string) $record->email) : '-',
            'pan_no'        => ($record && trim((string) ($record->pan_number ?? ($record->pan_no ?? ''))) !== '')
                ? strtoupper(trim((string) ($record->pan_number ?? $record->pan_no)))
                : '-',
            'aadhaar_no'    => ($record && trim((string) ($record->aadhar_number ?? ($record->aadhar_no ?? ''))) !== '')
                ? trim((string) ($record->aadhar_number ?? $record->aadhar_no))
                : '-',
        ];
    }

    private function resolveDesignationName($designationId, ?string $fallbackText, string $defaultLabel = '-'): string
    {
        if (!empty($designationId) && Schema::hasTable('designations')) {
            $desigName = DB::table('designations')
                ->where('id', (int) $designationId)
                ->value('designation_name');
            if (!empty($desigName)) {
                return trim((string) $desigName);
            }
        }

        $fb = trim((string) ($fallbackText ?? ''));
        return $fb !== '' ? $fb : $defaultLabel;
    }

    private function extractNumericDv($dvNo): int
    {
        $digits = preg_replace('/[^0-9]/', '', (string) ($dvNo ?? ''));
        return $digits !== '' ? (int) $digits : 0;
    }

    // =========================================================================
    // 6. LAND OWNER LEDGER & AGENT LEDGER (New Structured Client Format)
    // =========================================================================
    private function buildLandownerOrAgentReport(
        string $role,
        string $code,
        ?int $companyId,
        ?int $hoaId,
        ?int $childId,
        array $period
    ): array {
        $isAgent = ($role === 'agent');
        $hoa     = $hoaId ? DB::table('ledgers')->where('id', $hoaId)->first(['id', 'ledger_name', 'ledger_code']) : null;

        $agentProfile = null;
        if ($isAgent) {
            $agentProfile = DB::table('agents')
                ->whereNull('deleted_at')
                ->where('agent_id', $code)
                ->first();
        }

        $vouchers = $this->queryDebitVouchers($companyId, $hoa, $childId, $code, $period);
        $lookups  = $this->buildLookups($vouchers);

        $dvLandRecordIds = $vouchers->pluck('land_record_id')
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $landQuery = DB::table('landowners')->whereNull('deleted_at');
        if ($isAgent) {
            $agentKeys = array_values(array_unique(array_filter([
                $code,
                $agentProfile ? (string) $agentProfile->id : null,
            ])));

            $landQuery->where(function ($q) use ($agentKeys, $dvLandRecordIds) {
                $q->whereIn('agent_id', $agentKeys);
                if (!empty($dvLandRecordIds)) {
                    $q->orWhereIn('id', $dvLandRecordIds);
                }
            });
        } else {
            $landQuery->where('land_owner_id', $code);
        }

        if ($companyId !== null) {
            $landQuery->where('company_id', $companyId);
        }

        $landRecords = $landQuery->orderBy('company_id')->orderBy('id')->get();

        $blocks         = [];
        $usedVoucherIds = [];

        foreach ($landRecords as $lr) {
            $cId     = (int) ($lr->company_id ?: ($agentProfile->company_id ?? 1));
            $company = $this->resolveCompanyMeta($cId);

            $matchedVouchers = $vouchers->filter(function ($v) use ($lr, $landRecords) {
                if ((int) ($v->land_record_id ?? 0) === (int) $lr->id) {
                    return true;
                }
                if (empty($v->land_record_id) && $landRecords->count() === 1 && (int) ($v->company_id ?? 0) === (int) ($lr->company_id ?? 0)) {
                    return true;
                }
                return false;
            });

            $rows           = [];
            $runningTotal   = 0.00;
            $totalDebit     = 0.00;
            $totalDebitCash = 0.00;
            $totalDebitBank = 0.00;
            $totalCredit    = 0.00;
            $sl             = 1;

            foreach ($matchedVouchers as $v) {
                $usedVoucherIds[] = (int) $v->id;
                $row = $this->formatLandVoucherRow($v, $sl++, $lookups, $runningTotal);
                if (!$row['is_excluded']) {
                    $totalDebit     += $row['debit_amount'];
                    $totalDebitCash += $row['debit_cash'];
                    $totalDebitBank += $row['debit_bank'];
                    $totalCredit    += $row['credit_amount'];
                }
                $rows[] = $row;
            }

            $ratePerKatha = $isAgent
                ? round(((float) ($lr->agent_rate_per_katha ?? 0) > 0 ? (float) $lr->agent_rate_per_katha : (float) ($lr->rate_per_katha ?? 0)), 2)
                : round((float) ($lr->rate_per_katha ?? 0), 2);

            $totalValue = $isAgent
                ? round(((float) ($lr->agent_total_land_value ?? 0) > 0 ? (float) $lr->agent_total_land_value : (float) ($lr->total_land_value ?? 0)), 2)
                : round((float) ($lr->total_land_value ?? 0), 2);

            $personObj = $isAgent ? $agentProfile : $lr;
            $rawAddr   = $isAgent
                ? (($agentProfile->communication_address ?? '') ?: ($agentProfile->correspondence_address ?? ''))
                : (($lr->communication_address ?? '') ?: (($lr->correspondence_address ?? '') ?: ($lr->address ?? '')));

            $addr       = $this->parseStructuredAddress($rawAddr, $personObj, !$isAgent);
            $landAddr   = $this->parseStructuredAddress(($lr->communication_address ?? '') ?: ($lr->address ?? ''), $lr, true);
            $khataParts = $this->parseKhataParts($lr->khata ?? null);
            $khesParts  = $this->parseKhesraParts($lr->khesra_no ?? null);
            $rakwaParts = $this->parseRakwaParts($lr->rakuwa ?? null);

            $mob1 = $isAgent ? trim((string) ($agentProfile->contact_no ?? '')) : trim((string) ($lr->mobile1 ?? ''));
            $mob2 = $isAgent ? trim((string) ($agentProfile->alternate_no ?? '')) : trim((string) ($lr->mobile2 ?? ''));
            $validMobs = array_values(array_unique(array_filter(
                [$mob1, $mob2],
                fn($m) => $m !== '' && $m !== '0000000000'
            )));
            $contNo = !empty($validMobs) ? implode(' / ', $validMobs) : '-';

            $profile = [
                'title'                  => $isAgent ? 'AGENT LEDGER' : 'LAND OWNER LEDGER',
                'name_label'             => $isAgent ? 'Agent Name & ID' : 'Land Owner Name & ID',
                'name'                   => $isAgent ? ($agentProfile->full_name ?? $code) : ($lr->land_owner_name ?? $code),
                'person_code'            => $code,
                'land_id'                => $lr->land_id ?? '',
                'father_spouse'          => $this->resolveFatherOrSpouseName($personObj),
                'moh_vill'               => $addr['moh_vill'],
                'ward'                   => $addr['ward'],
                'panchayat'              => $addr['panchayat'],
                'po'                     => $addr['po'],
                'ps'                     => $addr['ps'],
                'block_circle'           => $addr['block_circle'],
                'district'               => $addr['district'],
                'state'                  => $addr['state'],
                'pin'                    => $addr['pin'],
                'contact_no'             => $contNo,
                'land_dist'              => !empty($lr->lo_district) ? $lr->lo_district : $landAddr['district'],
                'land_block'             => !empty($lr->lo_block) ? $lr->lo_block : $landAddr['block_circle'],
                'halka_panchayat'        => !empty($lr->halka) ? $lr->halka : (!empty($lr->lo_panchayat) ? $lr->lo_panchayat : $landAddr['panchayat']),
                'revenue_village'        => !empty($lr->mauze_name) ? $lr->mauze_name : (!empty($lr->lo_village) ? $lr->lo_village : $landAddr['moh_vill']),
                'thana_no'               => !empty($lr->thana_no) ? $lr->thana_no : '-',
                'khata_new'              => $khataParts['new'] !== '' ? $khataParts['new'] : ($khataParts['old'] !== '' ? $khataParts['old'] : '-'),
                'khesra_new'             => $khesParts['new'] !== '' ? $khesParts['new'] : ($khesParts['old'] !== '' ? $khesParts['old'] : '-'),
                'khesra_no'              => $this->formatKhesraJson($lr->khesra_no ?? null),
                'rakwa'                  => $this->formatRakwaJson($lr->rakuwa ?? null),
                'rakwa_bigha'            => $rakwaParts['bigha'],
                'rakwa_kattha'           => $rakwaParts['kattha'],
                'rakwa_dhoor'            => $rakwaParts['dhoor'],
                'rakwa_kanma'            => $rakwaParts['kanma'],
                'rakwa_decimal'          => $rakwaParts['dismil'],
                'rakwa_sqft'             => $rakwaParts['squarefeet'],
                'bhag_no'                => '',
                'page_no'                => '',
                'jamabandi_old'          => !empty($lr->jamabandi_old) ? trim((string) $lr->jamabandi_old) : '-',
                'jamabandi_computerized' => !empty($lr->jamabandi_computerized) ? trim((string) $lr->jamabandi_computerized) : '-',
                'rate_per_katha'         => $ratePerKatha,
                'total_land_value'       => $totalValue,
                'landowner_ref'          => $isAgent ? ($lr->land_owner_name . ' (' . $lr->land_owner_id . ')') : null,
            ];

            $blocks[] = [
                'company_id'    => $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'profile'       => $profile,
                'rows'          => $rows,
                'totals'        => [
                    'debit'            => round($totalDebit, 2),
                    'debit_cash'       => round($totalDebitCash, 2),
                    'debit_bank'       => round($totalDebitBank, 2),
                    'credit'           => round($totalCredit, 2),
                    'cumulative_total' => round($runningTotal, 2),
                    'remaining_value'  => round($totalValue - $runningTotal, 2),
                    'count'            => count($rows),
                ],
            ];
        }

        $unlinked = $vouchers->filter(fn($v) => !in_array((int) $v->id, $usedVoucherIds, true));
        if ($unlinked->isNotEmpty() || empty($blocks)) {
            $fallbackGroups = $unlinked->isNotEmpty()
                ? $unlinked->groupBy('company_id')
                : collect([($companyId ?: ($agentProfile->company_id ?? 1)) => collect()]);

            foreach ($fallbackGroups as $cId => $items) {
                $company        = $this->resolveCompanyMeta((int) $cId);
                $rows           = [];
                $runningTotal   = 0.00;
                $totalDebit     = 0.00;
                $totalDebitCash = 0.00;
                $totalDebitBank = 0.00;
                $totalCredit    = 0.00;
                $sl             = 1;

                foreach ($items as $v) {
                    $row = $this->formatLandVoucherRow($v, $sl++, $lookups, $runningTotal);
                    if (!$row['is_excluded']) {
                        $totalDebit     += $row['debit_amount'];
                        $totalDebitCash += $row['debit_cash'];
                        $totalDebitBank += $row['debit_bank'];
                        $totalCredit    += $row['credit_amount'];
                    }
                    $rows[] = $row;
                }

                $rawAddr = $isAgent
                    ? (($agentProfile->communication_address ?? '') ?: ($agentProfile->correspondence_address ?? ''))
                    : '';
                $addr = $this->parseStructuredAddress($rawAddr, $agentProfile, false);
                $mob1 = $isAgent ? trim((string) ($agentProfile->contact_no ?? '')) : '';
                $mob2 = $isAgent ? trim((string) ($agentProfile->alternate_no ?? '')) : '';
                $validMobs = array_values(array_unique(array_filter(
                    [$mob1, $mob2],
                    fn($m) => $m !== '' && $m !== '0000000000'
                )));
                $contNo = !empty($validMobs) ? implode(' / ', $validMobs) : '-';

                $blocks[] = [
                    'company_id'    => (int) $cId,
                    'company'       => $company['meta'],
                    'company_model' => $company['model'],
                    'profile'       => [
                        'title'                  => $isAgent ? 'AGENT LEDGER' : 'LAND OWNER LEDGER',
                        'name_label'             => $isAgent ? 'Agent Name & ID' : 'Land Owner Name & ID',
                        'name'                   => $isAgent ? ($agentProfile->full_name ?? $code) : $code,
                        'person_code'            => $code,
                        'land_id'                => '',
                        'father_spouse'          => $isAgent ? $this->resolveFatherOrSpouseName($agentProfile) : '-',
                        'moh_vill'               => $addr['moh_vill'],
                        'ward'                   => $addr['ward'],
                        'panchayat'              => $addr['panchayat'],
                        'po'                     => $addr['po'],
                        'ps'                     => $addr['ps'],
                        'block_circle'           => $addr['block_circle'],
                        'district'               => $addr['district'],
                        'state'                  => $addr['state'],
                        'pin'                    => $addr['pin'],
                        'contact_no'             => $contNo,
                        'land_dist'              => '-',
                        'land_block'             => '-',
                        'halka_panchayat'        => '-',
                        'revenue_village'        => '-',
                        'thana_no'               => '-',
                        'khata_new'              => '-',
                        'khesra_new'             => '-',
                        'khesra_no'              => '-',
                        'rakwa'                  => '-',
                        'rakwa_bigha'            => '',
                        'rakwa_kattha'           => '',
                        'rakwa_dhoor'            => '',
                        'rakwa_kanma'            => '',
                        'rakwa_decimal'          => '',
                        'rakwa_sqft'             => '',
                        'bhag_no'                => '',
                        'page_no'                => '',
                        'jamabandi_old'          => '-',
                        'jamabandi_computerized' => '-',
                        'rate_per_katha'         => 0.00,
                        'total_land_value'       => 0.00,
                        'landowner_ref'          => null,
                    ],
                    'rows'   => $rows,
                    'totals' => [
                        'debit'            => round($totalDebit, 2),
                        'debit_cash'       => round($totalDebitCash, 2),
                        'debit_bank'       => round($totalDebitBank, 2),
                        'credit'           => round($totalCredit, 2),
                        'cumulative_total' => round($runningTotal, 2),
                        'remaining_value'  => 0.00,
                        'count'            => count($rows),
                    ],
                ];
            }
        }

        return [
            'meta' => [
                'report_type'  => $role,
                'report_title' => $isAgent ? 'AGENT LEDGER' : 'LAND OWNER LEDGER',
                'subtitle'     => ($blocks[0]['profile']['name'] ?? $code) . " ({$code})",
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // 7. CUSTOMER LEDGER (Bookings + Receipt Vouchers + Debit Vouchers)
    // =========================================================================
    private function buildCustomerLedgerReport(string $customerCode, ?int $companyId, array $period): array
    {
        $custQuery = DB::table('customers')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($customerCode) {
                $q->where('customer_id', $customerCode)
                    ->orWhere('customer_code', $customerCode);
            });

        if ($companyId !== null) {
            $custQuery->where('company_id', $companyId);
        }

        $customers = $custQuery->orderBy('company_id')->orderBy('id')->get();
        if ($customers->isEmpty()) {
            throw new InvalidArgumentException('Selected customer was not found.');
        }

        $blocks = [];
        foreach ($customers as $cust) {
            $cId     = (int) ($cust->company_id ?: 1);
            $company = $this->resolveCompanyMeta($cId);

            $bookings = Schema::hasTable('bookings')
                ? DB::table('bookings')
                ->where('customer_id', $cust->id)
                ->whereNull('deleted_at')
                ->orderBy('id', 'asc')
                ->get()
                : collect();

            $rvQuery = DB::table('receipt_vouchers')
                ->where('customer_id', $cust->id)
                ->whereNull('deleted_at')
                ->orderBy('receipt_date', 'asc')
                ->orderBy('id', 'asc');

            if (!$period['is_all_time']) {
                if (!empty($period['date_from'])) {
                    $rvQuery->whereDate('receipt_date', '>=', $period['date_from']);
                }
                if (!empty($period['date_to'])) {
                    $rvQuery->whereDate('receipt_date', '<=', $period['date_to']);
                }
            }
            $receipts = $rvQuery->get();

            $dvList  = $this->queryDebitVouchers($cId, null, null, $cust->customer_id, $period);
            $lookups = $this->buildLookups($dvList);

            $events = [];
            foreach ($receipts as $rv) {
                $st         = strtolower((string) ($rv->status ?? 'active'));
                $isExcluded = in_array($st, ['cancelled', 'rejected', 'inactive'], true);
                $amt        = round((float) ($rv->amount ?? 0), 2);
                $isCash     = strtoupper(trim((string) ($rv->payment_mode ?? ''))) === 'CASH';

                $events[] = [
                    'sort_date'     => substr((string) ($rv->receipt_date ?? ''), 0, 10),
                    'sort_id'       => (int) $rv->id,
                    'source'        => 'receipt',
                    'id'            => (int) $rv->id,
                    'voucher_no'    => 'RV #' . ($rv->receipt_no ?: $rv->id),
                    'date_display'  => $rv->receipt_date ? Carbon::parse($rv->receipt_date)->format('d-M-Y') : '-',
                    'particular'    => trim(($rv->receipt_type ?? 'Receipt') . (!empty($rv->passbook_no) ? ' (PB #' . $rv->passbook_no . ')' : '')),
                    'payment_mode'  => $rv->payment_mode ?: '-',
                    'cash_amount'   => $isCash ? $amt : 0.00,
                    'bank_amount'   => !$isCash ? $amt : 0.00,
                    'credit_amount' => $amt,
                    'debit_amount'  => 0.00,
                    'status'        => $st,
                    'is_excluded'   => $isExcluded,
                    'approver'      => $rv->auth_signatory_id ?: ($rv->created_by ?: '-'),
                ];
            }

            foreach ($dvList as $dv) {
                $st         = strtolower((string) ($dv->status ?? 'pending'));
                $isExcluded = in_array($st, ['cancelled', 'rejected', 'inactive'], true);
                $amt        = round((float) ($dv->amount ?? 0), 2);
                $isCash     = strtoupper(trim((string) ($dv->payment_mode ?? ''))) === 'CASH';
                $childObj   = $lookups['child_ledgers'][(int) ($dv->tbl_ledger_id ?? 0)] ?? null;

                $events[] = [
                    'sort_date'     => substr((string) ($dv->voucher_date ?? ''), 0, 10),
                    'sort_id'       => (int) $dv->id,
                    'source'        => 'debit_voucher',
                    'id'            => (int) $dv->id,
                    'voucher_no'    => 'DV #' . $dv->dv_no,
                    'date_display'  => $dv->voucher_date ? Carbon::parse($dv->voucher_date)->format('d-M-Y') : '-',
                    'particular'    => trim(($childObj ? $childObj->ledger_name : $dv->head_of_account) . (!empty($dv->narration) ? ' — ' . $dv->narration : '')),
                    'payment_mode'  => $dv->payment_mode ?: '-',
                    'cash_amount'   => $isCash ? $amt : 0.00,
                    'bank_amount'   => !$isCash ? $amt : 0.00,
                    'credit_amount' => 0.00,
                    'debit_amount'  => $amt,
                    'status'        => $st,
                    'is_excluded'   => $isExcluded,
                    'approver'      => $lookups['staff'][$dv->approved_by] ?? ($dv->approved_by ?: '-'),
                ];
            }

            usort($events, fn($a, $b) => [$a['sort_date'], $a['sort_id']] <=> [$b['sort_date'], $b['sort_id']]);

            $runningNet = 0.00;
            $sumCredit  = 0.00;
            $sumDebit   = 0.00;
            $sumCash    = 0.00;
            $sumBank    = 0.00;
            $rows       = [];
            $sl         = 1;

            foreach ($events as $ev) {
                if (!$ev['is_excluded']) {
                    $runningNet += ($ev['credit_amount'] - $ev['debit_amount']);
                    $sumCredit  += $ev['credit_amount'];
                    $sumDebit   += $ev['debit_amount'];
                    $sumCash    += $ev['cash_amount'];
                    $sumBank    += $ev['bank_amount'];
                }
                $ev['sl_no']         = $sl++;
                $ev['running_total'] = round($runningNet, 2);
                $rows[]              = $ev;
            }

            $bookingSummaries = $bookings->map(fn($b) => [
                'booking_number' => $b->booking_number ?? '-',
                'passbook_no'    => $b->passbook_no ?? '-',
                'total_area'     => (float) ($b->total_area ?? 0),
                'total_price'    => (float) ($b->total_price ?? $b->net_payable_amount ?? 0),
                'status'         => strtoupper((string) ($b->status ?? 'ACTIVE')),
            ])->values()->all();

            $blocks[] = [
                'company_id'    => $cId,
                'company'       => $company['meta'],
                'company_model' => $company['model'],
                'customer'      => [
                    'customer_id'   => $cust->customer_id,
                    'customer_code' => $cust->customer_code ?? '-',
                    'name'          => $cust->customer_name,
                    'father_spouse' => $this->resolveFatherOrSpouseName($cust),
                    'mobile1'       => $cust->customer_mobile ?: '-',
                    'mobile2'       => $cust->alternate_mobile ?: '-',
                    'address'       => $cust->communication_address ?: ($cust->correspondence_address ?: ($cust->address ?? '-')),
                ],
                'bookings' => $bookingSummaries,
                'rows'     => $rows,
                'totals'   => [
                    'credit' => round($sumCredit, 2),
                    'debit'  => round($sumDebit, 2),
                    'cash'   => round($sumCash, 2),
                    'bank'   => round($sumBank, 2),
                    'net'    => round($runningNet, 2),
                    'count'  => count($rows),
                ],
            ];
        }

        return [
            'meta' => [
                'report_type'  => 'customer',
                'report_title' => 'CUSTOMER LEDGER STATEMENT',
                'subtitle'     => ($customers->first()->customer_name ?? $customerCode) . " ({$customerCode})",
                'period'       => $period,
                'generated_at' => now()->format('d M Y, h:i A'),
            ],
            'blocks' => $blocks,
        ];
    }

    // =========================================================================
    // SHARED HELPERS
    // =========================================================================
    private function resolveFatherOrSpouseName(?object $person): string
    {
        if (!$person) {
            return '-';
        }

        $gender  = strtolower(trim((string) ($person->gender ?? '')));
        $marital = strtolower(trim((string) ($person->marital_status ?? '')));
        $father  = trim((string) ($person->father_name ?? ''));
        if ($father === '' && isset($person->father_spouse_name)) {
            $father = trim((string) $person->father_spouse_name);
        }
        if ($father === '' && isset($person->relation_name)) {
            $father = trim((string) $person->relation_name);
        }
        $spouse = trim((string) ($person->spouse_name ?? ''));

        if ($gender === 'female' && $marital === 'married') {
            return $spouse !== '' ? $spouse : ($father !== '' ? $father : '-');
        }

        return $father !== '' ? $father : ($spouse !== '' ? $spouse : '-');
    }

    private function queryDebitVouchers(?int $companyId, ?object $hoa, ?int $childId, ?string $personCode, array $period)
    {
        $query = DB::table('debit_vouchers')
            ->whereNull('deleted_at')
            ->orderBy('company_id', 'asc')
            ->orderByRaw("COALESCE(CAST(NULLIF(REGEXP_REPLACE(COALESCE(dv_no, ''), '[^0-9]', ''), '') AS UNSIGNED), 0) ASC")
            ->orderBy('dv_no', 'asc')
            ->orderBy('id', 'asc');

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        if ($hoa) {
            $code     = trim((string) $hoa->ledger_code);
            $label    = trim((string) $hoa->ledger_name) . " ({$code})";
            $childIds = DB::table('tbl_ledgers')->where('head_of_account_id', $hoa->id)->pluck('id')->all();

            $query->where(function ($q) use ($code, $label, $childIds) {
                $q->where('head_of_account', $code)
                    ->orWhere('head_of_account', $label)
                    ->orWhere('head_of_account', 'LIKE', "%({$code})%");
                if (!empty($childIds)) {
                    $q->orWhereIn('tbl_ledger_id', $childIds);
                }
            });
        }

        if ($childId !== null) {
            $query->where('tbl_ledger_id', $childId);
        }

        if ($personCode !== null && $personCode !== '') {
            $query->where(function ($q) use ($personCode) {
                $q->where('paid_to', $personCode)
                    ->orWhere('paid_to', 'LIKE', "%{$personCode}%");
            });
        }

        if (!$period['is_all_time']) {
            if (!empty($period['date_from'])) {
                $query->whereDate('voucher_date', '>=', $period['date_from']);
            }
            if (!empty($period['date_to'])) {
                $query->whereDate('voucher_date', '<=', $period['date_to']);
            }
        }

        return $query->get();
    }

    private function buildLookups($vouchers): array
    {
        $childIds = $vouchers->pluck('tbl_ledger_id')->filter()->unique()->values()->all();
        $childMap = !empty($childIds)
            ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->get(['id', 'head_of_account_id', 'ledger_name', 'ledger_code'])->keyBy('id')
            : collect();

        $hoaMap = DB::table('ledgers')->get(['id', 'ledger_name', 'ledger_code'])->keyBy('ledger_code');

        $staffIds = $vouchers->pluck('approved_by')
            ->merge($vouchers->pluck('authorized_signatory'))
            ->merge($vouchers->pluck('emp_id'))
            ->filter()->unique()->values()->all();

        $staffMap = $this->resolveStaffNamesMap($staffIds);

        $paidToCodes = [];
        foreach ($vouchers as $v) {
            $code = $this->extractCodeFromPaidTo((string) ($v->paid_to ?? ''));
            if ($code !== '') {
                $paidToCodes[] = $code;
            }
        }
        $receiverMap = $this->resolveAllEntityNamesMap(array_values(array_unique($paidToCodes)));

        return [
            'child_ledgers' => $childMap,
            'hoa_by_code'   => $hoaMap,
            'staff'         => $staffMap,
            'receivers'     => $receiverMap,
        ];
    }

    private function formatStandardVoucherRow(object $v, int $slNo, array $lookups): array
    {
        $st         = strtolower((string) ($v->status ?? 'pending'));
        $isExcluded = in_array($st, ['cancelled', 'rejected', 'inactive'], true);
        $amt        = round((float) ($v->amount ?? 0), 2);
        $isCash     = strtoupper(trim((string) ($v->payment_mode ?? ''))) === 'CASH';

        $childObj   = $lookups['child_ledgers'][(int) ($v->tbl_ledger_id ?? 0)] ?? null;
        $rawHoa     = trim((string) ($v->head_of_account ?? ''));
        $hoaObj     = $lookups['hoa_by_code'][$rawHoa] ?? null;
        $hoaDisplay = $hoaObj ? "{$hoaObj->ledger_name} ({$hoaObj->ledger_code})" : $rawHoa;

        $rawPaidTo    = trim((string) ($v->paid_to ?? ''));
        $paidCode     = $this->extractCodeFromPaidTo($rawPaidTo);
        $receiverDisp = $lookups['receivers'][$paidCode] ?? ($rawPaidTo ?: '-');

        $apprId       = trim((string) ($v->approved_by ?? ''));
        $approverDisp = $apprId !== '' ? ($lookups['staff'][$apprId] ?? $apprId) : '-';

        $prepId   = trim((string) ($v->emp_id ?? ''));
        $prepDisp = $prepId !== '' ? ($lookups['staff'][$prepId] ?? $prepId) : '-';

        return [
            'sl_no'            => $slNo,
            'id'               => (int) $v->id,
            'dv_no'            => $v->dv_no,
            'voucher_date'     => $v->voucher_date ? Carbon::parse($v->voucher_date)->format('d-M-Y') : '-',
            'voucher_date_raw' => substr((string) ($v->voucher_date ?? ''), 0, 10),
            'receiver_name'    => $receiverDisp,
            'head_of_account'  => $hoaDisplay ?: '-',
            'ledger_name'      => $childObj ? $childObj->ledger_name : '-',
            'ledger_code'      => $childObj ? ($childObj->ledger_code ?? '') : '',
            'payment_mode'     => $v->payment_mode ?: '-',
            'cash_amount'      => $isCash ? $amt : 0.00,
            'bank_amount'      => !$isCash ? $amt : 0.00,
            'amount'           => $amt,
            'actual_amount'    => round((float) ($v->payable_salary ?: ($v->payable_commission ?: $amt)), 2),
            'cut_amount'       => round((float) ($v->salary_cut_amount ?: ($v->commission_cut_amount ?: 0)), 2),
            'approver_name'    => $approverDisp,
            'prepared_by'      => $prepDisp,
            'status'           => $st,
            'is_excluded'      => $isExcluded,
            'narration'        => $v->narration ?? '',
        ];
    }

    private function formatLandVoucherRow(object $v, int $slNo, array $lookups, float &$runningTotal): array
    {
        $st         = strtolower((string) ($v->status ?? 'pending'));
        $isExcluded = in_array($st, ['cancelled', 'rejected', 'inactive'], true);
        $amt        = round((float) ($v->amount ?? 0), 2);
        $isCash     = strtoupper(trim((string) ($v->payment_mode ?? ''))) === 'CASH';

        $narLower = strtolower((string) ($v->narration ?? '') . ' ' . (string) ($v->head_of_account ?? ''));
        $isRefund = str_contains($narLower, 'refund');

        $debitAmt  = $isRefund ? 0.00 : $amt;
        $creditAmt = $isRefund ? $amt : 0.00;

        if (!$isExcluded) {
            $runningTotal = round($runningTotal + ($debitAmt - $creditAmt), 2);
        }

        $apprId    = trim((string) ($v->approved_by ?? ''));
        $modeLabel = $isCash
            ? 'Cash'
            : (trim((string) ($v->type ?? '')) !== '' ? trim((string) $v->type) : trim((string) ($v->payment_mode ?? 'Bank Transfer')));

        $txRef = $isCash
            ? '-'
            : (trim((string) ($v->transaction_id ?? '')) ?: (trim((string) ($v->pay_upi ?? '')) ?: '-'));

        return [
            'sl_no'          => $slNo,
            'id'             => (int) $v->id,
            'dv_no'          => $v->dv_no,
            'voucher_date'   => $v->voucher_date ? Carbon::parse($v->voucher_date)->format('d-M-Y') : '-',
            'is_cash'        => $isCash,
            'is_bank'        => !$isCash,
            'payment_mode'   => $modeLabel,
            'transaction_no' => $txRef,
            'credit_amount'  => $creditAmt,
            'debit_amount'   => $debitAmt,
            'debit_cash'     => $isCash ? $debitAmt : 0.00,
            'debit_bank'     => !$isCash ? $debitAmt : 0.00,
            'total_amount'   => $runningTotal,
            'verified_by'    => $apprId !== '' ? ($lookups['staff'][$apprId] ?? $apprId) : '-',
            'approver_name'  => $apprId !== '' ? ($lookups['staff'][$apprId] ?? $apprId) : '-',
            'status'         => $st,
            'is_excluded'    => $isExcluded,
            'narration'      => $v->narration ?? '',
        ];
    }

    private function resolveCompanyMeta(int $companyId): array
    {
        $company = Company::find($companyId);
        return [
            'model' => $company,
            'meta'  => [
                'id'           => $company ? $company->id : $companyId,
                'company_name' => $company ? $company->company_name : ('Company #' . $companyId),
                'company_code' => $company ? ($company->company_code ?? '') : '',
                'company_logo' => ($company && !empty($company->company_logo)) ? asset($company->company_logo) : null,
            ],
        ];
    }

    private function extractCodeFromPaidTo(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (preg_match('/\(([^()]+)\)\s*(?:\[[^\]]*\])?$/', $raw, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/-\s*([^\[\]]+?)\s*\[/', $raw, $m)) {
            return trim($m[1]);
        }
        return $raw;
    }

    private function resolveStaffNamesMap(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $map = [];
        if (Schema::hasTable('adm_regist')) {
            foreach (DB::table('adm_regist')->whereIn('member_id', $ids)->pluck('full_name', 'member_id') as $k => $v) {
                $map[$k] = $v;
            }
        }
        if (Schema::hasTable('super_admins')) {
            foreach (DB::table('super_admins')->whereIn('ceo_id', $ids)->pluck('full_name', 'ceo_id') as $k => $v) {
                $map[$k] = $map[$k] ?? $v;
            }
        }
        if (Schema::hasTable('directors')) {
            foreach (DB::table('directors')->whereIn('director_id', $ids)->pluck('full_name', 'director_id') as $k => $v) {
                $map[$k] = $map[$k] ?? $v;
            }
        }
        return $map;
    }

    private function resolveAllEntityNamesMap(array $codes): array
    {
        if (empty($codes)) {
            return [];
        }
        $map = $this->resolveStaffNamesMap($codes);

        if (Schema::hasTable('members')) {
            foreach (DB::table('members')->whereIn('member_id', $codes)->pluck('member_name', 'member_id') as $k => $v) {
                $map[$k] = $map[$k] ?? "{$v} ({$k})";
            }
        }
        if (Schema::hasTable('vendors')) {
            foreach (DB::table('vendors')->whereIn('vendor_id', $codes)->pluck('full_name', 'vendor_id') as $k => $v) {
                $map[$k] = $map[$k] ?? "{$v} ({$k})";
            }
        }
        if (Schema::hasTable('landowners')) {
            foreach (DB::table('landowners')->whereIn('land_owner_id', $codes)->pluck('land_owner_name', 'land_owner_id') as $k => $v) {
                $map[$k] = $map[$k] ?? "{$v} ({$k})";
            }
        }
        if (Schema::hasTable('agents')) {
            foreach (DB::table('agents')->whereIn('agent_id', $codes)->pluck('full_name', 'agent_id') as $k => $v) {
                $map[$k] = $map[$k] ?? "{$v} ({$k})";
            }
        }
        if (Schema::hasTable('customers')) {
            foreach (DB::table('customers')->whereIn('customer_id', $codes)->pluck('customer_name', 'customer_id') as $k => $v) {
                $map[$k] = $map[$k] ?? "{$v} ({$k})";
            }
        }

        foreach ($map as $k => $v) {
            if (!str_contains($v, "({$k})")) {
                $map[$k] = "{$v} ({$k})";
            }
        }
        return $map;
    }

    private function resolveSinglePersonLabel(string $type, string $code): string
    {
        $map = $this->resolveAllEntityNamesMap([$code]);
        return $map[$code] ?? $code;
    }

    private function parseStructuredAddress(?string $raw, ?object $obj = null, bool $isLandowner = false): array
    {
        $fields = [
            'ward'         => '',
            'moh_vill'     => '',
            'panchayat'    => '',
            'po'           => '',
            'ps'           => '',
            'block_circle' => '',
            'district'     => '',
            'state'        => '',
            'pin'          => '',
        ];

        $clean = function ($v): string {
            $s = trim((string) ($v ?? ''));
            if ($s === '' || in_array(strtoupper($s), ['N/A', 'NA', 'NULL', '-', '000000'], true)) {
                return '';
            }
            return $s;
        };

        $raw = trim((string) ($raw ?? ''));

        if ($raw !== '' && str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $src = $decoded['communication_address'] ?? $decoded;
                if (is_array($src)) {
                    foreach ($src as $k => $v) {
                        $kl  = strtolower((string) $k);
                        $val = $clean($v);
                        if ($val === '') {
                            continue;
                        }
                        if (str_contains($kl, 'ward')) {
                            $fields['ward'] = $val;
                        } elseif (str_contains($kl, 'mohalla') || str_contains($kl, 'village')) {
                            $fields['moh_vill'] = $val;
                        } elseif (str_contains($kl, 'panchayat')) {
                            $fields['panchayat'] = $val;
                        } elseif (str_contains($kl, 'post') || str_contains($kl, 'p.o')) {
                            $fields['po'] = $val;
                        } elseif (str_contains($kl, 'police') || str_contains($kl, 'p.s')) {
                            $fields['ps'] = $val;
                        } elseif (str_contains($kl, 'block') || str_contains($kl, 'circle')) {
                            $fields['block_circle'] = $val;
                        } elseif (str_contains($kl, 'district')) {
                            $fields['district'] = $val;
                        } elseif (str_contains($kl, 'state')) {
                            $fields['state'] = $val;
                        } elseif (str_contains($kl, 'pin')) {
                            $fields['pin'] = $val;
                        }
                    }
                }
            }
        } elseif ($raw !== '' && str_contains($raw, ':-')) {
            $map = [
                'ward'         => 'Ward No(?:\/House No\.?)?',
                'moh_vill'     => 'Mohalla\/Village',
                'panchayat'    => 'Panchayat(?:\/Circle)?',
                'po'           => '(?:Post Office(?:\s*\(P\.O\.?\))?|P\.O\.?)',
                'ps'           => '(?:Police Station(?:\s*\(P\.S\.?\))?|P\.S\.?)',
                'block_circle' => 'Block(?:\/Circle)?',
                'district'     => 'District',
                'state'        => 'State',
                'pin'          => 'Pincode',
            ];

            $allLabels = implode('|', array_merge(array_values($map), ['Landmark']));
            foreach ($map as $fKey => $pattern) {
                if (preg_match('/' . $pattern . '\s*:-\s*(.*?)(?:,\s*(?:' . $allLabels . ')\s*:-|$)/i', $raw, $m)) {
                    $val = $clean($m[1]);
                    if ($val !== '') {
                        $fields[$fKey] = $val;
                    }
                }
            }
        } elseif ($raw !== '') {
            $fields['moh_vill'] = $clean($raw);
        }

        if ($obj) {
            if ($isLandowner) {
                if ($fields['moh_vill'] === '') $fields['moh_vill'] = $clean($obj->lo_village ?? '');
                if ($fields['panchayat'] === '') $fields['panchayat'] = $clean($obj->lo_panchayat ?? '');
                if ($fields['block_circle'] === '') $fields['block_circle'] = $clean($obj->lo_block ?? '');
                if ($fields['district'] === '') $fields['district'] = $clean($obj->lo_district ?? '');
                if ($fields['state'] === '') $fields['state'] = $clean($obj->lo_state ?? '');
            } else {
                if ($fields['district'] === '') {
                    $fields['district'] = $clean($obj->district ?? ($obj->city ?? ''));
                }
                if ($fields['state'] === '') {
                    $fields['state'] = $clean($obj->state ?? '');
                }
                if ($fields['pin'] === '') {
                    $fields['pin'] = $clean($obj->pin_code ?? ($obj->pincode ?? ''));
                }
            }
        }

        foreach ($fields as $k => $v) {
            $fields[$k] = $v !== '' ? $v : '-';
        }
        return $fields;
    }

    private function parseKhataParts($raw): array
    {
        $data = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        return [
            'new' => trim((string) ($data['new_khata'] ?? '')),
            'old' => trim((string) ($data['old_khata'] ?? '')),
        ];
    }

    private function parseKhesraParts($raw): array
    {
        $data = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        return [
            'new' => trim((string) ($data['new_khesra_no'] ?? '')),
            'old' => trim((string) ($data['old_khesra_no'] ?? '')),
        ];
    }

    private function parseRakwaParts($raw): array
    {
        $data = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        $val = function ($k) use ($data): string {
            $v = trim((string) ($data[$k] ?? ''));
            return ($v !== '' && strtolower($v) !== 'null') ? $v : '';
        };
        return [
            'bigha'      => $val('bigha'),
            'kattha'     => $val('kattha'),
            'dhoor'      => $val('dhoor'),
            'kanma'      => $val('kanma'),
            'dismil'     => $val('dismil'),
            'squarefeet' => $val('squarefeet'),
        ];
    }

    private function formatKhesraJson($raw): string
    {
        if (empty($raw)) {
            return '-';
        }
        $data = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
        if (!is_array($data)) {
            return (string) $raw;
        }
        $parts = [];
        if (!empty($data['new_khesra_no'])) {
            $parts[] = 'New: ' . $data['new_khesra_no'];
        }
        if (!empty($data['old_khesra_no'])) {
            $parts[] = 'Old: ' . $data['old_khesra_no'];
        }
        return !empty($parts) ? implode(' / ', $parts) : '-';
    }

    private function formatRakwaJson($raw): string
    {
        if (empty($raw)) {
            return '-';
        }
        $data = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
        if (!is_array($data)) {
            return (string) $raw;
        }
        $labels = [
            'bigha'      => 'Bigha',
            'kattha'     => 'Kattha',
            'dhoor'      => 'Dhoor',
            'kanma'      => 'Kanma',
            'dismil'     => 'Dismil',
            'squarefeet' => 'Sqft',
        ];
        $parts = [];
        foreach ($labels as $k => $lbl) {
            if (isset($data[$k]) && $data[$k] !== null && $data[$k] !== '' && (float) $data[$k] > 0) {
                $parts[] = "{$data[$k]} {$lbl}";
            }
        }
        return !empty($parts) ? implode(', ', $parts) : '-';
    }
}
