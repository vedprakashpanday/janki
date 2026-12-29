<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnforceBoardCompanyScope
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        // Property Map par sabhi companies allowed
        $referer = strtolower((string) $request->headers->get('referer', ''));
        $path    = strtolower((string) $request->path());
        if (
            str_contains($referer, 'master-map-viewer')
            || str_contains($referer, 'master-map-print')
            || str_contains($referer, 'map-entities')
            || str_contains($path, 'master-map')
            || str_contains($path, 'map-entit')
            || $request->boolean('for_map')
            || $request->boolean('all_companies')
        ) {
            return $next($request);
        }

        $baseCtrl = app(\App\Http\Controllers\Controller::class);
        $ctx = $baseCtrl->getGlobalContext();
        if (!$ctx || $ctx->is_god || $ctx->can_select_all_companies) {
            return $next($request);
        }

        if ($ctx->is_director || !empty($ctx->is_company_admin)) {
            $allowedIds = $baseCtrl->getAllowedCompanyIds($ctx);

            if (count($allowedIds) === 1) {
                $mergeData = ['company_id' => $allowedIds[0]];
                if ($request->has('filter_company_id')) {
                    $mergeData['filter_company_id'] = $allowedIds[0];
                }
                $request->merge($mergeData);
            } elseif (count($allowedIds) > 1) {
                foreach (['company_id', 'filter_company_id'] as $key) {
                    if ($request->filled($key) && is_numeric($request->input($key))) {
                        if (!in_array((int) $request->input($key), $allowedIds, true)) {
                            return response()->json([
                                'status'  => 'error',
                                'message' => 'Unauthorized Company Scope!'
                            ], 403);
                        }
                    }
                }
            }
        }

        return $next($request);
    }
}
