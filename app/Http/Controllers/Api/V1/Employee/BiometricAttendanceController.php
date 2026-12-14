<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLogin;
use App\Models\EmployeeSessionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BiometricAttendanceController extends Controller
{
    private function base64UrlEncode($data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode($data): string
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4));
    }

    private function resolveActiveEmployee(EmployeeLogin $login): ?Employee
    {
        $emp = Employee::where('member_id', $login->user_id)->first();
        if ($emp && $emp->emp_status === 'transferred' && !empty($emp->service_id)) {
            $activeEmp = Employee::where('service_id', $emp->service_id)
                ->where('emp_status', 'active')
                ->orderBy('id', 'desc')
                ->first();
            if ($activeEmp) {
                $login->user_id = $activeEmp->member_id;
                $login->save();
                return $activeEmp;
            }
        }
        return $emp;
    }

    // 1. Mobile Dashboard: Fingerprint Register Challenge
    public function registerOptions(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $userId = $user->member_id ?? (string) $user->id;
        $challengeB64 = $this->base64UrlEncode(random_bytes(32));
        Cache::put("webauthn_reg_{$userId}", $challengeB64, now()->addMinutes(5));

        return response()->json([
            'status' => 'success',
            'options' => [
                'challenge' => $challengeB64,
                'rp' => [
                    'name' => config('app.name', 'JankiVilla Workspace'),
                    'id'   => $request->getHost(),
                ],
                'user' => [
                    'id'          => $this->base64UrlEncode((string) $userId),
                    'name'        => (string) $userId,
                    'displayName' => $user->full_name ?? $user->employee_name ?? 'Employee',
                ],
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => -7],
                    ['type' => 'public-key', 'alg' => -257],
                ],
                'authenticatorSelection' => [
                    'authenticatorAttachment' => 'platform',
                    'userVerification'        => 'required',
                    'residentKey'             => 'preferred',
                ],
                'timeout' => 60000,
            ]
        ]);
    }

    // 2. Mobile Dashboard: Save Fingerprint Credential
    public function register(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $userId = $user->member_id ?? (string) $user->id;
        $expectedChallenge = Cache::pull("webauthn_reg_{$userId}");
        if (!$expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Session expired, dubara try karein.'], 422);
        }

        $clientData = json_decode($this->base64UrlDecode($request->clientDataJSON), true);
        if (!$clientData || ($clientData['challenge'] ?? '') !== $expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Invalid biometric challenge!'], 422);
        }

        DB::table('biometric_credentials')->updateOrInsert(
            ['user_id' => $userId],
            [
                'credential_id' => $request->credential_id,
                'device_name'   => substr((string) $request->userAgent(), 0, 140),
                'last_used_at'  => now(),
                'updated_at'    => now(),
                'created_at'    => now(),
            ]
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Mobile Fingerprint successfully enable ho gaya!'
        ]);
    }

    // 3. Mobile Dashboard: Punch-In / Punch-Out Verification Options
    public function verifyOptions(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $userId = $user->member_id ?? (string) $user->id;
        $cred = DB::table('biometric_credentials')->where('user_id', $userId)->first();
        if (!$cred) {
            return response()->json(['status' => 'not_registered', 'registered' => false]);
        }

        $challengeB64 = $this->base64UrlEncode(random_bytes(32));
        Cache::put("webauthn_auth_{$userId}", $challengeB64, now()->addMinutes(5));

        return response()->json([
            'status'     => 'success',
            'registered' => true,
            'options'    => [
                'challenge'        => $challengeB64,
                'rpId'             => $request->getHost(),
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
        ]);
    }

    // 4. Mobile Dashboard: Verify Fingerprint for Punch
    public function verify(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $userId = $user->member_id ?? (string) $user->id;
        $expectedChallenge = Cache::pull("webauthn_auth_{$userId}");
        if (!$expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Challenge expired, dubara touch karein.'], 422);
        }

        $cred = DB::table('biometric_credentials')
            ->where('user_id', $userId)
            ->where('credential_id', $request->credential_id)
            ->first();

        if (!$cred) {
            return response()->json(['status' => 'error', 'message' => 'Ye mobile is account se registered nahi hai!'], 403);
        }

        $clientData = json_decode($this->base64UrlDecode($request->clientDataJSON), true);
        if (!$clientData || ($clientData['challenge'] ?? '') !== $expectedChallenge || ($clientData['type'] ?? '') !== 'webauthn.get') {
            return response()->json(['status' => 'error', 'message' => 'Biometric verification fail ho gayi!'], 422);
        }

        $authData = $this->base64UrlDecode($request->authenticatorData);
        if (strlen($authData) < 33 || (ord($authData[32]) & 0x05) !== 0x05) {
            return response()->json(['status' => 'error', 'message' => 'Fingerprint verify nahi hua!'], 422);
        }

        DB::table('biometric_credentials')->where('id', $cred->id)->update(['last_used_at' => now()]);

        return response()->json(['status' => 'success', 'message' => 'Biometric verified!']);
    }

    // 5. Mobile Login Screen: Check if Fingerprint Enabled for Panel ID
    public function loginOptions(Request $request)
    {
        $panelId = trim((string) $request->panel_id);
        $login = EmployeeLogin::whereRaw('LOWER(panel_id) = ?', [strtolower($panelId)])->first();
        if (!$login) {
            return response()->json(['status' => 'not_registered', 'registered' => false]);
        }

        $employee = $this->resolveActiveEmployee($login);
        if (!$employee || $employee->emp_status !== 'active' || $login->p_status !== 'allow') {
            return response()->json(['status' => 'not_registered', 'registered' => false]);
        }

        $userId = $employee->member_id ?? (string) $employee->id;
        $cred = DB::table('biometric_credentials')->where('user_id', $userId)->first();
        if (!$cred || empty($cred->credential_id)) {
            return response()->json(['status' => 'not_registered', 'registered' => false]);
        }

        $challengeB64 = $this->base64UrlEncode(random_bytes(32));
        Cache::put("webauthn_login_{$login->panel_id}", $challengeB64, now()->addMinutes(5));

        return response()->json([
            'status'     => 'success',
            'registered' => true,
            'panel_id'   => $login->panel_id,
            'options'    => [
                'challenge'        => $challengeB64,
                'rpId'             => $request->getHost(),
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
        ]);
    }

    // Layer 2: Verify Fingerprint in place of Passkey -> Trigger Layer 3 (OTP / Fingerprint)
    public function verifyPasskeyBiometric(Request $request)
    {
        $panelId = trim((string) $request->panel_id);
        $login = EmployeeLogin::whereRaw('LOWER(panel_id) = ?', [strtolower($panelId)])->first();
        if (!$login) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Panel ID!'], 404);
        }

        $expectedChallenge = Cache::pull("webauthn_passkey_{$login->panel_id}");
        if (!$expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Session expired, dubara scan karein ya 6-digit Passkey enter karein.'], 422);
        }

        $employee = $this->resolveActiveEmployee($login);
        if (!$employee || $employee->emp_status !== 'active' || $login->p_status !== 'allow') {
            return response()->json(['status' => 'error', 'message' => 'Access Denied!'], 403);
        }

        $userId = $employee->member_id ?? (string) $employee->id;
        $cred = DB::table('biometric_credentials')
            ->where('user_id', $userId)
            ->where('credential_id', $request->credential_id)
            ->first();

        if (!$cred) {
            return response()->json(['status' => 'error', 'message' => 'Yeh device registered nahi hai, 6-digit Passkey enter karein.'], 403);
        }

        $clientData = json_decode($this->base64UrlDecode($request->clientDataJSON), true);
        if (!$clientData || ($clientData['challenge'] ?? '') !== $expectedChallenge || ($clientData['type'] ?? '') !== 'webauthn.get') {
            return response()->json(['status' => 'error', 'message' => 'Fingerprint verification fail ho gayi.'], 422);
        }

        $authData = $this->base64UrlDecode($request->authenticatorData);
        if (strlen($authData) < 33 || (ord($authData[32]) & 0x05) !== 0x05) {
            return response()->json(['status' => 'error', 'message' => 'Fingerprint verify nahi hua.'], 422);
        }

        DB::table('biometric_credentials')->where('id', $cred->id)->update(['last_used_at' => now()]);

        $authController = app(\App\Http\Controllers\Api\V1\Employee\AuthController::class);
        return $authController->issueOtpAfterPasskey($login, $request);
    }



    // 6. Mobile Login Screen: Verify Fingerprint + Force Logout Old Devices + Issue Sanctum Token
    public function biometricLogin(Request $request)
    {
        $panelId = trim((string) $request->panel_id);
        $login = EmployeeLogin::whereRaw('LOWER(panel_id) = ?', [strtolower($panelId)])->first();
        if (!$login) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Panel ID!'], 404);
        }

        $expectedChallenge = Cache::pull("webauthn_login_{$login->panel_id}");
        if (!$expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Session expired, dubara scan karein ya OTP se login karein.'], 422);
        }

        $employee = $this->resolveActiveEmployee($login);
        if (!$employee || $employee->emp_status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Active Employee Record Not Found!'], 404);
        }

        $userId = $employee->member_id ?? (string) $employee->id;
        $cred = DB::table('biometric_credentials')
            ->where('user_id', $userId)
            ->where('credential_id', $request->credential_id)
            ->first();

        if (!$cred) {
            return response()->json(['status' => 'error', 'message' => 'Device match nahi hua, OTP se login karein.'], 403);
        }

        $clientData = json_decode($this->base64UrlDecode($request->clientDataJSON), true);
        if (!$clientData || ($clientData['challenge'] ?? '') !== $expectedChallenge || ($clientData['type'] ?? '') !== 'webauthn.get') {
            return response()->json(['status' => 'error', 'message' => 'Biometric login fail ho gaya.'], 422);
        }

        $authData = $this->base64UrlDecode($request->authenticatorData);
        if (strlen($authData) < 33 || (ord($authData[32]) & 0x05) !== 0x05) {
            return response()->json(['status' => 'error', 'message' => 'Fingerprint verify nahi hua.'], 422);
        }

        $baseToken = $request->device_token ?? 'MOBILE_BIO';
        $isOwnPrimary = !empty($login->primary_device) && str_ends_with($login->primary_device, '_' . $baseToken);
        $isOwnSecondary = !empty($login->secondary_device) && str_ends_with($login->secondary_device, '_' . $baseToken);

        if ($isOwnSecondary) {
            $prefix = '_S_';
            $deviceRole = 'secondary';
        } elseif ($isOwnPrimary) {
            $prefix = '_P_';
            $deviceRole = 'primary_' . ($login->primary_device_type ?? 'personal');
        } else {
            $prefix = '_P_';
            $deviceRole = 'shared_primary';
        }

        $fullTokenName = $login->user_id . $prefix . $baseToken;

        // SINGLE-DEVICE LOGIN: Purane sabhi devices ke Sanctum tokens delete karein
        $employee->tokens()->delete();
        $token = $employee->createToken($fullTokenName)->plainTextToken;

        $login->update([
            'panel_otp'     => null,
            'otp_time_till' => null,
        ]);

        DB::table('biometric_credentials')->where('id', $cred->id)->update(['last_used_at' => now()]);

        EmployeeSessionLog::create([
            'user_id'      => $login->user_id,
            'panel_id'     => $login->panel_id,
            'event_type'   => 'login',
            'device_token' => $fullTokenName,
            'device_role'  => $deviceRole,
            'latitude'     => $request->latitude,
            'longitude'    => $request->longitude,
            'ip_address'   => $request->ip(),
            'user_agent'   => substr((string) $request->userAgent(), 0, 500),
            'event_date'   => now()->format('Y-m-d'),
            'event_time'   => now()->format('H:i:s'),
        ]);

        return response()->json([
            'status'       => 'success',
            'message'      => 'Biometric Login Successful!',
            'emp_token'    => $token,
            'emp_panel_id' => $login->panel_id,
        ]);
    }
}
