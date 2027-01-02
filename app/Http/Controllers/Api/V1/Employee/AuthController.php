<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use App\Models\EmployeeLogin;
use Illuminate\Support\Facades\DB;
use App\Models\AttendanceTimeWindow;
use App\Services\MediaConverterService;
use Carbon\Carbon;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use App\Models\EmployeeSessionLog;

class AuthController extends Controller
{

    // =========================================================================
    // HELPER 1: Secondary Device Time Window Checker (Strict IST + Indefinite)
    // =========================================================================
    private function isSecondaryWindowActive($login): bool
    {
        if (!$login || $login->s_status !== 'allow') {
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

    // =========================================================================
    // HELPER 2: Personal Device Shift Check (Strict IST: p_time_from to p_time_to)
    // =========================================================================
    private function isWithinPersonalShift($login): bool
    {
        if (!$login || empty($login->p_time_from) || empty($login->p_time_to)) {
            return true;
        }

        $currentTime = Carbon::now('Asia/Kolkata')->format('H:i:s');

        if ($login->p_time_from < $login->p_time_to) {
            return ($currentTime >= $login->p_time_from && $currentTime <= $login->p_time_to);
        }

        return ($currentTime >= $login->p_time_from || $currentTime <= $login->p_time_to);
    }

    // =========================================================================
    // HELPER 3: Session Event Logger (Login / Manual Logout / Auto Logout)
    // =========================================================================
    private function logSessionEvent(
        Request $request,
        string $userId,
        string $panelId,
        string $eventType,
        ?string $deviceToken = null,
        ?string $deviceRole = null,
        ?string $lat = null,
        ?string $lng = null
    ): void {
        EmployeeSessionLog::create([
            'user_id'      => $userId,
            'panel_id'     => $panelId,
            'event_type'   => $eventType,
            'device_token' => $deviceToken,
            'device_role'  => $deviceRole,
            'latitude'     => $lat,
            'longitude'    => $lng,
            'ip_address'   => $request->ip(),
            'user_agent'   => substr((string) $request->userAgent(), 0, 500),
            'event_date'   => now()->format('Y-m-d'),
            'event_time'   => now()->format('H:i:s'),
        ]);
    }

    // =========================================================================
    // HELPER: Build WebAuthn Challenge Options if Fingerprint is Registered
    // =========================================================================
    private function getBiometricChallengePayload(EmployeeLogin $login, ?Request $request = null, string $stage = 'login'): array
    {
        $employee = $this->resolveActiveEmployee($login);
        if (!$employee || $employee->emp_status !== 'active' || $login->p_status !== 'allow') {
            return ['registered' => false, 'options' => null];
        }

        $userId = $employee->member_id ?? (string) $employee->id;
        $cred = DB::table('biometric_credentials')->where('user_id', $userId)->first();

        if (!$cred || empty($cred->credential_id)) {
            return ['registered' => false, 'options' => null];
        }

        $challengeB64 = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $cachePrefix = ($stage === 'passkey') ? 'webauthn_passkey_' : 'webauthn_login_';
        \Illuminate\Support\Facades\Cache::put($cachePrefix . $login->panel_id, $challengeB64, now()->addMinutes(5));

        return [
            'registered' => true,
            'options'    => [
                'challenge'        => $challengeB64,
                'rpId'             => $request ? $request->getHost() : request()->getHost(),
                'userVerification' => 'required',
                'timeout'          => 60000,
                'allowCredentials' => [
                    [
                        'type'       => 'public-key',
                        'id'         => $cred->credential_id,
                        'transports' => ['internal'],
                    ]
                ]
            ]
        ];
    }

    // =========================================================================
    // STEP 1 OF LOGIN: VERIFY PANEL ID + CHECK OFFICE / PERSONAL / SECONDARY LIST
    // =========================================================================
    public function verifyId(Request $request)
    {
        $request->validate([
            'panel_id'     => 'required|string',
            'device_token' => 'required|string',
            'latitude'     => 'nullable|string',
            'longitude'    => 'nullable|string',
        ]);

        $panelIdInput = trim($request->panel_id);
        $login = EmployeeLogin::with('employee')
            ->whereRaw('LOWER(panel_id) = ?', [strtolower($panelIdInput)])
            ->first();

        if (!$login) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Panel ID!'], 404);
        }

        $activeEmployee = $this->resolveActiveEmployee($login);
        if (!$activeEmployee || $activeEmployee->emp_status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Access Denied! Account is inactive.'], 403);
        }
        if ($login->p_status !== 'allow') {
            return response()->json(['status' => 'error', 'message' => 'Access blocked by Admin.'], 403);
        }

        $baseToken = $request->device_token;
        $empId = $login->user_id;

        $isRegisteredOffice = $this->isRegisteredOfficeDevice($baseToken);
        $isOwnPrimary       = !empty($login->primary_device) && str_ends_with($login->primary_device, '_' . $baseToken);

        // 2. Agar yeh koi bhi Registered Office Primary Device hai -> Direct Layer 2 (Passkey -> OTP)
        // Chahe employee ka apna primary/secondary slot khali hi kyu na ho, Office PC par binding nahi maangega
        $deviceCategory = null;
        if ($isOwnPrimary) {
            $deviceCategory = ($login->primary_device_type === 'personal') ? 'personal' : 'office';
        } elseif ($isRegisteredOffice) {
            $deviceCategory = 'office_shared';
        }

        // 3. First-Time Primary Device Binding (Sirf tab jab current device Office PC na ho)
        if (!$deviceCategory && empty($login->primary_device)) {
            return response()->json([
                'status'    => 'require_password',
                'panel_id'  => $login->panel_id,
                'bind_slot' => 'primary',
                'message'   => 'First time login. Enter Password to bind your Primary device.'
            ]);
        }

        // 4. Secondary Device Binding Slot Active (Sirf tab jab current device Office PC na ho)
        if (!$deviceCategory && $login->s_status === 'allow' && empty($login->secondary_device)) {
            if (!$this->isSecondaryWindowActive($login)) {
                return response()->json(['status' => 'error', 'message' => 'Secondary access time slot is not active or has expired!'], 403);
            }
            return response()->json([
                'status'    => 'require_password',
                'panel_id'  => $login->panel_id,
                'bind_slot' => 'secondary',
                'message'   => 'Secondary Slot Active. Enter Password to bind this device.'
            ]);
        }

        // 5. Own Secondary Device Check
        if (!$deviceCategory && !empty($login->secondary_device) && str_ends_with($login->secondary_device, '_' . $baseToken)) {
            if (!$this->isSecondaryWindowActive($login)) {
                return response()->json([
                    'status'  => 'unauthorized_device',
                    'message' => 'Secondary device access time has expired or is disabled!'
                ], 403);
            }
            $deviceCategory = 'secondary';
        }

        // 4D. Agar teeno list (Office / Personal / Secondary) mein nahi mila -> Save to other_devices & Unauthorized Access
        if (!$deviceCategory) {
            $otherDevices = $login->other_devices;
            if (is_string($otherDevices)) {
                $otherDevices = json_decode($otherDevices, true) ?: [];
            }
            if (!is_array($otherDevices)) {
                $otherDevices = [];
            }

            $fullOtherToken = $empId . '_O_' . $baseToken;
            $attemptTime    = Carbon::now('Asia/Kolkata')->format('Y-m-d h:i A');
            $latVal         = $request->latitude ?: 'Location Denied';
            $lngVal         = $request->longitude ?: 'Location Denied';
            $updated        = false;

            foreach ($otherDevices as &$od) {
                if (isset($od['device_token']) && str_ends_with($od['device_token'], '_' . $baseToken)) {
                    $od['latitude']  = $latVal;
                    $od['longitude'] = $lngVal;
                    $od['time']      = $attemptTime;
                    $od['status']    = 'pending';
                    $updated         = true;
                    break;
                }
            }
            unset($od);

            if (!$updated) {
                $otherDevices[] = [
                    'device_token' => $fullOtherToken,
                    'latitude'     => $latVal,
                    'longitude'    => $lngVal,
                    'time'         => $attemptTime,
                    'status'       => 'pending'
                ];
            }

            // Direct property save (fillable/mass-assignment issue bypass)
            $login->other_devices = array_values($otherDevices);
            $login->save();

            return response()->json([
                'status'  => 'unauthorized_device',
                'message' => 'Unauthorized Access! Yeh device Office, Personal ya Secondary device list mein registered nahi hai.'
            ], 403);
        }


        // 5. Device Verified -> Check Passkey Lock & Move to Layer 2 (Passkey / Fingerprint)
        if ($login->passkey_locked_until && now()->lessThan($login->passkey_locked_until)) {
            $minsLeft = max(1, now()->diffInMinutes($login->passkey_locked_until) + 1);
            return response()->json([
                'status'  => 'passkey_locked',
                'message' => "Too many wrong passkey attempts! Locked for {$minsLeft} minute(s)."
            ], 423);
        }

        $bioPayload = $this->getBiometricChallengePayload($login, $request, 'passkey');

        $deviceLabelMap = [
            'office'        => 'Office Primary Device',
            'office_shared' => 'Office Shared Device',
            'personal'      => 'Personal Device',
            'secondary'     => 'Secondary Device',
        ];

        return response()->json([
            'status'               => 'require_passkey',
            'panel_id'             => $login->panel_id,
            'device_category'      => $deviceCategory,
            'device_label'         => $deviceLabelMap[$deviceCategory] ?? 'Authorized Device',
            'message'              => 'Device verified! Layer 2: Enter Passkey ya Fingerprint scan karein.',
            'biometric_registered' => $bioPayload['registered'],
            'biometric_options'    => $bioPayload['options'],
        ]);
    }

    // =========================================================================
    // LAYER 2: VERIFY 6-DIGIT PASSKEY -> PROCEED TO LAYER 3 (OTP / FINGERPRINT)
    // =========================================================================
    public function verifyPasskey(Request $request)
    {
        $request->validate([
            'panel_id'     => 'required|string',
            'passkey'      => 'required|string|size:6',
            'device_token' => 'required|string',
        ]);

        $login = EmployeeLogin::with('employee')
            ->whereRaw('LOWER(panel_id) = ?', [strtolower(trim($request->panel_id))])
            ->first();

        $activeEmployee = $login ? $this->resolveActiveEmployee($login) : null;
        if (!$login || !$activeEmployee || $activeEmployee->emp_status !== 'active' || $login->p_status !== 'allow') {
            return response()->json(['status' => 'error', 'message' => 'Access Denied!'], 403);
        }

        $baseToken = $request->device_token;
        $isAuthorizedDevice = (!empty($login->primary_device) && str_ends_with($login->primary_device, '_' . $baseToken))
            || (!empty($login->secondary_device) && str_ends_with($login->secondary_device, '_' . $baseToken) && $this->isSecondaryWindowActive($login))
            || EmployeeLogin::where('primary_device', 'LIKE', '%_' . $baseToken)
            ->where(function ($q) {
                $q->where('primary_device_type', 'office')->orWhereNull('primary_device_type');
            })->exists();

        if (!$isAuthorizedDevice) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized device!'], 403);
        }

        if ($login->passkey_locked_until && now()->lessThan($login->passkey_locked_until)) {
            $minsLeft = max(1, now()->diffInMinutes($login->passkey_locked_until) + 1);
            return response()->json([
                'status'  => 'passkey_locked',
                'message' => "Passkey locked! Please try again after {$minsLeft} minute(s)."
            ], 423);
        }

        if (empty($login->passkey) || $login->passkey !== $request->passkey) {
            $attempts = ($login->passkey_attempts ?? 0) + 1;
            $login->passkey_attempts = $attempts;

            if ($attempts >= 3) {
                $lockMinutes = 5 * (2 ** ($attempts - 3));
                $login->passkey_locked_until = now()->addMinutes($lockMinutes);
                $login->save();

                return response()->json([
                    'status'  => 'passkey_locked',
                    'message' => "Invalid Passkey! Account passkey locked for {$lockMinutes} minutes (Attempt #{$attempts})."
                ], 423);
            }

            $login->save();
            $remaining = 3 - $attempts;
            return response()->json([
                'status'  => 'error',
                'message' => "Invalid Passkey! {$remaining} attempt(s) left before 5-minute lock."
            ], 401);
        }

        return $this->issueOtpAfterPasskey($login, $request);
    }

