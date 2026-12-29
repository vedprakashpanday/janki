<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthorizationLetter;
use App\Models\Company;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AuthorizationLetterController extends Controller
{
    // Module Master me jo slug banayenge wahi yahan set karein
    private const MODULE_SLUG = 'auth_letter';

    private function safeGlobalContext()
    {
        return method_exists($this, 'getGlobalContext') ? $this->getGlobalContext() : null;
    }

    private function hasPerm($context, string $action): bool
    {
        if (!$context || !empty($context->is_god)) {
            return true;
        }
        $perms = (array) ($context->permissions ?? []);
        return in_array(self::MODULE_SLUG . '_' . $action, $perms, true);
    }

    private function pickColumn(string $table, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (Schema::hasColumn($table, $col)) {
                return $col;
            }
        }
        return null;
    }

    private function resolveCompanyCode(?Company $company): string
    {
        if (!$company) {
            return 'COMP';
        }

        $code = trim((string) ($company->company_code ?? ''));
        if ($code !== '') {
            return strtoupper($code);
        }

        $words = preg_split('/\s+/', trim((string) ($company->company_name ?? 'COMP')));
        $acronym = '';
        foreach ($words as $w) {
            if ($w !== '') {
                $acronym .= strtoupper(substr($w, 0, 1));
            }
        }
        return $acronym ?: 'COMP';
    }

    private function extractTrailingNumber(string $value, int $fallback): int
    {
        if (preg_match('/(\d+)\s*$/', trim($value), $matches)) {
            return max(1, (int) $matches[1]);
        }
        return $fallback;
    }

    private function getMaxSeriesFromColumn(int $companyId, string $column, bool $lock = false): int
    {
        $query = AuthorizationLetter::where('company_id', $companyId);
        if ($lock) {
            $query->lockForUpdate();
        }

        $values = $query->pluck($column);
        $max = 0;

        foreach ($values as $val) {
            if (preg_match('/(\d+)\s*$/', trim((string) $val), $matches)) {
                $num = (int) $matches[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return $max;
    }


    // =========================================================================
    // 1. LISTING API (DataTable + Mobile Cards)
    // =========================================================================
    public function index(Request $request)
    {
        $query = AuthorizationLetter::with(['company:id,company_name,company_code'])
            ->orderByDesc('id');

        $context = $this->safeGlobalContext();
        if ($context && empty($context->is_god) && empty($context->can_select_all_companies) && !empty($context->company_id)) {
            $query->where('company_id', $context->company_id);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        $totalData = (clone $query)->count();

        $search = trim((string) $request->input('search.value', $request->input('search', '')));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ref_no', 'LIKE', "%{$search}%")
                    ->orWhere('resolution_no', 'LIKE', "%{$search}%")
                    ->orWhere('director_name', 'LIKE', "%{$search}%")
                    ->orWhere('ceo_name', 'LIKE', "%{$search}%")
                    ->orWhere('specimen_name', 'LIKE', "%{$search}%")
                    ->orWhere('new_khata', 'LIKE', "%{$search}%")
                    ->orWhere('new_khesra', 'LIKE', "%{$search}%");
            });
        }

        $totalFiltered = (clone $query)->count();

        $start  = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length > 0) {
            $query->skip($start)->take($length);
        }

        $rows = $query->get();

        $allCustIds = $rows->pluck('customer_ids')
            ->flatten()
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $customersMap = !empty($allCustIds)
            ? Customer::whereIn('id', $allCustIds)
            ->get(['id', 'customer_name', 'customer_code', 'customer_id'])
            ->keyBy('id')
            : collect();

        $data = $rows->map(function ($row) use ($customersMap) {
            $custLabels = [];
            foreach ((array) $row->customer_ids as $cid) {
                $c = $customersMap->get($cid);
                if ($c) {
                    $code = $c->customer_code ?: $c->customer_id;
                    $custLabels[] = trim($c->customer_name . ($code ? " ({$code})" : ''));
                }
            }

            return [
                'id'              => $row->id,
                'company_id'      => $row->company_id,
                'company_name'    => $row->company->company_name ?? 'N/A',
                'company_code'    => $row->company->company_code ?? '',
                'ref_no'          => $row->ref_no,
                'auth_date'       => $row->auth_date ? $row->auth_date->format('Y-m-d') : '',
                'auth_date_fmt'   => $row->auth_date ? $row->auth_date->format('d-m-Y') : '-',
                'resolution_no'   => $row->resolution_no,
                'resolution_date' => $row->resolution_date ? $row->resolution_date->format('d-m-Y') : '-',
                'customers_text'  => implode(', ', $custLabels) ?: 'N/A',
                'customers_count' => count($custLabels),
                'director_name'   => $row->director_name,
                'ceo_name'        => $row->ceo_name,
                'specimen_name'   => $row->specimen_name,
                'new_khata'       => $row->new_khata,
                'new_khesra'      => $row->new_khesra,
                'status'          => strtolower((string) ($row->status ?: 'active')),
                'created_by'      => $row->created_by ?: '-',
                'created_at'      => $row->created_at ? $row->created_at->format('d M Y, h:i A') : '-',
            ];
        });

        return response()->json([
            'draw'            => (int) $request->input('draw', 0),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data'            => $data,
        ]);
    }

    // =========================================================================
    // 2. FORM DROPDOWN META (Companies, Directors, CEOs)
    // =========================================================================
    public function getFormMeta()
    {
        $companyCols = ['id', 'company_name'];
        if (Schema::hasColumn('companies', 'company_code')) {
            $companyCols[] = 'company_code';
        }
        $compQuery = Company::query()->select($companyCols);
        if (Schema::hasColumn('companies', 'status')) {
            $compQuery->where('status', 'active');
        }
        $companies = $compQuery->orderBy('company_name')->get();

        // Directors (directors table)
        $directors = collect();
        if (Schema::hasTable('directors')) {
            $nameCol = $this->pickColumn('directors', ['full_name', 'director_name', 'name']);
            $codeCol = $this->pickColumn('directors', ['director_id', 'member_id', 'id']);
            if ($nameCol) {
                $dQuery = DB::table('directors')
                    ->select(
                        'id',
                        DB::raw("{$nameCol} as name"),
                        DB::raw(($codeCol ? "{$codeCol}" : "id") . " as code")
                    );
                if (Schema::hasColumn('directors', 'status')) {
                    $dQuery->where('status', 'active');
                }
                $directors = $dQuery->orderBy($nameCol)->get();
            }
        }

        // CEOs (super_admins table)
        $ceos = collect();
        if (Schema::hasTable('super_admins')) {
            $nameCol = $this->pickColumn('super_admins', ['full_name', 'name']);
            $codeCol = $this->pickColumn('super_admins', ['ceo_id', 'member_id', 'id']);
            if ($nameCol) {
                $cQuery = DB::table('super_admins')
                    ->select(
                        'id',
                        DB::raw("{$nameCol} as name"),
                        DB::raw(($codeCol ? "{$codeCol}" : "id") . " as code")
                    );
                if (Schema::hasColumn('super_admins', 'status')) {
                    $cQuery->where('status', 'active');
                }
                $ceos = $cQuery->orderBy($nameCol)->get();
            }
        }

        return response()->json([
            'status'       => 'success',
            'companies'    => $companies,
            'directors'    => $directors,
            'ceos'         => $ceos,
            'default_dins' => [
                'director_din' => '10876865',
                'ceo_din'      => '10876864',
            ],
        ]);
    }

    // =========================================================================
    // 3. AUTO NEXT REF NO. & RESOLUTION NO. (Max + 1, Starting from 01)
    // =========================================================================
    public function getNextSeries(Request $request)
    {
        $request->validate(['company_id' => 'required|integer|exists:companies,id']);

        $company = Company::findOrFail($request->company_id);
        $code = $this->resolveCompanyCode($company);

        // Sirf active (non-deleted) rows ke actual ref_no aur resolution_no column se highest number + 1
        $maxRefSeries = $this->getMaxSeriesFromColumn($company->id, 'ref_no');
        $maxResSeries = $this->getMaxSeriesFromColumn($company->id, 'resolution_no');

        $nextRefSeries = $maxRefSeries + 1;
        $nextResSeries = $maxResSeries + 1;

        $refPadded = str_pad((string) $nextRefSeries, 2, '0', STR_PAD_LEFT);
        $resPadded = str_pad((string) $nextResSeries, 2, '0', STR_PAD_LEFT);

        return response()->json([
            'status'                 => 'success',
            'company_code'           => $code,
            'next_ref_series'        => $nextRefSeries,
            'next_ref_no'            => "{$code}/AUTH/{$refPadded}",
            'next_resolution_series' => $nextResSeries,
            'next_resolution_no'     => $resPadded,
        ]);
    }


    // =========================================================================
    // 4. SELECTED COMPANY KE CUSTOMERS (Select2 Multi-Select)
    // =========================================================================
    public function getCustomersByCompany(Request $request)
    {
        $request->validate(['company_id' => 'required|integer']);

        $cols = ['id', 'customer_name'];
        foreach (['customer_code', 'customer_id', 'communication_address', 'address'] as $col) {
            if (Schema::hasColumn('customers', $col)) {
                $cols[] = $col;
            }
        }

        $query = Customer::where('company_id', $request->company_id)->select($cols);

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('customer_name', 'LIKE', "%{$q}%");
                if (Schema::hasColumn('customers', 'customer_code')) {
                    $sub->orWhere('customer_code', 'LIKE', "%{$q}%");
                }
                if (Schema::hasColumn('customers', 'customer_id')) {
                    $sub->orWhere('customer_id', 'LIKE', "%{$q}%");
                }
            });
        }

        $customers = $query->orderBy('customer_name')->get()->map(function ($c) {
            $code = $c->customer_code ?? $c->customer_id ?? '';
            return [
                'id'            => $c->id,
                'customer_name' => $c->customer_name,
                'customer_code' => $code,
                'label'         => trim($c->customer_name . ($code ? " ({$code})" : '')),
                'address'       => $c->communication_address ?? $c->address ?? '',
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $customers,
        ]);
    }

    // =========================================================================
    // 5. STORE NEW AUTHORIZATION LETTER (add_direct => active, add_request => pending)
    // =========================================================================
    public function store(Request $request)
    {
        $context = $this->safeGlobalContext();
        $canDirect = $this->hasPerm($context, 'add_direct') || $this->hasPerm($context, 'add');
        $canRequest = $this->hasPerm($context, 'add_request');

        if (!$canDirect && !$canRequest) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You do not have permission to add Authorization Letters.',
            ], 403);
        }

        $validated = $request->validate([
            'company_id'      => 'required|integer|exists:companies,id',
            'ref_no'          => [
                'required',
                'string',
                'max:100',
                Rule::unique('authorization_letters', 'ref_no')->whereNull('deleted_at'),
            ],

            'auth_date'       => 'required|date',
            'resolution_no'   => 'required|string|max:50',
            'resolution_date' => 'required|date',
            'customer_ids'    => 'required|array|min:1',
            'customer_ids.*'  => 'integer|exists:customers,id',

            // Row 1: Old Registry Record (Optional)
            'old_khata'       => 'nullable|string|max:100',
            'old_khesra'      => 'nullable|string|max:100',
            'old_rakwa'       => 'nullable|string|max:100',
            'old_decimal'     => 'nullable|string|max:100',

            // Row 2: New Registry Record (Mandatory)
            'new_khata'       => 'required|string|max:100',
            'new_khesra'      => 'required|string|max:100',
            'new_rakwa'       => 'required|string|max:100',
            'new_decimal'     => 'required|string|max:100',

            // Signatories
            'director_id'     => 'nullable|integer',
            'director_name'   => 'required|string|max:150',
            'director_din'    => 'nullable|string|max:50',
            'ceo_id'          => 'nullable|integer',
            'ceo_name'        => 'required|string|max:150',
            'ceo_din'         => 'nullable|string|max:50',
            'specimen_name'   => 'required|string|max:150',
        ]);

        $initialStatus = $canDirect ? 'active' : 'pending';

        $letter = DB::transaction(function () use ($validated, $initialStatus) {
            $companyId = (int) $validated['company_id'];

            $maxRef = $this->getMaxSeriesFromColumn($companyId, 'ref_no', true);
            $maxRes = $this->getMaxSeriesFromColumn($companyId, 'resolution_no', true);


            $refSeries = $this->extractTrailingNumber($validated['ref_no'], $maxRef + 1);
            $resSeries = $this->extractTrailingNumber($validated['resolution_no'], $maxRes + 1);

            $user = auth()->user();
            $createdBy = $user
                ? ($user->member_id ?? $user->ceo_id ?? $user->director_id ?? $user->full_name ?? (string) $user->id)
                : 'SYS';

            return AuthorizationLetter::create([
                'company_id'        => $companyId,
                'ref_no'            => trim($validated['ref_no']),
                'ref_series'        => $refSeries,
                'auth_date'         => $validated['auth_date'],
                'resolution_no'     => trim($validated['resolution_no']),
                'resolution_series' => $resSeries,
                'resolution_date'   => $validated['resolution_date'],
                'customer_ids'      => array_values(array_map('intval', $validated['customer_ids'])),
                'old_khata'         => $validated['old_khata'] ?? null,
                'old_khesra'        => $validated['old_khesra'] ?? null,
                'old_rakwa'         => $validated['old_rakwa'] ?? null,
                'old_decimal'       => $validated['old_decimal'] ?? null,
                'new_khata'         => trim($validated['new_khata']),
                'new_khesra'        => trim($validated['new_khesra']),
                'new_rakwa'         => trim($validated['new_rakwa']),
                'new_decimal'       => trim($validated['new_decimal']),
                'director_id'       => $validated['director_id'] ?? null,
                'director_name'     => trim($validated['director_name']),
                'director_din'      => trim((string) ($validated['director_din'] ?? '10876865')) ?: '10876865',
                'ceo_id'            => $validated['ceo_id'] ?? null,
                'ceo_name'          => trim($validated['ceo_name']),
                'ceo_din'           => trim((string) ($validated['ceo_din'] ?? '10876864')) ?: '10876864',
                'specimen_name'     => trim($validated['specimen_name']),
                'created_by'        => $createdBy,
                'status'            => $initialStatus,
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => $initialStatus === 'pending'
                ? 'Authorization Letter request submitted (Pending Approval)!'
                : 'Authorization Letter saved successfully!',
            'data'    => $letter,
        ], 201);
    }

    // =========================================================================
    // 6. SHOW SINGLE RECORD (For Edit Modal)
    // =========================================================================
    public function show($id)
    {
        $letter = AuthorizationLetter::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $letter,
        ]);
    }

    // =========================================================================
    // 7. UPDATE AUTHORIZATION LETTER
    // =========================================================================
    public function update(Request $request, $id)
    {
        $context = $this->safeGlobalContext();
        if (!$this->hasPerm($context, 'edit')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permission denied to edit Authorization Letter.',
            ], 403);
        }

        $letter = AuthorizationLetter::findOrFail($id);

        $validated = $request->validate([
            'company_id'      => 'required|integer|exists:companies,id',
            'ref_no'          => [
                'required',
                'string',
                'max:100',
                Rule::unique('authorization_letters', 'ref_no')
                    ->ignore($letter->id)
                    ->whereNull('deleted_at'),
            ],

            'auth_date'       => 'required|date',
            'resolution_no'   => 'required|string|max:50',
            'resolution_date' => 'required|date',
            'customer_ids'    => 'required|array|min:1',
            'customer_ids.*'  => 'integer|exists:customers,id',

            'old_khata'       => 'nullable|string|max:100',
            'old_khesra'      => 'nullable|string|max:100',
            'old_rakwa'       => 'nullable|string|max:100',
            'old_decimal'     => 'nullable|string|max:100',

            'new_khata'       => 'required|string|max:100',
            'new_khesra'      => 'required|string|max:100',
            'new_rakwa'       => 'required|string|max:100',
            'new_decimal'     => 'required|string|max:100',

            'director_id'     => 'nullable|integer',
            'director_name'   => 'required|string|max:150',
            'director_din'    => 'nullable|string|max:50',
            'ceo_id'          => 'nullable|integer',
            'ceo_name'        => 'required|string|max:150',
            'ceo_din'         => 'nullable|string|max:50',
            'specimen_name'   => 'required|string|max:150',
        ]);

        $letter->update([
            'company_id'        => (int) $validated['company_id'],
            'ref_no'            => trim($validated['ref_no']),
            'ref_series'        => $this->extractTrailingNumber($validated['ref_no'], $letter->ref_series),
            'auth_date'         => $validated['auth_date'],
            'resolution_no'     => trim($validated['resolution_no']),
            'resolution_series' => $this->extractTrailingNumber($validated['resolution_no'], $letter->resolution_series),
            'resolution_date'   => $validated['resolution_date'],
            'customer_ids'      => array_values(array_map('intval', $validated['customer_ids'])),
            'old_khata'         => $validated['old_khata'] ?? null,
            'old_khesra'        => $validated['old_khesra'] ?? null,
            'old_rakwa'         => $validated['old_rakwa'] ?? null,
            'old_decimal'       => $validated['old_decimal'] ?? null,
            'new_khata'         => trim($validated['new_khata']),
            'new_khesra'        => trim($validated['new_khesra']),
            'new_rakwa'         => trim($validated['new_rakwa']),
            'new_decimal'       => trim($validated['new_decimal']),
            'director_id'       => $validated['director_id'] ?? null,
            'director_name'     => trim($validated['director_name']),
            'director_din'      => trim((string) ($validated['director_din'] ?? '10876865')) ?: '10876865',
            'ceo_id'            => $validated['ceo_id'] ?? null,
            'ceo_name'          => trim($validated['ceo_name']),
            'ceo_din'           => trim((string) ($validated['ceo_din'] ?? '10876864')) ?: '10876864',
            'specimen_name'     => trim($validated['specimen_name']),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Authorization Letter updated successfully!',
            'data'    => $letter->fresh(),
        ]);
    }

    // =========================================================================
    // 8. DELETE, APPROVE, REJECT & BULK DELETE
    // =========================================================================
    public function destroy($id)
    {
        $context = $this->safeGlobalContext();
        if (!$this->hasPerm($context, 'delete')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permission denied to delete.',
            ], 403);
        }

        $letter = AuthorizationLetter::findOrFail($id);
        $letter->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Authorization Letter deleted successfully!',
        ]);
    }

    public function approve($id)
    {
        $context = $this->safeGlobalContext();
        if (!$this->hasPerm($context, 'appr')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permission denied to approve.',
            ], 403);
        }

        $letter = AuthorizationLetter::findOrFail($id);
        $letter->update(['status' => 'active']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Authorization Letter approved (Active)!',
        ]);
    }

    public function reject($id)
    {
        $context = $this->safeGlobalContext();
        if (!$this->hasPerm($context, 'rej')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permission denied to reject.',
            ], 403);
        }

        $letter = AuthorizationLetter::findOrFail($id);
        $letter->update(['status' => 'inactive']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Authorization Letter rejected (Inactive)!',
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->safeGlobalContext();
        if (!$this->hasPerm($context, 'delete')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permission denied to delete.',
            ], 403);
        }

        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $count = AuthorizationLetter::whereIn('id', $request->ids)->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "{$count} Authorization Letter(s) deleted successfully!",
        ]);
    }

    // =========================================================================
    // 9. PRINT / PDF VIEW RENDERER
    // =========================================================================
    public function printView(Request $request, $id)
    {
        if (!auth()->check() && $request->filled('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->query('token'));
            if ($accessToken) {
                auth()->login($accessToken->tokenable);
            }
        }

        $letter = AuthorizationLetter::with('company')->findOrFail($id);
        $company = $letter->company;

        // Footer ke liye companies table se is_head = 1 ka address
        $headCompany = Schema::hasColumn('companies', 'is_head')
            ? Company::where('is_head', 1)->first()
            : $company;

        $corporateAddress = $headCompany && !empty($headCompany->address)
            ? $headCompany->address
            : ($company->address ?? '');

        // Selected Multiple Customers
        $customers = $letter->customers_list;

        // Property Rows (Old row sirf tab jab user ne koi value bhari ho; New row hamesha)
        $propertyRows = [];
        if ($letter->hasOldRegistryRecord()) {
            $propertyRows[] = [
                'type'    => 'Old',
                'khata'   => $letter->old_khata ?: '-',
                'khesra'  => $letter->old_khesra ?: '-',
                'rakwa'   => $letter->old_rakwa ?: '-',
                'decimal' => $letter->old_decimal ?: '-',
            ];
        }

        $propertyRows[] = [
            'type'    => 'New',
            'khata'   => $letter->new_khata,
            'khesra'  => $letter->new_khesra,
            'rakwa'   => $letter->new_rakwa,
            'decimal' => $letter->new_decimal,
        ];

        return view('admin.prints.authorization_letter', compact(
            'letter',
            'company',
            'headCompany',
            'corporateAddress',
            'customers',
            'propertyRows'
        ));
    }
}
