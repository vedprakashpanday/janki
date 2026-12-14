<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\LedgerRegisterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

class LedgerRegisterController extends Controller
{
    public function __construct(private LedgerRegisterService $registerService) {}

    private function authenticateFromQueryToken(Request $request): void
    {
        if (!auth()->check() && $request->filled('token')) {
            $accessToken = PersonalAccessToken::findToken($request->query('token'));
            if ($accessToken && $accessToken->tokenable) {
                auth()->setUser($accessToken->tokenable);
            }
        }
    }

    private function hasAdminOrPrivilegedAccess($context): bool
    {
        if (!$context) {
            return false;
        }
        return (bool) (
            $context->is_god
            || $context->can_select_all_companies
            || $this->hasModuleAdminPower($context, 'ledger_reg')
            || $this->hasModuleAdminPower($context, 'ledger')
        );
    }

    private function canViewRegister($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }
        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('ledger_reg_view', $perms, true);
    }

    private function canPrintRegister($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }
        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('ledger_reg_print', $perms, true);
    }

    private function canEditDv($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }
        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('dv_edit', $perms, true) || in_array('dv_dir_edit', $perms, true);
    }

    private function resolveCompanyScope(Request $request, $context): ?int
    {
        $isAdmin = $this->hasAdminOrPrivilegedAccess($context);
        $compId  = $request->filled('company_id') ? (int) $request->input('company_id') : null;

        if (!$isAdmin && !empty($context->company_id)) {
            $compId = (int) $context->company_id;
        }

        return $compId;
    }

    public function getInitContext(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canViewRegister($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $isAdmin = $this->hasAdminOrPrivilegedAccess($context);

        $companiesQuery = DB::table('companies')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            })
            ->orderBy('company_name', 'asc');

        if (!$isAdmin && !empty($context->company_id)) {
            $companiesQuery->where('id', $context->company_id);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'can_select_all_companies' => $isAdmin,
                'can_print'                => $this->canPrintRegister($context),
                'can_edit_dv'              => $this->canEditDv($context),
                'locked_company_id'        => (!$isAdmin && !empty($context->company_id)) ? (int) $context->company_id : null,
                'companies'                => $companiesQuery->get(['id', 'company_name', 'company_code']),
            ],
        ]);
    }

    public function getHeadOfAccounts(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canViewRegister($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $companyId = $this->resolveCompanyScope($request, $context);
        $search    = trim((string) $request->input('q', ''));

        return response()->json([
            'status'  => 'success',
            'results' => $this->registerService->getHeadOfAccounts($companyId, $search),
        ]);
    }

    public function getChildLedgers(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canViewRegister($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $hoaId = (int) $request->input('head_of_account_id', 0);
        if ($hoaId <= 0) {
            return response()->json(['status' => 'success', 'results' => []]);
        }

        return response()->json([
            'status'  => 'success',
            'results' => $this->registerService->getChildLedgers($hoaId),
        ]);
    }

    public function getPersons(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canViewRegister($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $companyId       = $this->resolveCompanyScope($request, $context);
        $headOfAccountId = $request->filled('head_of_account_id') ? (int) $request->input('head_of_account_id') : null;
        $childLedgerId   = ($headOfAccountId && $request->filled('tbl_ledger_id')) ? (int) $request->input('tbl_ledger_id') : null;
        $search          = trim((string) $request->input('q', ''));
        $page            = max(1, (int) $request->input('page', 1));

        $payload = $this->registerService->searchPersons(
            $companyId,
            $headOfAccountId,
            $childLedgerId,
            $search,
            $page,
            20
        );

        return response()->json([
            'status'     => 'success',
            'results'    => $payload['results'],
            'pagination' => [
                'more' => (bool) $payload['more'],
            ],
            'total'      => $payload['total'],
        ]);
    }

    public function generate(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$this->canViewRegister($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            $report = $this->registerService->generateReport([
                'company_id'         => $this->resolveCompanyScope($request, $context),
                'head_of_account_id' => $request->input('head_of_account_id'),
                'tbl_ledger_id'      => $request->input('tbl_ledger_id'),
                'person'             => $request->input('person'),
                'date_from'          => $request->input('date_from'),
                'date_to'            => $request->input('date_to'),
                'month_from'         => $request->input('month_from'),
                'month_to'           => $request->input('month_to'),
            ]);

            $report['meta']['can_print']   = $this->canPrintRegister($context);
            $report['meta']['can_edit_dv'] = $this->canEditDv($context);

            foreach ($report['blocks'] as &$blk) {
                unset($blk['company_model']);
            }
            unset($blk);

            return response()->json([
                'status' => 'success',
                'data'   => $report,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function printReport(Request $request)
    {
        $this->authenticateFromQueryToken($request);

        $context = $this->getGlobalContext();
        if (!$context || !$this->canPrintRegister($context)) {
            abort(403, 'You do not have permission to print Ledger / Register.');
        }

        $report = $this->registerService->generateReport([
            'company_id'         => $this->resolveCompanyScope($request, $context),
            'head_of_account_id' => $request->input('head_of_account_id'),
            'tbl_ledger_id'      => $request->input('tbl_ledger_id'),
            'person'             => $request->input('person'),
            'date_from'          => $request->input('date_from'),
            'date_to'            => $request->input('date_to'),
            'month_from'         => $request->input('month_from'),
            'month_to'           => $request->input('month_to'),
        ]);

        return view('admin.ledger_register.print', compact('report'));
    }
}