    // =========================================================================
    // HELPER: Reset Passkey Attempts & Trigger Layer 3 (OTP / Fingerprint)
    // =========================================================================
    public function issueOtpAfterPasskey(EmployeeLogin $login, ?Request $request = null)
    {
        $login->passkey_attempts = 0;
        $login->passkey_locked_until = null;
        $login->save();

        return $this->sendOtp($login, 'Passkey Verified! Layer 3: Fingerprint scan karein ya OTP enter karein.', $request);
    }

    // =========================================================================
    // LAYER 3 GENERATOR: SEND OTP + FINGERPRINT CHALLENGE (FUTURE EMAIL OTP READY)
    // =========================================================================
    private function sendOtp($login, $message, ?Request $request = null)
    {
        $otp = str_pad((string) rand(0, 999999), 6, "0", STR_PAD_LEFT);
        $login->panel_otp = $otp;
        $login->otp_time_till = now()->addMinutes(3);
        $login->save();

        $employee = $this->resolveActiveEmployee($login);

        // Future Email OTP Switch (Abhi false rahega; future mein env('EMPLOYEE_EMAIL_OTP_ENABLED', true) karte hi Email OTP active hoga)
        $emailOtpEnabled = (bool) config('auth.employee_email_otp_enabled', env('EMPLOYEE_EMAIL_OTP_ENABLED', false));

        if ($emailOtpEnabled && $employee && !empty($employee->email)) {
            // Future Email Dispatch Hook:
            // Mail::to($employee->email)->send(new \App\Mail\EmployeeLoginOtpMail($employee, $otp));
            return response()->json([
                'status'               => 'require_otp',
                'panel_id'             => $login->panel_id,
                'email_otp_mode'       => true,
                'message'              => 'Passkey Verified! OTP aapke registered email (' . $employee->email . ') par bhej diya gaya hai.',
                'mock_otp'             => null,
                'biometric_registered' => false,
                'biometric_options'    => null,
            ]);
        }

        // Current Active Mode: Fingerprint OR OTP -> Direct Dashboard
        $bioPayload = $this->getBiometricChallengePayload($login, $request, 'login');

        return response()->json([
            'status'               => 'require_otp',
            'panel_id'             => $login->panel_id,
            'email_otp_mode'       => false,
            'message'              => $message ?: 'Passkey Verified! Fingerprint ya OTP se dashboard mein enter karein.',
            'mock_otp'             => $otp,
            'biometric_registered' => $bioPayload['registered'],
            'biometric_options'    => $bioPayload['options'],
        ]);
    }

    // =========================================================================
    // STEP 2 OF LOGIN: BIND DEVICE (PASSWORD + OFFICE/PERSONAL SELECTION)
    // =========================================================================
    public function bindDevice(Request $request)
    {
        $request->validate([
            'panel_id'       => 'required|string',
            'panel_password' => 'required|string',
            'device_token'   => 'required|string',
            'device_type'    => 'nullable|in:office,personal,secondary',
            'latitude'       => 'nullable|string',
            'longitude'      => 'nullable|string',
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->first();

        if (!$login || $login->panel_password !== $request->panel_password) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Panel Password!'], 401);
        }

        $baseToken = $request->device_token;
        $fullTokenToSave = '';
        $deviceRole = '';

        if (empty($login->primary_device)) {
            if (!in_array($request->device_type, ['office', 'personal'])) {
                return response()->json([
                    'status'  => 'require_device_type',
                    'message' => 'Password matched! Please select Office Device or Personal Device.'
                ]);
            }

            $fullTokenToSave = $login->user_id . '_P_' . $baseToken;
            $login->primary_device = $fullTokenToSave;
            $login->primary_device_type = $request->device_type;
            $deviceRole = 'primary_' . $request->device_type;
        } elseif ($login->s_status === 'allow' && empty($login->secondary_device)) {
            if (!$this->isSecondaryWindowActive($login)) {
                return response()->json(['status' => 'error', 'message' => 'Emergency time slot has expired!'], 403);
            }

            $fullTokenToSave = $login->user_id . '_S_' . $baseToken;
            $login->secondary_device = $fullTokenToSave;
            $deviceRole = 'secondary';

            $otherDevices = $login->other_devices ?? [];
            $filteredOther = array_filter($otherDevices, function ($d) use ($baseToken) {
                return !str_ends_with($d['device_token'], '_' . $baseToken);
            });
            $login->other_devices = array_values($filteredOther);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Device slots are full or access is unauthorized.'], 403);
        }

        $login->save();

        $employee = $this->resolveActiveEmployee($login);
        if (!$employee || $employee->emp_status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Active master profile not found.'], 404);
        }

        $employee->tokens()->delete();
        $token = $employee->createToken($fullTokenToSave)->plainTextToken;

        $this->logSessionEvent(
            $request,
            $login->user_id,
            $login->panel_id,
            'login',
            $fullTokenToSave,
            $deviceRole,
            $request->latitude,
            $request->longitude
        );

        return response()->json([
            'status'       => 'success',
            'message'      => 'Device bound successfully! Access Granted.',
            'emp_token'    => $token,
            'emp_panel_id' => $login->panel_id
        ]);
    }




    public function resendOtp(Request $request)
    {
        $request->validate([
            'panel_id' => 'required|string'
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->first();

        if (!$login) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Panel ID!'], 404);
        }

        return $this->sendOtp($login, 'A fresh OTP has been generated.', $request);
    }

    // =========================================================================
    // STEP 3 OF LOGIN: VERIFY OTP & LOG SESSION
    // =========================================================================
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'panel_id'     => 'required|string',
            'panel_otp'    => 'required|string',
            'device_token' => 'required|string',
            'latitude'     => 'nullable|string',
            'longitude'    => 'nullable|string',
        ]);

