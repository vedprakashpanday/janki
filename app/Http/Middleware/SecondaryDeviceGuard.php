<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeLogin;
use App\Models\AttendanceTimeWindow;
use Carbon\Carbon;

class SecondaryDeviceGuard
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->currentAccessToken()) {
            $token = $user->currentAccessToken();
            $tokenName = $token->name;
            $isSecondaryMode = false;

            // Employee portal tokens (_P_ ya _S_) par Zero-Trust checks
            if ($user instanceof Employee && (str_contains($tokenName, '_S_') || str_contains($tokenName, '_P_'))) {
                $login = EmployeeLogin::where('user_id', $user->member_id)->first();

                // Agar login record hi nahi hai ya Admin ne p_status deny kar diya hai
                if (!$login || $login->p_status !== 'allow') {
                    $token->delete();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Access revoked by Admin. Please login again.'
                    ], 401);
                }

                // CASE 1: Secondary Device Token (_S_)
                if (str_contains($tokenName, '_S_')) {
                    // Base token extract karein (e.g. DEV-xxxx) taaki prefix mismatch pe false logout na ho
                    $baseToken = $tokenName;
                    if (preg_match('/_(P|S|O)_(.+)$/', $tokenName, $m)) {
                        $baseToken = $m[2];
                    }

                    $isBoundSecondary = !empty($login->secondary_device) && str_ends_with($login->secondary_device, '_' . $baseToken);

                    if (!$isBoundSecondary || !$this->isSecondaryWindowActive($login)) {
                        $token->delete();
                        return response()->json([
                            'status'  => 'error',
                            'message' => 'Secondary device access has expired or been revoked!'
                        ], 401);
                    }
                    $isSecondaryMode = true;
                }

                // CASE 2: Primary Device Token (_P_)
                elseif (str_contains($tokenName, '_P_')) {
                    // Own Primary Device check (Shared primary devices ke liye passkey login chalta rahega)
                    if ($login->primary_device === $tokenName) {
                        $deviceType = $login->primary_device_type ?? 'office';

                        // Office = 24 hrs Primary | Personal = login_start to logout_start Primary, baaki Secondary
                        if ($deviceType === 'personal' && !$this->isWithinPersonalShift($login)) {
                            $isSecondaryMode = true;
                        }
                    }
                }
            } elseif (str_contains($tokenName, '_S_')) {
                // Non-employee portals (e.g. Member) ke liye fallback
                $isSecondaryMode = true;
            }

            // =================================================================
            // SECONDARY MODE RESTRICTIONS ENFORCEMENT
            // =================================================================
            if ($isSecondaryMode) {
                $request->attributes->add(['is_secondary_device' => true]);

                // 1. BLOCKED ACTIONS (Export, Print, Delete)
                if (
                    $request->is('api/*/export*') ||
                    $request->is('api/*/print*') ||
                    $request->is('api/*/delete*') ||
                    $request->is('api/*/bulk-delete*')
                ) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Action blocked on Secondary / After-Hours Personal Device.'
                    ], 403);
                }

                // 2. DATA BLOCKER (Datatables & Cards ko Empty Array bhejna)
                if ($request->isMethod('get')) {
                    $safeUrls = [
                        'auth/me',
                        'dashboard',
                        'dropdown',
                        'get-active',
                        'get-branches',
                        'get-departments',
                        'get-employees',
                        'tasks',
                        'notice',
                        'welcome-letter',
                        'terms-conditions',
                        'rules-regulations', // 👈 Allowed read-only on secondary device
                        'context',
                        'next-id',                        'site-visits/search-',

                        'search-sponsor',
                        'available-designations',
                        'search-companies',
                        'search-branches',
                        'search-departments',
                        'companies',
                        'branches',
                        'departments',
                        'designations',
                        'phases',
                        'search-dynamic-list',
                        'check-early-off-status',
                        'notifications/unread',
                        'my-alerts',
                        'my-notices',
                        'leave-applications',
                        'short-leave-status'
                    ];

                    $isSafe = false;
                    foreach ($safeUrls as $url) {
                        if (str_contains($request->url(), $url)) {
                            $isSafe = true;
                            break;
                        }
                    }

                    if (!$isSafe) {
                        return response()->json([
                            'status'          => 'success',
                            'draw'            => intval($request->input('draw', 1)),
                            'recordsTotal'    => 0,
                            'recordsFiltered' => 0,
                            'data'            => []
                        ]);
                    }
                }
            }
        }

        return $next($request);
    }

    /**
     * Secondary Device Time Window Checker (Strict IST + Indefinite Mode)
     */
    private function isSecondaryWindowActive(EmployeeLogin $login): bool
    {
        if ($login->s_status !== 'allow') {
            return false;
        }

        $nowIST      = Carbon::now('Asia/Kolkata');
        $currentDate = $nowIST->format('Y-m-d');
        $currentTime = $nowIST->format('H:i:s');

        if (!empty($login->s_date_from) && $currentDate < $login->s_date_from) {
            return false;
        }

        if (!empty($login->s_date_to) && $currentDate > $login->s_date_to) {
            return false;
        }

        if (!empty($login->s_time_from) && !empty($login->s_time_to)) {
            if ($login->s_time_from < $login->s_time_to) {
                return ($currentTime >= $login->s_time_from && $currentTime <= $login->s_time_to);
            }
            return ($currentTime >= $login->s_time_from || $currentTime <= $login->s_time_to);
        } elseif (!empty($login->s_time_from) && empty($login->s_time_to)) {
            if (!empty($login->s_date_from) && $currentDate === $login->s_date_from) {
                return ($currentTime >= $login->s_time_from);
            }
            return true;
        }

        return true;
    }

    /**
     * Personal Device Shift Check (Strict IST: p_time_from to p_time_to)
     */
    private function isWithinPersonalShift(EmployeeLogin $login): bool
    {
        if (empty($login->p_time_from) || empty($login->p_time_to)) {
            return true;
        }

        $currentTime = Carbon::now('Asia/Kolkata')->format('H:i:s');

        if ($login->p_time_from < $login->p_time_to) {
            return ($currentTime >= $login->p_time_from && $currentTime <= $login->p_time_to);
        }

        // Overnight shift support (e.g., 22:00:00 to 06:00:00)
        return ($currentTime >= $login->p_time_from || $currentTime <= $login->p_time_to);
    }
}