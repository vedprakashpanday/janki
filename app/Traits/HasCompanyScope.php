<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasCompanyScope
{
    public static function bootHasCompanyScope(): void
    {
        static::addGlobalScope('tenant_company_scope', function (Builder $builder) {
            if (app()->runningInConsole()) {
                return;
            }

            $req = request();
            if (!$req) {
                return;
            }

            // Property Map exception (All companies visible)
            $referer = strtolower((string) $req->headers->get('referer', ''));
            $path    = strtolower((string) $req->path());
            if (
                str_contains($referer, 'master-map-viewer')
                || str_contains($referer, 'master-map-print')
                || str_contains($referer, 'map-entities')
                || str_contains($path, 'master-map')
                || str_contains($path, 'map-entit')
                || $req->boolean('for_map')
                || $req->boolean('all_companies')
            ) {
                return;
            }

            $user = auth('sanctum')->user() ?? auth()->user() ?? $req->user();
            if (!$user) {
                return;
            }

            $baseCtrl = app(\App\Http\Controllers\Controller::class);
            $ctx = $baseCtrl->getGlobalContext();
            if (!$ctx || $ctx->is_god || $ctx->can_select_all_companies) {
                return;
            }

            $allowedIds = $baseCtrl->getAllowedCompanyIds($ctx);
            $table = $builder->getModel()->getTable();
            $col   = $table . '.company_id';

            if (empty($allowedIds)) {
                $builder->whereRaw('1 = 0');
                return;
            }

            // Global nullable models (Ledger, Notice, LetterheadTemplate)
            if (property_exists(static::class, 'allowNullCompany') && static::$allowNullCompany === true) {
                $builder->where(function ($q) use ($col, $allowedIds) {
                    $q->whereNull($col)->orWhereIn($col, $allowedIds);
                });
            } else {
                $builder->whereIn($col, $allowedIds);
            }
        });
    }
}
