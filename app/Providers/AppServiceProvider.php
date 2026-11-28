<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // $this->registerPolicies(); (Agar Laravel 10 hai toh ye line hogi)

        // 🔥 THE GOD MODE BYPASS 🔥
        Gate::before(function ($user, $ability) {
            $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
            
            // Agar login user developer hai, toh usko har cheez ki permission automatically mil jayegi
            if (in_array($user->email, $developerEmails)) {
                return true;
            }
            return null; // Baki sabke liye normal Spatie rules chalenge
        });

        $queries = [];
        $startTime = microtime(true);

        DB::listen(function ($query) use (&$queries) {
            // 1. Aapka purana 50ms slow query logger
            if ($query->time > 50) { 
                Log::info('Time: ' . $query->time . 'ms | Query: ' . $query->sql);
                Log::info('Bindings: ' . json_encode($query->bindings));
                Log::info('-----------------------------------------');
            }

            // 2. Har query ko count aur trace karne ke liye (N+1 pakadne ke liye)
            $caller = collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15))
                ->first(fn ($frame) => isset($frame['file']) && !str_contains($frame['file'], 'vendor'));

            $queries[] = [
                'time_ms' => $query->time,
                'sql'     => $query->sql,
                'file'    => isset($caller['file']) ? basename($caller['file']) . ':' . ($caller['line'] ?? 0) : 'vendor',
            ];
        });

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        app()->terminating(function () use (&$queries, $startTime) {
            $totalMs = round((microtime(true) - $startTime) * 1000, 2);
            $dbMs = round(collect($queries)->sum('time_ms'), 2);
            $topSlow = collect($queries)->sortByDesc('time_ms')->take(10)->values()->all();

            Log::info('=== REQUEST PROFILE ===', [
                'url'            => request()->fullUrl(),
                'total_php_ms'   => $totalMs,
                'total_db_ms'    => $dbMs,
                'query_count'    => count($queries),
                'top_10_queries' => $topSlow,
            ]);
        });
    }
}