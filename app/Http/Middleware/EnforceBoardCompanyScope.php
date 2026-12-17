<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnforceBoardCompanyScope
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->getTable() === 'directors' && !empty($user->company_id)) {
            // Property Map par Director ko sabhi companies ke maps dekhne ki chhoot
            $referer = strtolower((string) $request->headers->get('referer', ''));
            if (
                str_contains($referer, 'master-map-viewer')
                || str_contains($referer, 'master-map-print')
                || str_contains($referer, 'map-entities')
                || $request->boolean('for_map')
            ) {
                return $next($request);
            }

            $companyId = $user->company_id;


            // GET filters aur missing company_id par Director ki company force karein
            $mergeData = ['company_id' => $companyId];
            if ($request->has('filter_company_id')) {
                $mergeData['filter_company_id'] = $companyId;
            }
            $request->merge($mergeData);
        }

        return $next($request);
    }
}