        try {
            $loginRecord = EmployeeLogin::where('panel_id', $request->panel_id)
                ->where('panel_otp', $request->panel_otp)
                ->first();

            if (!$loginRecord) {
                return response()->json(['status' => 'error', 'message' => 'Invalid OTP or Panel ID!'], 401);
            }

            if (Carbon::now()->greaterThan($loginRecord->otp_time_till)) {
                return response()->json(['status' => 'error', 'message' => 'OTP has expired! Please request a new login.'], 401);
            }

            $employee = $this->resolveActiveEmployee($loginRecord);
            if (!$employee || $employee->emp_status !== 'active') {
                return response()->json(['status' => 'error', 'message' => 'Active Employee Record Not Found!'], 404);
            }

            $baseToken          = $request->device_token;
            $isOwnPrimary       = !empty($loginRecord->primary_device) && str_ends_with($loginRecord->primary_device, '_' . $baseToken);
            $isRegisteredOffice = $this->isRegisteredOfficeDevice($baseToken);
            $isOwnSecondary     = !empty($loginRecord->secondary_device) && str_ends_with($loginRecord->secondary_device, '_' . $baseToken);

            if ($isOwnPrimary) {
                $prefix = '_P_';
                $deviceRole = 'primary_' . ($loginRecord->primary_device_type ?? 'office');
            } elseif ($isRegisteredOffice) {
                // Koi bhi Office Primary Device hamesha Office Primary (_P_) hi khulega
                $prefix = '_P_';
                $deviceRole = 'shared_office_primary';
            } elseif ($isOwnSecondary) {
                if (!$this->isSecondaryWindowActive($loginRecord)) {
                    return response()->json(['status' => 'error', 'message' => 'Secondary device access time has expired!'], 403);
                }
                $prefix = '_S_';
                $deviceRole = 'secondary';
            } else {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized device!'], 403);
            }

            $fullTokenName = $loginRecord->user_id . $prefix . $baseToken;
            $employee->tokens()->delete(); // Purane sabhi devices se silent logout
            $token = $employee->createToken($fullTokenName)->plainTextToken;

            $loginRecord->update([
                'panel_otp'     => null,
                'otp_time_till' => null
            ]);

            // Log Login Session
            $this->logSessionEvent(
                $request,
                $loginRecord->user_id,
                $loginRecord->panel_id,
                'login',
                $fullTokenName,
                $deviceRole,
                $request->latitude,
                $request->longitude
            );

            return response()->json([
                'status'       => 'success',
                'message'      => 'Login Successful',
                'emp_token'    => $token,
                'emp_panel_id' => $request->panel_id
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function markAttendance(Request $request, MediaConverterService $mediaConverter)
    {
        $request->validate([
            'panel_id' => 'required|string',
            'latitude' => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->first();
        if (!$login) {
            return response()->json(['status' => 'error', 'message' => 'User not found or invalid device panel.'], 404);
        }

        $user = $request->user();
        $isOfficeDevice = $this->isCurrentTokenOfficeDevice($user, $login);

        // 🔥 1. Strict Location Check (Kewal verified Office Device ke liye bypass)
        $punchLat = (!empty($request->latitude) && $request->latitude !== 'Location Denied') ? $request->latitude : null;
        $punchLng = (!empty($request->longitude) && $request->longitude !== 'Location Denied') ? $request->longitude : null;

        if (!$isOfficeDevice && (empty($punchLat) || empty($punchLng))) {
            return response()->json(['status' => 'error', 'message' => 'Punch In ke liye Location permission ON hona zaroori hai!'], 422);
        }

        // 🔥 2. 500-Meter Punch-In Geofencing (Secondary & Personal Primary Only)
        $tokenName = $user && $user->currentAccessToken() ? $user->currentAccessToken()->name : '';
        $isSecondaryToken = str_contains($tokenName, '_S_');
        $isPersonalPrimary = str_contains($tokenName, '_P_')
            && ($login->primary_device_type === 'personal')
            && !empty($login->primary_device)
            && str_ends_with($tokenName, '_' . (preg_match('/_(P|S|O)_(.+)$/', $login->primary_device, $m) ? $m[2] : $login->primary_device));

        // Grade D (Drivers / Field Staff) ke liye 500m location restriction bypass
        $empGrade = strtolower(trim((string) ($user->grade ?? '')));
        $isGradeD = in_array($empGrade, ['grade d', 'd', 'Grade D'])
            || (method_exists($user, 'hasRole') && $user->hasRole('Grade D'));

        // Office Primary Device aur Grade D ke liye koi 500m geofence check nahi
        if (!$isOfficeDevice && ($isSecondaryToken || $isPersonalPrimary) && !$isGradeD) {
            $targetLat = null;
            $targetLng = null;
            $locationLabel = '';

            if (!empty($user->branch_id)) {
                $branch = DB::table('branches')->where('id', $user->branch_id)->first();
                $targetLat = $branch->latitude ?? null;
                $targetLng = $branch->longitude ?? null;
                $locationLabel = $branch ? ($branch->branch_name . ' Branch') : 'Branch';
            } else {
                $company = DB::table('companies')->where('id', $user->company_id)->first();
                $targetLat = $company->latitude ?? null;
                $targetLng = $company->longitude ?? null;
                $locationLabel = $company ? ($company->company_name . ' Head Office') : 'Head Office';
            }

            if (empty($targetLat) || empty($targetLng)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "{$locationLabel} ka GPS location (Latitude/Longitude) database me set nahi hai. Admin se contact karein!"
                ], 422);
            }

            $distanceMeters = $this->calculateDistanceInMeters(
                (float) $request->latitude,
                (float) $request->longitude,
                (float) $targetLat,
                (float) $targetLng
            );

            if ($distanceMeters > 500) {
                $distanceDisplay = $distanceMeters >= 1000
                    ? round($distanceMeters / 1000, 2) . ' km (' . $distanceMeters . ' meter)'
                    : $distanceMeters . ' meter';

                return response()->json([
                    'status'  => 'error',
                    'message' => "Punch In Denied! Aap {$locationLabel} se {$distanceDisplay} door hain. Punch In ke liye 500 meter ke andar hona zaroori hai."
                ], 422);
            }
        }



        $nowIST = Carbon::now('Asia/Kolkata');
        $today = $nowIST->format('Y-m-d');
        $systemTime = $nowIST->copy();

        $timeWindow = AttendanceTimeWindow::where('company_id', $user->company_id)
            ->where(function ($q) use ($user) {
                if ($user->branch_id) $q->where('branch_id', $user->branch_id)->orWhereNull('branch_id');
                else $q->whereNull('branch_id');
            })
            ->where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            })
            ->orderBy('branch_id', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        // Strict Check 1: Early Duty Off active ho toh Punch In block
        $isEarlyOffToday = DB::table('early_duty_offs')
            ->where('date', $today)
            ->where('company_id', $user->company_id)
            ->where(function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id)
                    ->orWhereNull('branch_id');
            })->exists();

        if ($isEarlyOffToday) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aaj Early Duty Off declared hai, ab Punch In allowed nahi hai.'
            ], 422);
        }

        // Strict Check 2: Kewal Attendance Window ke Punch-In time mein hi allow karein
        if (!$timeWindow || empty($timeWindow->login_start) || empty($timeWindow->login_end)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aaj ke liye koi active Punch-In Time Window set nahi hai.'
            ], 422);
        }

        $loginStart = Carbon::parse($today . ' ' . $timeWindow->login_start, 'Asia/Kolkata')->startOfMinute();
        $loginEnd   = Carbon::parse($today . ' ' . $timeWindow->login_end, 'Asia/Kolkata')->endOfMinute();

        if ($nowIST->lt($loginStart) || $nowIST->gt($loginEnd)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Punch In kewal set time (' . $loginStart->format('h:i A') . ' - ' . $loginEnd->format('h:i A') . ') ke andar hi allowed hai!'
            ], 422);
        }

        // Strict Check 3: Duplicate Punch-In block
        $existingAttendance = Attendance::where('user_id', $login->user_id)->where('date', $today)->first();
        if ($existingAttendance && !empty($existingAttendance->login_time)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aap aaj pehle hi Punch In kar chuke hain!'
            ], 422);
        }

        $claimedTimeStr = $request->claimed_time ?? $systemTime->format('H:i:s');
        $claimedTime = Carbon::parse($today . ' ' . $claimedTimeStr, 'Asia/Kolkata');

        $diffInMinutes = $systemTime->diffInMinutes($claimedTime);
        $needsProof = $diffInMinutes > 5;

        if ($needsProof && (!$request->has('reason') || !$request->hasFile('proof_images'))) {
            return response()->json(['status' => 'error', 'message' => 'Time discrepancy detected! Proof Images and Reason are strictly required.'], 422);
        }

        $isLate = false;
        if ($timeWindow) {
            $lateLimit = !empty($timeWindow->late_time) ? Carbon::parse($today . ' ' . $timeWindow->late_time) : Carbon::parse($today . ' ' . $timeWindow->login_start)->addMinutes(60);
            $isLate = $claimedTime->greaterThan($lateLimit);
        }

        $proofPaths = [];
        if ($request->hasFile('proof_images')) {
            foreach ($request->file('proof_images') as $file) {
                $media = $mediaConverter->uploadAndConvert($file);
                if ($media) $proofPaths[] = $media->file_path;
            }
        }

        $employeeId = $login->employee->id ?? 0;
        $activeLeave = null;
        if ($employeeId) {
            $activeLeave = LeaveApplication::where('user_id', $employeeId)
                ->where('status', 'approved')
                ->where('application_type', '!=', 'Short Leave')
                ->where(function ($q) use ($today) {
                    $q->where(function ($subQ) use ($today) {
                        $subQ->where('is_custom_date', 0)
                            ->whereNotNull('approved_start_datetime')
                            ->where('approved_start_datetime', '<=', $today . ' 23:59:59')
                            ->where('approved_end_datetime', '>=', $today . ' 00:00:00');
                    })->orWhere(function ($subQ) use ($today) {
                        $subQ->where('is_custom_date', 1)
                            ->whereNotNull('approved_custom_dates')
                            ->whereJsonContains('approved_custom_dates', $today);
                    });
                })
                ->first();
        }

        $verificationStatus = (count($proofPaths) > 0 || $request->reason) ? 'pending' : 'none';
        $finalReason = $request->reason;

        if ($activeLeave) {
            $verificationStatus = 'pending';
            $alertMsg = "⚠️ SYSTEM ALERT: Punch attempted during an active Approved Leave.";
            $finalReason = $finalReason ? $alertMsg . " | Employee Note: " . $finalReason : $alertMsg;
        }

        $attendance = Attendance::where('user_id', $login->user_id)->where('date', $today)->first();

        $newSession = ['in' => $claimedTimeStr, 'out' => null, 'lat' => $punchLat, 'lng' => $punchLng];

        if (!$attendance) {
            Attendance::create([
                'user_id' => $login->user_id,
                'date' => $today,
                'present' => 1,
                'login_time' => $claimedTimeStr,
                'latitude' => $punchLat,
                'longitude' => $punchLng,
                'remarks' => ($isOfficeDevice && empty($punchLat)) ? 'Office Device Punch (Location Bypassed)' : 'Manual Punch via Dashboard',
                'session_logs' => json_encode([$newSession]),
                'is_late_punch' => $isLate,
                'punch_reason' => $finalReason,
                'punch_proof_images' => count($proofPaths) > 0 ? $proofPaths : null,
                'hr_verification_status' => $verificationStatus
            ]);
        } else {
            $logs = $attendance->session_logs ? json_decode($attendance->session_logs, true) : [];
            $logs[] = $newSession;
            $attendance->update(['session_logs' => json_encode($logs)]);
        }

        return response()->json(['status' => 'success', 'message' => $verificationStatus === 'pending' ? 'Punch Recorded. Sent to HR for Validation!' : 'Attendance Marked Successfully!']);
    }

    // =========================================================================
    // MARK ON DUTY (OD) — NO 500M GEOFENCE, REQUIRES GPS + REASON + PROOF
    // =========================================================================
    public function markOnDuty(Request $request, MediaConverterService $mediaConverter)
    {
        $request->validate([
            'panel_id'       => 'required|string',
            'reason'         => 'required|string|min:5',
            'proof_images'   => 'required|array|min:1',
            'proof_images.*' => 'image|max:5120',
            'latitude'       => 'required|string',
            'longitude'      => 'required|string',
        ]);

        if (empty($request->latitude) || empty($request->longitude) || $request->latitude === 'Location Denied') {
            return response()->json([
                'status'  => 'error',
                'message' => 'On Duty (OD) mark karne ke liye GPS Location ON hona zaroori hai!'
            ], 422);
        }

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->first();
        if (!$login) {
            return response()->json(['status' => 'error', 'message' => 'Invalid device panel.'], 404);
        }

        $nowIST  = Carbon::now('Asia/Kolkata');
        $today   = $nowIST->format('Y-m-d');
        $nowTime = $nowIST->format('H:i:s');

        $proofPaths = [];
        if ($request->hasFile('proof_images')) {
            foreach ($request->file('proof_images') as $file) {
                $media = $mediaConverter->uploadAndConvert($file);
                if ($media) {
                    $proofPaths[] = $media->file_path;
                }
            }
        }

        if (empty($proofPaths)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Proof image upload nahi ho paayi. Please try again.'
            ], 422);
        }

        $attendance = Attendance::where('user_id', $login->user_id)->where('date', $today)->first();
        $newSession = [
            'in'  => $nowTime,
            'out' => null,
            'lat' => $request->latitude,
            'lng' => $request->longitude,
            'od'  => true,
        ];

        if (!$attendance) {
            Attendance::create([
                'user_id'                => $login->user_id,
                'date'                   => $today,
                'present'                => 0,
                'is_on_duty'             => true,
                'login_time'             => $nowTime,
                'latitude'               => $request->latitude,
                'longitude'              => $request->longitude,
                'remarks'                => 'On Duty (OD) Request via Dashboard',
                'session_logs'           => json_encode([$newSession]),
                'is_late_punch'          => false,
                'punch_reason'           => 'ON DUTY (OD): ' . $request->reason,
                'punch_proof_images'     => $proofPaths,
                'hr_verification_status' => 'pending',
            ]);
        } else {
            $logs = $attendance->session_logs ? json_decode($attendance->session_logs, true) : [];
            $logs[] = $newSession;
            $existingProofs = is_array($attendance->punch_proof_images) ? $attendance->punch_proof_images : [];

            $attendance->update([
                'is_on_duty'             => true,
                'login_time'             => $attendance->login_time ?: $nowTime,
                'latitude'               => $request->latitude,
                'longitude'              => $request->longitude,
                'remarks'                => 'On Duty (OD) Request via Dashboard',
                'session_logs'           => json_encode($logs),
                'punch_reason'           => 'ON DUTY (OD): ' . $request->reason,
                'punch_proof_images'     => array_values(array_merge($existingProofs, $proofPaths)),
                'hr_verification_status' => 'pending',
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'On Duty (OD) Request submitted! HR verification ke baad attendance update ho jayegi.'
        ]);
    }


    // =========================================================================
    // 1. PUNCH OUT ONLY (Sirf Attendance mark karega — Logout / Token delete NAHI)
    // =========================================================================
    public function punchOut(Request $request)
    {
        $user = $request->user();
        $panelId = $request->panel_id;
        $login = $panelId
            ? EmployeeLogin::where('panel_id', $panelId)->first()
            : ($user ? EmployeeLogin::where('user_id', $user->member_id)->first() : null);

        $isOfficeDevice = $this->isCurrentTokenOfficeDevice($user, $login);

        $lat = $request->latitude ?? null;
        $lng = $request->longitude ?? null;

        if (empty($lat) || empty($lng) || $lat == 'Location Denied') {
            if (!$isOfficeDevice) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Punch Out ke liye Location permission ON hona zaroori hai!'
                ], 422);
            }
            $lat = null;
            $lng = null;
        }

        if ($login) {
            $nowIST = Carbon::now('Asia/Kolkata');
            $today = $nowIST->format('Y-m-d');
            $currentTime = $nowIST->format('H:i:s');
            $emp = Employee::where('member_id', $login->user_id)->first();

            $isEarlyOffActive = false;
            $todayWindow = null;

            if ($emp) {
                $isEarlyOffActive = DB::table('early_duty_offs')
                    ->where('date', $today)
                    ->where('company_id', $emp->company_id)
                    ->where(function ($query) use ($emp) {
                        $query->where('branch_id', $emp->branch_id)
                            ->orWhereNull('branch_id');
                    })->exists();

                $todayWindow = AttendanceTimeWindow::where('company_id', $emp->company_id)
                    ->where(function ($q) use ($emp) {
                        if ($emp->branch_id) $q->where('branch_id', $emp->branch_id)->orWhereNull('branch_id');
                        else $q->whereNull('branch_id');
                    })
                    ->where('status', 'active')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
                    })
                    ->where(function ($q) use ($today) {
                        $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                    })
                    ->orderBy('branch_id', 'desc')
                    ->orderBy('id', 'desc')
                    ->first();
            }

            if (!$isEarlyOffActive) {
                if (!$todayWindow || empty($todayWindow->logout_start) || empty($todayWindow->logout_end)) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Punch Out Time Window abhi active nahi hai!'
                    ], 422);
                }

                $logoutStart = Carbon::parse($today . ' ' . $todayWindow->logout_start, 'Asia/Kolkata');
                $logoutEnd   = Carbon::parse($today . ' ' . $todayWindow->logout_end, 'Asia/Kolkata');

                if ($nowIST->lt($logoutStart) || $nowIST->gt($logoutEnd)) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Punch Out kewal set time (' . $logoutStart->format('h:i A') . ' - ' . $logoutEnd->format('h:i A') . ') ke andar hi allowed hai!'
                    ], 422);
                }
            }

            $attendance = Attendance::where('user_id', $login->user_id)->where('date', $today)->first();
            if ($attendance && !empty($attendance->logout_time)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Aap aaj pehle hi Punch Out kar chuke hain!'
                ], 422);
            }

            if ($attendance) {
                $logs = $attendance->session_logs ? json_decode($attendance->session_logs, true) : [];
                $lastIndex = count($logs) - 1;

                if ($lastIndex >= 0 && $logs[$lastIndex]['out'] === null) {
                    $logs[$lastIndex]['out'] = $currentTime;
                    $logs[$lastIndex]['out_lat'] = $lat;
                    $logs[$lastIndex]['out_lng'] = $lng;
                }

                $emp = Employee::where('member_id', $login->user_id)->first();
                $remarks = $attendance->remarks;

                if ($emp) {
                    $isEarlyOffActive = DB::table('early_duty_offs')
                        ->where('date', $today)
                        ->where('company_id', $emp->company_id)
                        ->where(function ($query) use ($emp) {
                            $query->where('branch_id', $emp->branch_id)
                                ->orWhereNull('branch_id');
                        })->exists();

                    if ($isEarlyOffActive && strpos($remarks ?? '', '(Availed Early Off)') === false) {
                        $remarks = $remarks ? $remarks . ' | (Availed Early Off)' : '(Availed Early Off)';
                    }
                }

                $attendance->update([
                    'session_logs' => json_encode($logs),
                    'logout_time'  => $currentTime,
                    'remarks'      => $remarks
                ]);
            } else {
                Attendance::create([
                    'user_id'      => $login->user_id,
                    'date'         => $today,
                    'login_time'   => null,
                    'logout_time'  => $currentTime,
                    'present'      => 0,
                    'half_day'     => 1,
                    'remarks'      => ($isOfficeDevice && empty($lat)) ? 'Missed Punch-In | Office Device (Location Bypassed)' : 'Missed Punch-In',
                    'session_logs' => json_encode([
                        ['in' => null, 'out' => $currentTime, 'out_lat' => $lat, 'out_lng' => $lng]
                    ]),
                ]);
            }
        }

        // Punch Out hote hi aaj ka koi bhi "Missed Punch-Out" notification delete kar dein
        if ($emp) {
            $todayStartUtc = Carbon::parse($today . ' 00:00:00', 'Asia/Kolkata')->setTimezone('UTC');
            DB::table('notifications')
                ->where('notifiable_id', $emp->id)
                ->whereIn('notifiable_type', ['App\\Models\\Employee', 'App\\Models\\User'])
                ->where('created_at', '>=', $todayStartUtc)
                ->where(function ($q) {
                    $q->where('data', 'like', '%Punch-Out%')
                        ->orWhere('data', 'like', '%Punch Out%')
                        ->orWhere('data', 'like', '%punchout%');
                })
                ->delete();
        }

        return response()->json(['status' => 'success', 'message' => 'Punched Out Successfully!']);
    }

    // =========================================================================
    // 2. SIGN OUT / 15-MIN AUTO-LOGOUT (Sirf Session Log + Token Delete — Attendance touch NAHI)
    // =========================================================================
    public function logout(Request $request)
    {
        $user = $request->user();
        $panelId = $request->panel_id;
        $login = $panelId
            ? EmployeeLogin::where('panel_id', $panelId)->first()
            : ($user ? EmployeeLogin::where('user_id', $user->member_id)->first() : null);

        $isAutoLogout = $request->has('is_auto') && $request->is_auto == 1;
        $lat = $request->latitude ?? $request->logout_lat ?? null;
        $lng = $request->longitude ?? $request->logout_lng ?? null;

        if ($login) {
            $currentTokenName = $user && $user->currentAccessToken() ? $user->currentAccessToken()->name : $request->device_token;
            $this->logSessionEvent(
                $request,
                $login->user_id,
                $login->panel_id,
                $isAutoLogout ? 'auto_logout' : 'manual_logout',
                $currentTokenName,
                null,
                $lat,
                $lng
            );
        }

        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'status'  => 'success',
            'message' => $isAutoLogout ? 'Auto Logged Out!' : 'Signed Out Successfully!'
        ]);
    }
    public function checkEarlyOffStatus(Request $request)
    {
        $user = $request->user();
        $todayStr = date('Y-m-d');

        $isEarlyOffToday = \Illuminate\Support\Facades\DB::table('early_duty_offs')
            ->where('date', $todayStr)
            ->where('company_id', $user->company_id)
            ->where(function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id)
                    ->orWhereNull('branch_id');
            })->exists();

        return response()->json(['status' => 'success', 'is_early_off' => $isEarlyOffToday]);
    }

    // =========================================================================
    // AUTH ME (INCLUDES PERSONAL DEVICE LIVE DOWNGRADE STATUS)
    // =========================================================================
    public function me(Request $request)
    {
        $user = $request->user();
        $context = $this->getGlobalContext(); // 👈 NAYA: Global context fetch karein
        $permissions = \App\Http\Controllers\Controller::getLiveActivePermissions($user);
        $isSecondaryDevice = false;
        $primaryDeviceType = 'office';
        $loginRecordForDevice = $user ? EmployeeLogin::where('user_id', $user->member_id)->first() : null;
        $isOfficeDevice = $this->isCurrentTokenOfficeDevice($user, $loginRecordForDevice);

        if ($user && $user->currentAccessToken()) {
            $tokenName = $user->currentAccessToken()->name;

            if (str_contains($tokenName, '_S_')) {
                $isSecondaryDevice = true;
            } elseif (str_contains($tokenName, '_P_')) {
                $loginRecord = EmployeeLogin::where('user_id', $user->member_id)->first();
                if ($loginRecord) {
                    if ($loginRecord->primary_device === $tokenName) {
                        $primaryDeviceType = $loginRecord->primary_device_type ?? 'office';
                        if ($primaryDeviceType === 'personal' && !$this->isWithinPersonalShift($loginRecord)) {
                            $isSecondaryDevice = true;
                        }
                    } else {
                        // Shared Office Primary Device -> hamesha Office Primary hi rahega
                        $primaryDeviceType = 'office';
                        $isSecondaryDevice = false;
                    }
                }
            }
        }

        $logoUrl = null;
        $companyName = 'N/A';
        $branchName = 'N/A';

        if (!empty($user->company_id)) {
            $company = DB::table('companies')->where('id', $user->company_id)->first();
            if ($company) {
                $companyName = $company->company_name;
                $logoUrl = !empty($company->company_logo) ? asset($company->company_logo) : null;
            }
        }
        if (!empty($user->branch_id)) {
            $branch = DB::table('branches')->where('id', $user->branch_id)->value('branch_name');
            if ($branch) $branchName = $branch;
        }

        $empRecord = DB::table('adm_regist')->where('id', $user->id)->first();

        $designationName = 'Employee Access';
        $departmentName = 'General Dept';
        $passportPhoto = null;

        if ($empRecord) {
            $passportPhoto = $empRecord->passport_photo ?? $empRecord->photo ?? null;

            if (!empty($empRecord->designation_id)) {
                $desigName = DB::table('designations')->where('id', $empRecord->designation_id)->value('designation_name');
                if ($desigName) $designationName = $desigName;
            } elseif (!empty($empRecord->designation)) {
                $designationName = $empRecord->designation;
            }

            if (!empty($empRecord->department_id)) {
                $deptName = DB::table('departments')->where('id', $empRecord->department_id)->value('department_name');
                if ($deptName) $departmentName = $deptName;
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id'                  => $user->id,
                'member_id'           => $user->member_id,
                'contact_no'          => $user->contact_no ?? $user->mobile ?? '',
                'address'             => $user->address ?? $user->permanent_address ?? '',
                'name'                => $user->full_name ?? $user->employee_name ?? 'User',
                'email'               => $user->email,
                                'department_id'       => $empRecord->department_id ?? $user->department_id ?? null,
                'designation_id'      => $empRecord->designation_id ?? $user->designation_id ?? null,
                'designation_name'    => $designationName,
                'department_name'     => $departmentName,

                'passport_photo'      => $passportPhoto ? asset($passportPhoto) : null,
                'company_logo'        => $logoUrl,
                'company_id'          => $user->company_id ?? '',
                'company_name'        => $companyName,
                'branch_id'           => $user->branch_id ?? null,
                'branch_name'         => $branchName,
                'primary_device_type' => $primaryDeviceType,
                'is_secondary_device' => $isSecondaryDevice,
                'is_office_device'    => $isOfficeDevice,
                'is_god'              => $context->is_god ?? false,              // 👈 NAYA
                'is_privileged'       => $context->is_privileged ?? false,       // 👈 NAYA
                'privileged_modules'  => $context->privileged_modules ?? [],     // 👈 NAYA
                'permissions'         => $permissions,
                'appointment_letter'  => $empRecord ? $empRecord->appointment_letter : null,
                'invitation_letter'   => $empRecord ? $empRecord->invitation_letter : null,
            ]
        ]);
    }

    public function getDashboardData(Request $request)
    {
        $user = $request->user();
        $month = $request->month ?? date('m');
        $year = $request->year ?? date('Y');
        $memberId = $user->member_id ?? $user->id;

        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $checkStart = date('Y-m-d', strtotime($monthStart . ' -1 day'));
        $checkEnd = date('Y-m-d', strtotime($monthEnd . ' +1 day'));

        $attendances = Attendance::where('user_id', $memberId)->whereBetween('date', [$checkStart, $checkEnd])->get()->keyBy('date');
        $corrections = \App\Models\AttendanceCorrection::where('user_id', $user->id)->whereBetween('date', [$checkStart, $checkEnd])->get()->keyBy('date');

        // 🔥 FIX: Global variable declare kar diya gaya hai taaki Undefined Variable error na aaye
        $todayStr = date('Y-m-d');
        $isEarlyOffToday = \Illuminate\Support\Facades\DB::table('early_duty_offs')
            ->where('date', $todayStr)
            ->where('company_id', $user->company_id)
            ->where(function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id)
                    ->orWhereNull('branch_id');
            })->exists();

        // $holidays = \App\Models\Holiday::where(function ($query) use ($checkStart, $checkEnd) {
        //     $query->whereBetween('start_date', [$checkStart, $checkEnd])->orWhere(function ($q) use ($checkStart, $checkEnd) {
        //         $q->where('start_date', '<=', $checkEnd)->where(function ($subQ) use ($checkStart) {
        //             $subQ->whereNull('end_date')->orWhere('end_date', '>=', $checkStart);
        //         });
        //     });
        // })->get()->flatMap(function ($holiday) {
        //     $period = \Carbon\CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
        //     $dts = [];
        //     foreach ($period as $dt) {
        //         $dts[] = $dt->format('Y-m-d');
        //     }
        //     return $dts;
        // })->toArray();
        // $holidayDates = array_flip($holidays);

        // 🔥 NEW: Optimized Holiday & Special Working Day Fetcher (Supports Custom Dates) 🔥
        $holidayDates = [];
        $workingDaysRecord = [];

        // Holidays nikalna
        $allHolidays = \App\Models\Holiday::all();
        foreach ($allHolidays as $holiday) {
            if ($holiday->is_custom_date == 1 && is_array($holiday->custom_dates)) {
                foreach ($holiday->custom_dates as $cd) $holidayDates[$cd] = true;
            } elseif ($holiday->start_date) {
                $period = \Carbon\CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
                foreach ($period as $dt) $holidayDates[$dt->format('Y-m-d')] = true;
            }
        }

        // Special Working Days nikalna (Target Based)
        $allWorkingDays = \App\Models\NoticeWorkingDay::with('notice')->get();
        foreach ($allWorkingDays as $wd) {
            if (!$wd->notice || $wd->notice->status !== 'active') continue;

            $n = $wd->notice;
            if (!empty($n->target_company_id) && $n->target_company_id != $user->company_id) continue;
            if (!empty($n->target_branch_id) && $n->target_branch_id != 'HO' && $n->target_branch_id != $user->branch_id) continue;

            if ($wd->is_custom_date == 1 && is_array($wd->custom_dates)) {
                foreach ($wd->custom_dates as $cd) $workingDaysRecord[$cd] = true;
            } elseif ($wd->start_date) {
                $period = \Carbon\CarbonPeriod::create($wd->start_date, $wd->end_date ?? $wd->start_date);
                foreach ($period as $dt) $workingDaysRecord[$dt->format('Y-m-d')] = true;
            }
        }

        $leaves = LeaveApplication::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($checkStart, $checkEnd) {
                $q->where(function ($subQ) use ($checkStart, $checkEnd) {
                    $subQ->where('is_custom_date', 0)
                        ->whereNotNull('approved_start_datetime')
                        ->where('approved_start_datetime', '<=', $checkEnd . ' 23:59:59')
                        ->where('approved_end_datetime', '>=', $checkStart . ' 00:00:00');
                })->orWhere(function ($subQ) {
                    $subQ->where('is_custom_date', 1)
                        ->whereNotNull('approved_custom_dates');
                });
            })
            ->get();

        // Fetch all time windows for versioning support across date ranges
        $timeWindows = \App\Models\AttendanceTimeWindow::all();

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $todayDate = date('Y-m-d');
        $joinDate = $user->created_at ? Carbon::parse($user->created_at)->startOfDay() : Carbon::parse('2000-01-01');

        $dailyData = [];
        $rawStatuses = [];
        $lateCount = 0;

        // Employee Week-Off range configuration
        $empInfo = \Illuminate\Support\Facades\DB::table('adm_regist')
            ->where('id', $user->id)
            ->select('weekly_off_day', 'weekly_off_start_date', 'weekly_off_end_date')
            ->first();

        $customOffDay = ($empInfo && $empInfo->weekly_off_day) ? $empInfo->weekly_off_day : 'Tuesday';
        $offStart = $empInfo ? $empInfo->weekly_off_start_date : null;
        $offEnd = $empInfo ? $empInfo->weekly_off_end_date : null;

        $stats = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'extra_days' => 0, 'fine_amount' => 0, 'total_leave' => 0, 'late' => 0, 'extra_minutes' => 0];

        for ($i = 1; $i <= $daysInMonth; $i++) {
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $i);
            $dateObj = Carbon::parse($dateStr);

            // Date Range Week-Off Calculation
            $effectiveOffDay = 'Tuesday';
            $isValidRange = true;

            if ($offStart && $dateStr < $offStart) $isValidRange = false;
            if ($offEnd && $dateStr > $offEnd) $isValidRange = false;

            if ($isValidRange) {
                $effectiveOffDay = $customOffDay;
            }

            $isWeeklyOff = (strtolower($dateObj->format('l')) === strtolower($effectiveOffDay));
            $isHoliday = isset($holidayDates[$dateStr]);
            $isSpecialWorkingDay = isset($workingDaysRecord[$dateStr]);

            // 🔥 OVERRIDE: Agar Special Working Day hai, toh Week-off / Holiday cancel ho jayega 🔥
            if ($isSpecialWorkingDay) {
                $isWeeklyOff = false;
                $isHoliday = false;
            }
            $isFuture = $dateStr > $todayDate;

            // 1. Check karein ki kya aaj is employee ki company/branch ke liye Early Off declared hai
            $isEarlyOff = \Illuminate\Support\Facades\DB::table('early_duty_offs')
                ->where('date', date('Y-m-d'))
                ->where('company_id', $user->company_id)
                ->where(function ($query) use ($user) {
                    $query->where('branch_id', $user->branch_id)
                        ->orWhereNull('branch_id');
                })->exists();

            // Match active time window based on versioning date ranges
            $timeWindow = $timeWindows->filter(function ($w) use ($user, $dateStr) {
                $matchCompany = $w->company_id == $user->company_id;
                $matchBranch = $user->branch_id ? ($w->branch_id == $user->branch_id) : empty($w->branch_id);
                $validStart = empty($w->start_date) || $w->start_date <= $dateStr;
                $validEnd = empty($w->end_date) || $w->end_date >= $dateStr;
                return $matchCompany && $matchBranch && $validStart && $validEnd;
            })->sortByDesc('id')->first();

            if (!$timeWindow && $user->company_id) {
                $timeWindow = $timeWindows->filter(function ($w) use ($user, $dateStr) {
                    return $w->company_id == $user->company_id && empty($w->branch_id) && (empty($w->start_date) || $w->start_date <= $dateStr) && (empty($w->end_date) || $w->end_date >= $dateStr);
                })->sortByDesc('id')->first();
            }

            $status = 'absent';
            $remark = '';
            $inTime = '--:--';
            $outTime = '--:--';
            $workedHoursStr = '--';
            $extraTimeStr = '0h 0m';

            if ($attendances->has($dateStr)) {
                $tempAtt = $attendances->get($dateStr);
                $inTime = $tempAtt->login_time ? date('h:i A', strtotime($tempAtt->login_time)) : '--:--';
                $outTime = $tempAtt->logout_time ? date('h:i A', strtotime($tempAtt->logout_time)) : '--:--';
            }

            // Custom Date Leave Matching
            $onLeave = false;
            $leaveType = 'L';
            foreach ($leaves as $leave) {
                if ($leave->is_custom_date) {
                    $customDates = is_string($leave->approved_custom_dates) ? json_decode($leave->approved_custom_dates, true) : (is_array($leave->approved_custom_dates) ? $leave->approved_custom_dates : []);

                    if (is_array($customDates) && in_array($dateStr, $customDates)) {
                        $onLeave = true;
                        if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                        break;
                    }
                } else {
                    if (!$leave->approved_start_datetime || !$leave->approved_end_datetime) continue;
                    $lStart = Carbon::parse($leave->approved_start_datetime)->format('Y-m-d');
                    $lEnd = Carbon::parse($leave->approved_end_datetime)->format('Y-m-d');
                    if ($dateStr >= $lStart && $dateStr <= $lEnd) {
                        $onLeave = true;
                        if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                        break;
                    }
                }
            }

            // Attendance Status Evaluation Priority
            if ($dateObj->lt($joinDate)) {
                $status = 'n_a';
                $remark = 'Before Joining';
            } elseif ($onLeave) {
                $status = $leaveType === 'SL' ? 'sl' : 'leave';
                $remark = $leaveType === 'SL' ? 'Approved Short Leave' : 'Approved Leave';
            } elseif ($corrections->has($dateStr)) {
                $corr = $corrections->get($dateStr);
                $statusMap = ['P' => 'present', 'A' => 'absent', 'HD' => 'half_day', 'L' => 'leave', 'SL' => 'sl', 'WO' => 'off', 'HO' => 'holiday', 'LT' => 'lt'];
                $status = $statusMap[$corr->corrected_status] ?? 'present';
                $remark = "Corrected: " . $corr->reason;
            } elseif ($isWeeklyOff || $isHoliday) {
                if ($attendances->has($dateStr)) {
                    $status = 'extra_day';
                    $remark = 'Worked on ' . ($isWeeklyOff ? 'Weekly Off' : 'Holiday');
                } else {
                    $status = $isWeeklyOff ? 'off' : 'holiday';
                    $remark = $isWeeklyOff ? 'Weekly Off' : 'Holiday';
                }
            } elseif ($attendances->has($dateStr)) {
                $att = $attendances->get($dateStr);

                if (!empty($att->login_time) && empty($att->logout_time)) {
                    if ($dateStr === $todayDate) {
                        $isLateToday = false;
                        if ($timeWindow) {
                            $actualLogin = Carbon::parse($dateStr . ' ' . $att->login_time);
                            $lateLimit = !empty($timeWindow->late_time) ? Carbon::parse($dateStr . ' ' . $timeWindow->late_time) : Carbon::parse($dateStr . ' ' . $timeWindow->login_start)->addMinutes(60);
                            if ($actualLogin->gt($lateLimit)) {
                                $isLateToday = true;
                            }
                        } elseif ($att->is_late_punch) {
                            $isLateToday = true;
                        }

                        if ($isLateToday) $lateCount++;

                        if ($onLeave && $leaveType === 'SL') {
                            $status = 'sl';
                            $remark = 'Short Leave (In-Office)';
                        } elseif ($isLateToday) {
                            $status = 'lt';
                            $remark = 'Late Punch In (Active)';
                        } else {
                            $status = 'present';
                            $remark = 'Present In-Office (Active)';
                        }
                    } else {
                        if ($onLeave && $leaveType === 'SL') {
                            $status = 'sl';
                            $remark = 'Short Leave (Missed Punch-Out)';
                        } else {
                            $status = 'half_day';
                            $remark = 'Missed Punch-Out';
                        }
                    }
                } elseif (empty($att->login_time) && !empty($att->logout_time)) {
                    if ($onLeave && $leaveType === 'SL') {
                        $status = 'sl';
                        $remark = 'Short Leave (Missed Punch-In)';
                    } else {
                        $status = 'half_day';
                        $remark = 'Missed Punch-In';
                    }
                } else {
                    $isLateToday = false;
                    if ($timeWindow) {
                        $actualLogin = Carbon::parse($dateStr . ' ' . $att->login_time);
                        $lateLimit = !empty($timeWindow->late_time) ? Carbon::parse($dateStr . ' ' . $timeWindow->late_time) : Carbon::parse($dateStr . ' ' . $timeWindow->login_start)->addMinutes(60);
                        if ($actualLogin->gt($lateLimit)) {
                            $isLateToday = true;
                        }
                    } elseif ($att->is_late_punch) {
                        $isLateToday = true;
                    }

                    if ($isLateToday) $lateCount++;

                    $minHoursRaw = $timeWindow ? $timeWindow->min_working_hours : 8.25;
                    $minHours = (strpos((string)$minHoursRaw, ':') !== false) ? (int)explode(':', $minHoursRaw)[0] + ((int)explode(':', $minHoursRaw)[1] / 60) : (float)$minHoursRaw;

                    $in = Carbon::parse($dateStr . ' ' . $att->login_time);
                    $out = Carbon::parse($dateStr . ' ' . $att->logout_time);
                    $diffSeconds = $out->timestamp - $in->timestamp;
                    if ($diffSeconds < 0) {
                        $out->addDay();
                        $diffSeconds = $out->timestamp - $in->timestamp;
                    }

                    $workedMins = round($diffSeconds / 60);
                    $h = floor($workedMins / 60);
                    $m = $workedMins % 60;
                    $workedHoursStr = "{$h}h {$m}m";

                    // Early Duty Off Bypass Logic
                    $availedEarlyOff = ($att && strpos($att->remarks ?? '', '(Availed Early Off)') !== false);

                    if ($isEarlyOff || $availedEarlyOff) {
                        $isShortHours = false;
                        $remarkExtra = ' (Early Duty Off)';
                    } else {
                        $isShortHours = ($workedMins < ($minHours * 60));
                        $remarkExtra = '';
                    }

                    if ($onLeave && $leaveType === 'SL') $isShortHours = false;

                    // Daily Extra Working Time Calculation
                    if ($workedMins > ($minHours * 60) && (!$onLeave || $leaveType !== 'SL')) {
                        $dailyExtraMins = $workedMins - ($minHours * 60);
                        $stats['extra_minutes'] += $dailyExtraMins;
                        $exH = floor($dailyExtraMins / 60);
                        $exM = $dailyExtraMins % 60;
                        $extraTimeStr = "{$exH}h {$exM}m";
                    }

                    if ($isLateToday && $lateCount > 0 && ($lateCount % 3 == 0)) {
                        $status = 'absent';
                        $remark = 'Absent (Penalty for 3 Late Punches)';
                    } elseif ($isShortHours) {
                        $status = 'half_day';
                        $wHours = floor($workedMins / 60);
                        $wMins = $workedMins % 60;
                        $remark = 'Short Working Hours (' . $wHours . 'h ' . $wMins . 'm)';
                    } elseif ($onLeave && $leaveType === 'SL') {
                        $status = 'sl';
                        $remark = ($isLateToday ? 'Late In & ' : '') . 'Short Leave';
                    } elseif ($isLateToday) {
                        $status = 'lt';
                        $remark = 'Late Punch In' . $remarkExtra;
                    } else {
                        $status = 'present';
                        $remark = ($isLateToday ? 'Present (Late)' : 'On Time') . $remarkExtra;
                    }
                }
            } elseif ($isFuture) {
                $status = 'future';
                $remark = $isWeeklyOff ? 'Upcoming Weekly Off' : ($isHoliday ? 'Upcoming Holiday' : '-');
            } else {
                if ($isWeeklyOff) {
                    $status = 'off';
                    $remark = 'Weekly Off';
                } elseif ($isHoliday) {
                    $status = 'holiday';
                    $remark = 'Holiday';
                } else {
                    $status = 'absent';
                    $remark = 'Absent';
                }
            }

            // Strict Punch-Out Time Limit & Early Off Button State
            $canPunchOut = true;
            if ($dateStr === $todayDate && $timeWindow) {
                $logoutEndLimit = Carbon::parse($dateStr . ' ' . $timeWindow->logout_end);
                $tempAttToday = $attendances->get($dateStr);
                if (Carbon::now()->gt($logoutEndLimit) && $tempAttToday && empty($tempAttToday->logout_time)) {
                    $canPunchOut = false;
                }
            }

            $rawStatuses[$dateStr] = [
                'status' => $status,
                'remark' => $remark,
                'login_time' => $inTime,
                'logout_time' => $outTime,
                'worked_time' => $workedHoursStr,
                'extra_time' => $extraTimeStr,
                'can_punch_out' => $canPunchOut,
                'is_early_off' => $isEarlyOff
            ];
        }

        $dateKeys = array_keys($rawStatuses);
        for ($i = 0; $i < count($dateKeys); $i++) {
            $dStr = $dateKeys[$i];
            $data = $rawStatuses[$dStr];

            if ($data['status'] === 'off' || $data['status'] === 'holiday') {
                $prevStatus = 'present';
                for ($p = $i - 1; $p >= 0; $p--) {
                    if (!in_array($rawStatuses[$dateKeys[$p]]['status'], ['off', 'holiday'])) {
                        $prevStatus = $rawStatuses[$dateKeys[$p]]['status'];
                        break;
                    }
                }

                $nextStatus = 'present';
                for ($n = $i + 1; $n < count($dateKeys); $n++) {
                    if (!in_array($rawStatuses[$dateKeys[$n]]['status'], ['off', 'holiday'])) {
                        $nextStatus = $rawStatuses[$dateKeys[$n]]['status'];
                        break;
                    }
                }

                if (in_array($prevStatus, ['absent', 'leave', 'cl', 'sl']) && in_array($nextStatus, ['absent', 'leave', 'cl', 'sl'])) {
                    $data['status'] = 'absent';
                    $data['remark'] = 'Sandwich Rule Applied';
                }
            }

            if ($data['status'] === 'present') $stats['present']++;
            elseif ($data['status'] === 'half_day') $stats['half_day']++;
            elseif ($data['status'] === 'absent') $stats['absent']++;
            elseif (in_array($data['status'], ['leave', 'cl', 'sl'])) $stats['total_leave']++;
            elseif ($data['status'] === 'lt') {
                $stats['late']++;
                $stats['present']++;
            } elseif ($data['status'] === 'extra_day') $stats['extra_days']++;

            $dailyData[$dStr] = $data;
        }

        $salaryRecord = \App\Models\Salary::where('employee_id', $user->id)->first();
        $perDaySalary = ($salaryRecord && $salaryRecord->amount > 0) ? ($salaryRecord->amount / 30) : 0;
        $stats['fine_amount'] = round(($stats['absent'] + ($stats['half_day'] * 0.5)) * $perDaySalary, 2);

        $totalExtMins = $stats['extra_minutes'] ?? 0;
        $extH = floor($totalExtMins / 60);
        $extM = $totalExtMins % 60;
        $stats['extra_hours_str'] = "{$extH}h {$extM}m";

        // Aaj ki exact active time window IST ke hisaab se resolve karein
        $nowIST = Carbon::now('Asia/Kolkata');
        $todayISTStr = $nowIST->format('Y-m-d');
        $isBranchEmpty = empty($user->branch_id) || strtoupper((string) $user->branch_id) === 'HO';

        $todayTimeWindow = $timeWindows->filter(function ($w) use ($user, $todayISTStr, $isBranchEmpty) {
            $matchCompany = (int) $w->company_id === (int) $user->company_id;
            $matchBranch  = $isBranchEmpty ? empty($w->branch_id) : ((int) $w->branch_id === (int) $user->branch_id);

            $startDateStr = !empty($w->start_date) ? Carbon::parse($w->start_date)->format('Y-m-d') : null;
            $endDateStr   = !empty($w->end_date) ? Carbon::parse($w->end_date)->format('Y-m-d') : null;

            $validStart = empty($startDateStr) || $startDateStr <= $todayISTStr;
            $validEnd   = empty($endDateStr) || $endDateStr >= $todayISTStr;
            $isActive   = in_array(strtolower(trim((string) $w->status)), ['active', '1', ''], true);

            return $matchCompany && $matchBranch && $validStart && $validEnd && $isActive;
        })->sortByDesc('id')->first();

        if (!$todayTimeWindow && $user->company_id) {
            $todayTimeWindow = $timeWindows->filter(function ($w) use ($user, $todayISTStr) {
                $startDateStr = !empty($w->start_date) ? Carbon::parse($w->start_date)->format('Y-m-d') : null;
                $endDateStr   = !empty($w->end_date) ? Carbon::parse($w->end_date)->format('Y-m-d') : null;

                $isActive = in_array(strtolower(trim((string) $w->status)), ['active', '1', ''], true);
                return (int) $w->company_id === (int) $user->company_id
                    && empty($w->branch_id)
                    && (empty($startDateStr) || $startDateStr <= $todayISTStr)
                    && (empty($endDateStr) || $endDateStr >= $todayISTStr)
                    && $isActive;
            })->sortByDesc('id')->first();
        }

        $todayAttRecord = Attendance::where('user_id', $memberId)->where('date', $todayISTStr)->first();
        $hasPunchedInToday  = $todayAttRecord && !empty($todayAttRecord->login_time) && $todayAttRecord->login_time !== '00:00:00';
        $hasPunchedOutToday = $todayAttRecord && !empty($todayAttRecord->logout_time) && $todayAttRecord->logout_time !== '00:00:00';

        $canPunchIn = false;
        $canPunchOut = false;
        $missedPunchOut = false;
        $loginStartMins = null;
        $loginEndMins = null;
        $logoutStartMins = null;
        $logoutEndMins = null;

        if ($todayTimeWindow && !empty($todayTimeWindow->login_start) && !empty($todayTimeWindow->login_end)) {
            $cleanLoginStart  = Carbon::parse($todayTimeWindow->login_start)->format('H:i:s');
            $cleanLoginEnd    = Carbon::parse($todayTimeWindow->login_end)->format('H:i:s');
            $cleanLogoutStart = !empty($todayTimeWindow->logout_start) ? Carbon::parse($todayTimeWindow->logout_start)->format('H:i:s') : '00:00:00';
            $cleanLogoutEnd   = !empty($todayTimeWindow->logout_end) ? Carbon::parse($todayTimeWindow->logout_end)->format('H:i:s') : '23:59:59';

            $loginStartIST  = Carbon::parse($todayISTStr . ' ' . $cleanLoginStart, 'Asia/Kolkata')->startOfMinute();
            $loginEndIST    = Carbon::parse($todayISTStr . ' ' . $cleanLoginEnd, 'Asia/Kolkata')->endOfMinute();

            $logoutStartIST = Carbon::parse($todayISTStr . ' ' . $cleanLogoutStart, 'Asia/Kolkata')->startOfMinute();
            $logoutEndIST   = Carbon::parse($todayISTStr . ' ' . $cleanLogoutEnd, 'Asia/Kolkata')->endOfMinute();

            $loginStartMins  = ($loginStartIST->hour * 60) + $loginStartIST->minute;
            $loginEndMins    = ($loginEndIST->hour * 60) + $loginEndIST->minute;
            $logoutStartMins = ($logoutStartIST->hour * 60) + $logoutStartIST->minute;
            $logoutEndMins   = ($logoutEndIST->hour * 60) + $logoutEndIST->minute;

            if (!$hasPunchedOutToday) {
                if (!$isEarlyOffToday && !$hasPunchedInToday && $nowIST->gte($loginStartIST) && $nowIST->lte($loginEndIST)) {
                    $canPunchIn = true;
                }

                if ($isEarlyOffToday || ($nowIST->gte($logoutStartIST) && $nowIST->lte($logoutEndIST))) {
                    $canPunchOut = true;
                } elseif ($hasPunchedInToday && $nowIST->gt($logoutEndIST)) {
                    $missedPunchOut = true;
                }
            }
        } elseif ($isEarlyOffToday && !$hasPunchedOutToday) {
            $canPunchOut = true;
        }

        return response()->json([
            'status'       => 'success',
            'month'        => $month,
            'year'         => $year,
            'stats'        => $stats,
            'daily_data'   => $dailyData,
            'time_window'  => $todayTimeWindow,
            'is_early_off' => $isEarlyOffToday,
            'window_state' => [
                'can_punch_in'      => $canPunchIn,
                'can_punch_out'     => $canPunchOut,
                'can_mark_od'       => true,
                'missed_punch_out'  => $missedPunchOut,
                'has_punched_in'    => $hasPunchedInToday,
                'has_punched_out'   => $hasPunchedOutToday,
                'login_start_mins'  => $loginStartMins,
                'login_end_mins'    => $loginEndMins,
                'logout_start_mins' => $logoutStartMins,
                'logout_end_mins'   => $logoutEndMins,
                'server_ist_time'   => $nowIST->format('H:i'),
                'server_ist_ms'     => $nowIST->timestamp * 1000,
            ]
        ]);
    }

    // =========================================================================
    // HELPER 4: Haversine Formula — Exact Distance in Meters
    // =========================================================================
    private function calculateDistanceInMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c);
    }

    // =========================================================================
    // HELPER 5: Auto-Resolve Active Employee on Transfer via service_id
    // =========================================================================
    private function resolveActiveEmployee(EmployeeLogin $login): ?Employee
    {
        $emp = Employee::where('member_id', $login->user_id)->first();

        if ($emp && $emp->emp_status === 'active') {
            return $emp;
        }

        // Agar purana record transferred hai, toh same service_id se naya active record dhundho
        if ($emp && $emp->emp_status === 'transferred' && !empty($emp->service_id)) {
            $activeEmp = Employee::where('service_id', $emp->service_id)
                ->where('emp_status', 'active')
                ->orderBy('id', 'desc')
                ->first();

            if ($activeEmp) {
                // employee_logins ko automatically naye member_id par sync kar do (device intact rahega)
                $login->user_id = $activeEmp->member_id;
                $login->save();

                return $activeEmp;
            }
        }

        return $emp;
    }

    // =========================================================================
    // HELPER: Check if current device is ANY Registered Office Primary Device
    // =========================================================================
    private function isRegisteredOfficeDevice(string $baseToken): bool
    {
        return EmployeeLogin::where('primary_device', 'LIKE', '%_P_' . $baseToken)
            ->where(function ($q) {
                $q->whereRaw('LOWER(primary_device_type) = ?', ['office'])
                    ->orWhereNull('primary_device_type')
                    ->orWhere('primary_device_type', '');
            })
            ->exists();
    }

    // =========================================================================
    // HELPER: Strictly verify current login token belongs to an Office Device
    // =========================================================================
    private function isCurrentTokenOfficeDevice($user, ?EmployeeLogin $login = null): bool
    {
        if (!$user || !$user->currentAccessToken()) {
            return false;
        }

        $tokenName = (string) $user->currentAccessToken()->name;

        // Secondary (_S_) ya non-_P_ token kabhi office device nahi hoga
        if ($tokenName === '' || str_contains($tokenName, '_S_') || !str_contains($tokenName, '_P_')) {
            return false;
        }

        if (!preg_match('/_P_(.+)$/', $tokenName, $matches) || empty($matches[1])) {
            return false;
        }

        $baseToken = $matches[1];

        // Agar employee ka apna primary device 'personal' type ka hai toh bypass nahi hoga
        if (
            $login
            && $login->user_id === $user->member_id
            && !empty($login->primary_device)
            && str_ends_with($login->primary_device, '_P_' . $baseToken)
        ) {
            $ownType = strtolower(trim((string) ($login->primary_device_type ?? 'office')));
            if ($ownType === 'personal') {
                return false;
            }
            return in_array($ownType, ['office', ''], true);
        }

        // Shared Office Primary Device verify karein (DB me strictly office registered hona chahiye)
        return $this->isRegisteredOfficeDevice($baseToken);
    }
}
