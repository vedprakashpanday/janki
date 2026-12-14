<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterheadTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LetterheadTemplateController extends Controller
{
    /**
     * Sensitive columns to never expose in template placeholder chips
     */
    protected array $hiddenColumns = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'deleted_at',
        'email_verified_at',
        'passkey',
        'pin',
    ];

    /**
     * Master Relational Schema Registry (Plug & Play)
     * Naya table jodne ke liye sirf yahan 1 entry add karein!
     */
    protected function getSchemaRegistry(): array
    {
        return [
            'employee' => [
                'label'      => 'Employee',
                'main_table' => 'adm_regist',
                'lookup_col' => 'member_id',
                'relations'  => [
                    // Single (1:1 / belongsTo) -> Direct Auto-Fill
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'branches' => [
                        'type' => 'single',
                        'table' => 'branches',
                        'local_key' => 'branch_id',
                        'foreign_key' => 'id',
                    ],
                    'departments' => [
                        'type' => 'single',
                        'table' => 'departments',
                        'local_key' => 'department_id',
                        'foreign_key' => 'id',
                    ],
                    'designations' => [
                        'type' => 'single',
                        'table' => 'designations',
                        'local_key' => 'designation_id',
                        'foreign_key' => 'id',
                    ],
                    // Multiple (1:Many) -> Dropdown Selection + Sibling Auto-Fill
                    'salaries' => [
                        'type' => 'multiple',
                        'table' => 'salaries',
                        'local_key' => 'id',
                        'foreign_key' => 'employee_id',
                        'label_cols' => ['salary_month', 'net_salary', 'id'],
                    ],
                    'employee_loans' => [
                        'type' => 'multiple',
                        'table' => 'employee_loans',
                        'local_key' => 'id',
                        'foreign_key' => 'employee_id',
                        'label_cols' => ['loan_amount', 'status', 'id'],
                    ],
                    'employee_loan_repayments' => [
                        'type' => 'multiple',
                        'table' => 'employee_loan_repayments',
                        'via_table' => 'employee_loans',
                        'via_local' => 'id',
                        'via_foreign' => 'employee_id',
                        'foreign_key' => 'employee_loan_id',
                        'label_cols' => ['emi_amount', 'repayment_date', 'id'],
                    ],
                    'employee_bank_details' => [
                        'type' => 'multiple',
                        'table' => 'employee_bank_details',
                        'local_key' => 'member_id',
                        'foreign_key' => 'member_id',
                        'label_cols' => ['bank_name', 'account_no', 'id'],
                    ],
                    'service_records' => [
                        'type' => 'multiple',
                        'table' => 'service_records',
                        'local_key' => 'id',
                        'foreign_key' => 'user_id',
                        'label_cols' => ['action_type', 'effective_date', 'id'],
                    ],
                    'travel_allowances' => [
                        'type' => 'multiple',
                        'table' => 'travel_allowances',
                        'local_key' => 'id',
                        'foreign_key' => 'employee_id',
                        'label_cols' => ['travel_date', 'total_amount', 'id'],
                    ],
                    'debit_vouchers' => [
                        'type' => 'multiple',
                        'table' => 'debit_vouchers',
                        'local_key' => 'member_id',
                        'foreign_key' => 'emp_id',
                        'label_cols' => ['dv_no', 'amount', 'voucher_date'],
                    ],
                    'site_visits' => [
                        'type' => 'multiple',
                        'table' => 'site_visits',
                        'local_key' => 'id',
                        'foreign_key' => 'employee_id',
                        'label_cols' => ['visit_date', 'id'],
                    ],
                    'attendances' => [
                        'type' => 'multiple',
                        'table' => 'attendances',
                        'local_key' => 'member_id',
                        'foreign_key' => 'user_id',
                        'label_cols' => ['attendance_date', 'status', 'id'],
                    ],
                ],
            ],

            'members' => [
                'label'      => 'Members (Associate)',
                'main_table' => 'members',
                'lookup_col' => 'member_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'branches' => [
                        'type' => 'single',
                        'table' => 'branches',
                        'local_key' => 'branch_id',
                        'foreign_key' => 'id',
                    ],
                    'departments' => [
                        'type' => 'single',
                        'table' => 'departments',
                        'local_key' => 'department_id',
                        'foreign_key' => 'id',
                    ],
                    'designations' => [
                        'type' => 'single',
                        'table' => 'designations',
                        'local_key' => 'designation_id',
                        'foreign_key' => 'id',
                    ],
                    'member_loans' => [
                        'type' => 'multiple',
                        'table' => 'member_loans',
                        'local_key' => 'member_id',
                        'foreign_key' => 'member_id',
                        'label_cols' => ['loan_amount', 'status', 'id'],
                    ],
                    'member_loan_repayments' => [
                        'type' => 'multiple',
                        'table' => 'member_loan_repayments',
                        'via_table' => 'member_loans',
                        'via_local' => 'member_id',
                        'via_foreign' => 'member_id',
                        'foreign_key' => 'member_loan_id',
                        'label_cols' => ['emi_amount', 'repayment_date', 'id'],
                    ],
                    'member_service_records' => [
                        'type' => 'multiple',
                        'table' => 'member_service_records',
                        'local_key' => 'id',
                        'foreign_key' => 'member_id_ref',
                        'label_cols' => ['action_type', 'effective_date', 'id'],
                    ],
                    'tbl_bank_details' => [
                        'type' => 'multiple',
                        'table' => 'tbl_bank_details',
                        'local_key' => 'member_id',
                        'foreign_key' => 'member_id',
                        'label_cols' => ['bank_name', 'account_no', 'id'],
                    ],
                    'debit_vouchers' => [
                        'type' => 'multiple',
                        'table' => 'debit_vouchers',
                        'local_key' => 'member_id',
                        'foreign_key' => 'emp_id',
                        'label_cols' => ['dv_no', 'amount', 'voucher_date'],
                    ],
                ],
            ],

            'customers' => [
                'label'      => 'Customers',
                'main_table' => 'customers',
                'lookup_col' => 'customer_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'branches' => [
                        'type' => 'single',
                        'table' => 'branches',
                        'local_key' => 'branch_id',
                        'foreign_key' => 'id',
                    ],
                    'tbl_bank_details' => [
                        'type' => 'single',
                        'table' => 'tbl_bank_details',
                        'local_key' => 'customer_code',
                        'foreign_key' => 'member_id',
                    ],
                    'bookings' => [
                        'type' => 'multiple',
                        'table' => 'bookings',
                        'local_key' => 'id',
                        'foreign_key' => 'customer_id',
                        'label_cols' => ['passbook_no', 'booking_no', 'net_payable_amount', 'id'],
                    ],
                    'booking_units' => [
                        'type' => 'multiple',
                        'table' => 'booking_units',
                        'via_table' => 'bookings',
                        'via_local' => 'id',
                        'via_foreign' => 'customer_id',
                        'foreign_key' => 'booking_id',
                        'label_cols' => ['unit_no', 'plot_no', 'total_price', 'id'],
                    ],
                    'booking_emis' => [
                        'type' => 'multiple',
                        'table' => 'booking_emis',
                        'via_table' => 'bookings',
                        'via_local' => 'id',
                        'via_foreign' => 'customer_id',
                        'foreign_key' => 'booking_id',
                        'label_cols' => ['emi_no', 'due_date', 'emi_amount', 'status'],
                    ],
                    'receipt_vouchers' => [
                        'type' => 'multiple',
                        'table' => 'receipt_vouchers',
                        'local_key' => 'id',
                        'foreign_key' => 'customer_id',
                        'label_cols' => ['receipt_no', 'amount', 'receipt_date'],
                    ],
                    'declaration_forms' => [
                        'type' => 'multiple',
                        'table' => 'declaration_forms',
                        'local_key' => 'id',
                        'foreign_key' => 'customer_id',
                        'label_cols' => ['declaration_no', 'created_at', 'id'],
                    ],
                ],
            ],

            'super_admins' => [
                'label'      => 'Super Admins (CEO)',
                'main_table' => 'super_admins',
                'lookup_col' => 'ceo_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'multiple',
                        'table' => 'companies',
                        'pivot_table' => 'company_director',
                        'pivot_local' => 'id',
                        'pivot_foreign' => 'ceo_id',
                        'pivot_target' => 'company_id',
                        'label_cols' => ['company_name', 'company_code', 'id'],
                    ],
                ],
            ],

            'directors' => [
                'label'      => 'Directors',
                'main_table' => 'directors',
                'lookup_col' => 'director_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'multiple',
                        'table' => 'companies',
                        'pivot_table' => 'company_director',
                        'pivot_local' => 'id',
                        'pivot_foreign' => 'director_id',
                        'pivot_target' => 'company_id',
                        'label_cols' => ['company_name', 'company_code', 'id'],
                    ],
                ],
            ],

            'vendors' => [
                'label'      => 'Vendors',
                'main_table' => 'vendors',
                'lookup_col' => 'vendor_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'branches' => [
                        'type' => 'single',
                        'table' => 'branches',
                        'local_key' => 'branch_id',
                        'foreign_key' => 'id',
                    ],
                    'tbl_bank_details' => [
                        'type' => 'multiple',
                        'table' => 'tbl_bank_details',
                        'local_key' => 'vendor_id',
                        'foreign_key' => 'member_id',
                        'label_cols' => ['bank_name', 'account_no', 'id'],
                    ],
                    'debit_vouchers' => [
                        'type' => 'multiple',
                        'table' => 'debit_vouchers',
                        'local_key' => 'vendor_id',
                        'foreign_key' => 'emp_id',
                        'label_cols' => ['dv_no', 'amount', 'voucher_date'],
                    ],
                ],
            ],

            'landowners' => [
                'label'      => 'Landowners',
                'main_table' => 'landowners',
                'lookup_col' => 'land_owner_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'branches' => [
                        'type' => 'single',
                        'table' => 'branches',
                        'local_key' => 'branch_id',
                        'foreign_key' => 'id',
                    ],
                    'phases' => [
                        'type' => 'single',
                        'table' => 'phases',
                        'local_key' => 'phase_id',
                        'foreign_key' => 'id',
                    ],
                    'tbl_bank_details' => [
                        'type' => 'multiple',
                        'table' => 'tbl_bank_details',
                        'local_key' => 'land_owner_id',
                        'foreign_key' => 'member_id',
                        'label_cols' => ['bank_name', 'account_no', 'id'],
                    ],
                    'debit_vouchers' => [
                        'type' => 'multiple',
                        'table' => 'debit_vouchers',
                        'local_key' => 'land_owner_id',
                        'foreign_key' => 'emp_id',
                        'label_cols' => ['dv_no', 'amount', 'voucher_date'],
                    ],
                ],
            ],

            'agents' => [
                'label'      => 'Agents',
                'main_table' => 'agents',
                'lookup_col' => 'agent_id',
                'relations'  => [
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'branches' => [
                        'type' => 'single',
                        'table' => 'branches',
                        'local_key' => 'branch_id',
                        'foreign_key' => 'id',
                    ],
                    'phases' => [
                        'type' => 'single',
                        'table' => 'phases',
                        'local_key' => 'phase_id',
                        'foreign_key' => 'id',
                    ],
                ],
            ],

            'company' => [
                'label'      => 'Company',
                'main_table' => 'companies',
                'lookup_col' => 'id',
                'relations'  => [
                    'branches' => [
                        'type' => 'multiple',
                        'table' => 'branches',
                        'local_key' => 'id',
                        'foreign_key' => 'company_id',
                        'label_cols' => ['branch_name', 'branch_id', 'id'],
                    ],
                    'projects' => [
                        'type' => 'multiple',
                        'table' => 'projects',
                        'local_key' => 'id',
                        'foreign_key' => 'company_id',
                        'label_cols' => ['project_name', 'project_code', 'id'],
                    ],
                    'phases' => [
                        'type' => 'multiple',
                        'table' => 'phases',
                        'local_key' => 'id',
                        'foreign_key' => 'company_id',
                        'label_cols' => ['phase_name', 'id'],
                    ],
                ],
            ],

            'branches' => [
                'label'      => 'Branches',
                'main_table' => 'branches',
                'lookup_col' => 'id',
                'relations'  => [
                    'companies' => [
                        'type' => 'single',
                        'table' => 'companies',
                        'local_key' => 'company_id',
                        'foreign_key' => 'id',
                    ],
                    'projects' => [
                        'type' => 'multiple',
                        'table' => 'projects',
                        'local_key' => 'id',
                        'foreign_key' => 'branch_id',
                        'label_cols' => ['project_name', 'project_code', 'id'],
                    ],
                    'phases' => [
                        'type' => 'multiple',
                        'table' => 'phases',
                        'local_key' => 'id',
                        'foreign_key' => 'branch_id',
                        'label_cols' => ['phase_name', 'id'],
                    ],
                ],
            ],

            'others' => [
                'label'      => 'Others (Manual / Custom)',
                'main_table' => null,
                'lookup_col' => null,
                'relations'  => [],
            ],
        ];
    }

    /**
     * Get filtered column listing for a table
     */
    protected function getTableColumns(?string $table): array
    {
        if (!$table || !Schema::hasTable($table)) {
            return [];
        }

        $cols = Schema::getColumnListing($table);
        return array_values(array_filter($cols, fn($c) => !in_array($c, $this->hiddenColumns, true)));
    }

    /**
     * Format date values safely to DD/MM/YYYY if column looks like a date
     */
    protected function formatColumnValue(string $colName, $value)
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $strVal = (string) $value;
        $isDateCol = str_ends_with($colName, '_date')
            || in_array($colName, ['doj', 'dob', 'd_o_l', 'registration_date', 'booking_date', 'due_date', 'repayment_date', 'voucher_date', 'receipt_date', 'visit_date', 'attendance_date', 'travel_date', 'effective_date'], true);

        if ($isDateCol && preg_match('/^\d{4}-\d{2}-\d{2}/', $strVal)) {
            try {
                return \Carbon\Carbon::parse(substr($strVal, 0, 10))->format('d/m/Y');
            } catch (\Exception $e) {
                return $strVal;
            }
        }

        return $strVal;
    }

    // =========================================================================
    // 1. LIST ALL TEMPLATES
    // =========================================================================
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = LetterheadTemplate::with('company')->orderBy('id', 'desc');

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', strtolower(trim($request->category)));
        }

        if ($request->boolean('only_active')) {
            $query->where('is_active', true);
        }

        if ($context && !$context->is_god && !$context->is_director && !empty($context->company_id)) {
            $query->where(function ($q) use ($context) {
                $q->whereNull('company_id')->orWhere('company_id', $context->company_id);
            });
        }

        return response()->json([
            'status' => 'success',
            'data'   => $query->get(),
        ]);
    }

    // =========================================================================
    // 2. STORE NEW MASTER TEMPLATE
    // =========================================================================
    public function store(Request $request)
    {
        $request->validate([
            'template_name'   => 'required|string|max:255',
            'category'        => 'required|string|max:100',
            'default_subject' => 'nullable|string|max:255',
            'content'         => 'required|string',
        ]);

        $companyId = ($request->company_id === 'global' || empty($request->company_id))
            ? null
            : $request->company_id;

        $template = LetterheadTemplate::create([
            'company_id'      => $companyId,
            'category'        => strtolower(trim($request->category)),
            'template_name'   => $request->template_name,
            'default_subject' => $request->default_subject,
            'content'         => $request->content,
            'is_active'       => $request->has('is_active') ? (bool)$request->is_active : true,
            'created_by'      => auth()->id() ?? 1,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master Letterhead Template Saved Successfully!',
            'data'    => $template,
        ]);
    }

    // =========================================================================
    // 3. SHOW SINGLE TEMPLATE
    // =========================================================================
    public function show($id)
    {
        $template = LetterheadTemplate::findOrFail($id);
        return response()->json([
            'status' => 'success',
            'data'   => $template,
        ]);
    }

    // =========================================================================
    // 4. UPDATE TEMPLATE
    // =========================================================================
    public function update(Request $request, $id)
    {
        $template = LetterheadTemplate::findOrFail($id);

        $request->validate([
            'template_name'   => 'required|string|max:255',
            'category'        => 'required|string|max:100',
            'default_subject' => 'nullable|string|max:255',
            'content'         => 'required|string',
        ]);

        $companyId = ($request->company_id === 'global' || empty($request->company_id))
            ? null
            : $request->company_id;

        $template->update([
            'company_id'      => $companyId,
            'category'        => strtolower(trim($request->category)),
            'template_name'   => $request->template_name,
            'default_subject' => $request->default_subject,
            'content'         => $request->content,
            'is_active'       => $request->has('is_active') ? (bool)$request->is_active : $template->is_active,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master Template Updated Successfully!',
            'data'    => $template,
        ]);
    }

    // =========================================================================
    // 5. DELETE TEMPLATE
    // =========================================================================
    public function destroy($id)
    {
        $template = LetterheadTemplate::findOrFail($id);
        $template->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Master Template Deleted Successfully!',
        ]);
    }

    // =========================================================================
    // 6. GET RELATIONAL SCHEMA (TABLES + COLUMNS) FOR A CATEGORY
    // =========================================================================
    public function getSchema($category)
    {
        $catKey = strtolower(trim($category));
        $registry = $this->getSchemaRegistry();

        // List all available categories for dropdown population
        $categories = collect($registry)->map(fn($item, $key) => [
            'key'   => $key,
            'label' => $item['label'],
        ])->values();

        if (!isset($registry[$catKey])) {
            return response()->json([
                'status'     => 'success',
                'categories' => $categories,
                'category'   => $catKey,
                'groups'     => [],
            ]);
        }

        $config = $registry[$catKey];
        $groups = [];

        // A. Main Table Group
        if (!empty($config['main_table'])) {
            $mainTable = $config['main_table'];
            $cols = $this->getTableColumns($mainTable);
            if (!empty($cols)) {
                $groups[] = [
                    'table'   => $mainTable,
                    'type'    => 'main',
                    'label'   => $mainTable . ' (Main Record - Auto Fill)',
                    'columns' => array_map(fn($c) => [
                        'column' => $c,
                        'tag'    => "{$mainTable}.{$c}",
                    ], $cols),
                ];
            }
        }

        // B. Relational Tables (Single & Multiple)
        foreach ($config['relations'] as $relKey => $rel) {
            $relTable = $rel['table'];
            $cols = $this->getTableColumns($relTable);
            if (!empty($cols)) {
                $typeTag = $rel['type'] === 'single' ? 'Auto Fill' : 'Multi-Select Dropdown';
                $groups[] = [
                    'table'   => $relTable,
                    'type'    => $rel['type'],
                    'label'   => "{$relTable} ({$typeTag})",
                    'columns' => array_map(fn($c) => [
                        'column' => $c,
                        'tag'    => "{$relTable}.{$c}",
                    ], $cols),
                ];
            }
        }

        return response()->json([
            'status'     => 'success',
            'categories' => $categories,
            'category'   => $catKey,
            'groups'     => $groups,
        ]);
    }

    // =========================================================================
    // 7. RESOLVE TEMPLATE PLACEHOLDERS FOR SELECTED ENTITY
    // =========================================================================
    public function resolveTemplate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:letterhead_templates,id',
            'entity_code' => 'nullable|string',
        ]);

        $template = LetterheadTemplate::findOrFail($request->template_id);
        $entityCode = trim((string) $request->entity_code);
        $catKey = strtolower(trim($template->category));
        $registry = $this->getSchemaRegistry();

        // Extract all {{ ... }} placeholders from template content & subject
        $combinedText = ($template->default_subject ?? '') . ' ' . ($template->content ?? '');
        preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', $combinedText, $matches);
        $usedTags = array_values(array_unique($matches[1] ?? []));

        // Group used tags by table name (e.g., ['adm_regist' => ['doj', 'full_name'], 'bookings' => ['passbook_no']])
        $tagsByTable = [];
        $customTags = [];

        foreach ($usedTags as $tag) {
            if (str_contains($tag, '.')) {
                [$tbl, $col] = explode('.', $tag, 2);
                if ($tbl === 'custom') {
                    $customTags[] = $tag;
                } else {
                    $tagsByTable[$tbl][] = $col;
                }
            } else {
                // Legacy flat tag support (e.g., {{name}}, {{mobile}})
                $customTags[] = $tag;
            }
        }

        $singleValues = []; // ['table.col' => 'formatted value']
        $multiRecords = []; // ['bookings' => ['label' => ..., 'used_columns' => [...], 'records' => [...]]]
        $manualFields = []; // [['tag' => 'custom.reason', 'label' => 'Reason']]

        $config = $registry[$catKey] ?? null;

        // Fetch Main Entity Row if entityCode is provided and category has a main_table
        $mainRow = null;
        if ($config && !empty($config['main_table']) && $entityCode !== '' && !in_array(strtolower($entityCode), ['all', 'all employees', 'all members', 'all directors', 'all ceos', 'manual'])) {
            $mainTable = $config['main_table'];
            $lookupCol = $config['lookup_col'];

            if (Schema::hasTable($mainTable)) {
                $q = DB::table($mainTable)->where($lookupCol, $entityCode);
                // Fallback for landowners alternate column name if needed
                if ($mainTable === 'landowners' && Schema::hasColumn('landowners', 'landowner_id')) {
                    $q->orWhere('landowner_id', $entityCode);
                }
                $mainRow = $q->first();
            }
        }

        // Resolve Main Table Tags
        if ($config && !empty($config['main_table'])) {
            $mainTable = $config['main_table'];
            $neededCols = $tagsByTable[$mainTable] ?? [];
            foreach ($neededCols as $col) {
                $val = ($mainRow && property_exists($mainRow, $col))
                    ? $this->formatColumnValue($col, $mainRow->$col)
                    : '';
                $singleValues["{$mainTable}.{$col}"] = $val;
            }
            unset($tagsByTable[$mainTable]);
        }

        // Resolve Relational Tables (Single vs Multiple)
        if ($config && !empty($config['relations'])) {
            foreach ($config['relations'] as $relKey => $rel) {
                $relTable = $rel['table'];
                if (!isset($tagsByTable[$relTable])) {
                    continue;
                }

                $neededCols = array_values(array_unique($tagsByTable[$relTable]));
                unset($tagsByTable[$relTable]);

                if (!$mainRow || !Schema::hasTable($relTable)) {
                    // Entity not selected yet -> expose as manual/empty placeholders
                    foreach ($neededCols as $col) {
                        $singleValues["{$relTable}.{$col}"] = '';
                    }
                    continue;
                }

                // CASE 1: SINGLE RELATION (1:1 / belongsTo) -> Auto-Fill Directly
                if ($rel['type'] === 'single') {
                    $localKey = $rel['local_key'];
                    $foreignKey = $rel['foreign_key'];
                    $localVal = property_exists($mainRow, $localKey) ? $mainRow->$localKey : null;

                    $relRow = ($localVal !== null && $localVal !== '')
                        ? DB::table($relTable)->where($foreignKey, $localVal)->first()
                        : null;

                    foreach ($neededCols as $col) {
                        $val = ($relRow && property_exists($relRow, $col))
                            ? $this->formatColumnValue($col, $relRow->$col)
                            : '';
                        $singleValues["{$relTable}.{$col}"] = $val;
                    }
                }
                // CASE 2: MULTIPLE RELATION (1:Many) -> Return Dropdown Options + Full Row Data
                elseif ($rel['type'] === 'multiple') {
                    $rows = collect();

                    if (!empty($rel['pivot_table'])) {
                        // Many-to-Many via pivot (e.g., directors <-> company_director <-> companies)
                        $localVal = property_exists($mainRow, $rel['pivot_local']) ? $mainRow->{$rel['pivot_local']} : null;
                        if ($localVal !== null && Schema::hasTable($rel['pivot_table'])) {
                            $targetIds = DB::table($rel['pivot_table'])
                                ->where($rel['pivot_foreign'], $localVal)
                                ->pluck($rel['pivot_target'])
                                ->filter()
                                ->toArray();
                            if (!empty($targetIds)) {
                                $rows = DB::table($relTable)->whereIn('id', $targetIds)->get();
                            }
                        }
                    } elseif (!empty($rel['via_table'])) {
                        // Indirect HasManyThrough (e.g., customers -> bookings -> booking_units / booking_emis)
                        $localVal = property_exists($mainRow, $rel['via_local']) ? $mainRow->{$rel['via_local']} : null;
                        if ($localVal !== null && Schema::hasTable($rel['via_table'])) {
                            $parentIds = DB::table($rel['via_table'])
                                ->where($rel['via_foreign'], $localVal)
                                ->pluck('id')
                                ->toArray();
                            if (!empty($parentIds)) {
                                $rows = DB::table($relTable)
                                    ->whereIn($rel['foreign_key'], $parentIds)
                                    ->orderBy('id', 'desc')
                                    ->get();
                            }
                        }
                    } else {
                        // Direct HasMany (e.g., customers -> bookings, receipt_vouchers)
                        $localVal = property_exists($mainRow, $rel['local_key']) ? $mainRow->{$rel['local_key']} : null;
                        if ($localVal !== null && $localVal !== '') {
                            $rows = DB::table($relTable)
                                ->where($rel['foreign_key'], $localVal)
                                ->orderBy('id', 'desc')
                                ->get();
                        }
                    }

                    // Format every row so frontend dropdown can auto-fill all sibling columns instantly
                    $labelCols = $rel['label_cols'] ?? ['id'];
                    $formattedRows = $rows->map(function ($r, $idx) use ($relTable, $neededCols, $labelCols) {
                        $labelParts = [];
                        foreach ($labelCols as $lc) {
                            if (property_exists($r, $lc) && $r->$lc !== null && $r->$lc !== '') {
                                $labelParts[] = ucwords(str_replace('_', ' ', $lc)) . ': ' . $this->formatColumnValue($lc, $r->$lc);
                            }
                        }
                        $optionLabel = !empty($labelParts) ? implode(' | ', $labelParts) : ('Record #' . ($r->id ?? ($idx + 1)));

                        $mappedValues = [];
                        foreach ($neededCols as $col) {
                            $mappedValues["{$relTable}.{$col}"] = property_exists($r, $col)
                                ? $this->formatColumnValue($col, $r->$col)
                                : '';
                        }

                        return [
                            'row_id' => $r->id ?? ($idx + 1),
                            'label'  => $optionLabel,
                            'values' => $mappedValues,
                        ];
                    })->values()->toArray();

                    $multiRecords[$relTable] = [
                        'table'        => $relTable,
                        'title'        => 'Select ' . ucwords(str_replace('_', ' ', $relTable)),
                        'used_tags'    => array_map(fn($c) => "{$relTable}.{$c}", $neededCols),
                        'records'      => $formattedRows,
                    ];
                }
            }
        }

        // Any remaining table.col tags not in category schema -> treat as manual input fields
        foreach ($tagsByTable as $tbl => $cols) {
            foreach (array_unique($cols) as $col) {
                $tag = "{$tbl}.{$col}";
                $manualFields[] = [
                    'tag'   => $tag,
                    'label' => ucwords(str_replace('_', ' ', "{$tbl} - {$col}")),
                ];
            }
        }

        // Custom / Legacy flat tags -> manual input fields
        foreach (array_unique($customTags) as $tag) {
            $cleanLabel = str_starts_with($tag, 'custom.') ? substr($tag, 7) : $tag;
            $manualFields[] = [
                'tag'   => $tag,
                'label' => ucwords(str_replace('_', ' ', $cleanLabel)),
            ];
        }

        return response()->json([
            'status'        => 'success',
            'template'      => $template,
            'single_values' => $singleValues,
            'multi_records' => $multiRecords,
            'manual_fields' => $manualFields,
        ]);
    }

    // =========================================================================
    // 8. LEGACY COMPATIBILITY: ENTITY DETAILS LOOKUP
    // =========================================================================
    public function getEntityDetails(Request $request)
    {
        $code = trim((string) $request->query('code'));
        if (!$code) {
            return response()->json(['status' => 'error', 'message' => 'Code is required'], 400);
        }

        $emp = DB::table('adm_regist')->where('member_id', $code)->first();
        if ($emp) {
            $desgName = 'Employee';
            if (!empty($emp->designation_id)) {
                $d = DB::table('designations')->where('id', $emp->designation_id)->first();
                if ($d) $desgName = $d->designation_name;
            }
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'name'        => $emp->full_name ?? '',
                    'id'          => $emp->member_id,
                    'father_name' => $emp->father_name ?? '',
                    'mobile'      => $emp->contact_no ?? $emp->mobile ?? '',
                    'email'       => $emp->email ?? '',
                    'address'     => $emp->communication_address ?? $emp->address ?? '',
                    'designation' => $desgName,
                    'doj'         => !empty($emp->doj) ? \Carbon\Carbon::parse($emp->doj)->format('d/m/Y') : '',
                ],
            ]);
        }

        $cust = DB::table('customers')->where('customer_id', $code)->first();
        if ($cust) {
            $regDate = $cust->registration_date ?? $cust->booking_date ?? null;
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'name'        => $cust->customer_name ?? $cust->full_name ?? '',
                    'id'          => $cust->customer_id,
                    'father_name' => $cust->father_name ?? '',
                    'mobile'      => $cust->mobile ?? $cust->customer_mobile ?? '',
                    'email'       => $cust->email ?? '',
                    'address'     => $cust->communication_address ?? $cust->present_address ?? $cust->address ?? '',
                    'designation' => 'Customer',
                    'doj'         => $regDate ? \Carbon\Carbon::parse($regDate)->format('d/m/Y') : '',
                ],
            ]);
        }

        $mem = DB::table('members')->where('member_id', $code)->first();
        if ($mem) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'name'        => $mem->member_name ?? $mem->full_name ?? '',
                    'id'          => $mem->member_id,
                    'father_name' => $mem->father_name ?? '',
                    'mobile'      => $mem->mobile ?? '',
                    'email'       => $mem->email ?? '',
                    'address'     => $mem->communication_address ?? $mem->address ?? '',
                    'designation' => 'Member',
                    'doj'         => !empty($mem->doj) ? \Carbon\Carbon::parse($mem->doj)->format('d/m/Y') : '',
                ],
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'Entity not found'], 404);
    }
}
