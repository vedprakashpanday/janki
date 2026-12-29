<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Director;
use App\Models\SuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BoardBiometricController extends Controller
{
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4));
    }

    private function resolveAuthenticatedBoardUser($user): ?array
    {
        if ($user instanceof SuperAdmin) {
            $code = !empty($user->ceo_id) ? $user->ceo_id : (string) $user->id;
            return [
                'portal_type'  => 'ceo',
                'bio_key'      => 'CEO:' . $code,
                'display_name' => $user->full_name ?? 'CEO',
                'identifier'   => $user->email ?: ($user->contact_no ?: $code),
                'model'        => $user,
            ];
        }

        if ($user instanceof Director) {
            $code = !empty($user->director_id) ? $user->director_id : (string) $user->id;
            return [
                'portal_type'  => 'director',
                'bio_key'      => 'DIR:' . $code,
                'display_name' => $user->full_name ?? 'Director',
                'identifier'   => $user->email ?: ($user->contact_no ?: $code),
                'model'        => $user,
            ];
        }

        return null;
    }

    private function findBoardAccount(string $portalType, string $identifier): ?array
    {
        $idClean = trim($identifier);
        if ($idClean === '') {
            return null;
        }

        if ($portalType === 'ceo') {
            $acc = SuperAdmin::whereRaw('LOWER(email) = ?', [strtolower($idClean)])
                ->orWhere('contact_no', $idClean)
                ->orWhereRaw('LOWER(ceo_id) = ?', [strtolower($idClean)])
                ->first();

            if (!$acc) {
                return null;
            }
            $code = !empty($acc->ceo_id) ? $acc->ceo_id : (string) $acc->id;

            return [
                'portal_type'  => 'ceo',
                'bio_key'      => 'CEO:' . $code,
                'display_name' => $acc->full_name ?? 'CEO',
                'identifier'   => $acc->email ?: ($acc->contact_no ?: $code),
                'redirect'     => '/ceo/dashboard',
                'model'        => $acc,
            ];
        }

        if ($portalType === 'director') {
            $acc = Director::whereRaw('LOWER(email) = ?', [strtolower($idClean)])
                ->orWhere('contact_no', $idClean)
                ->orWhereRaw('LOWER(director_id) = ?', [strtolower($idClean)])
                ->first();

            if (!$acc) {
                return null;
            }
            $code = !empty($acc->director_id) ? $acc->director_id : (string) $acc->id;

            return [
                'portal_type'  => 'director',
                'bio_key'      => 'DIR:' . $code,
                'display_name' => $acc->full_name ?? 'Director',
                'identifier'   => $acc->email ?: ($acc->contact_no ?: $code),
                'redirect'     => '/director/dashboard',
                'model'        => $acc,
            ];
        }

        return null;
    }

    // 1. Dashboard: Check Biometric Registration Status (Auth Required)
    public function status(Request $request)
    {
        $info = $this->resolveAuthenticatedBoardUser($request->user());
        if (!$info) {
            return response()->json([
                'status'     => 'success',
                'eligible'   => false,
                'registered' => false,
            ]);
        }

        $cred = DB::table('biometric_credentials')->where('user_id', $info['bio_key'])->first();

        return response()->json([
            'status'       => 'success',
            'eligible'     => true,
            'portal_type'  => $info['portal_type'],
            'registered'   => (bool) $cred,
            'identifier'   => $info['identifier'],
            'full_name'    => $info['display_name'],
            'device_name'  => $cred->device_name ?? null,
            'last_used_at' => $cred && $cred->last_used_at ? date('d M Y, h:i A', strtotime($cred->last_used_at)) : null,
        ]);
    }

    // 2. Dashboard: Generate WebAuthn Registration Challenge (Auth Required)
    public function registerOptions(Request $request)
    {
        $info = $this->resolveAuthenticatedBoardUser($request->user());
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => 'Biometric registration sirf CEO aur Director ke liye hai.'], 403);
        }

        $challengeB64 = $this->base64UrlEncode(random_bytes(32));
        Cache::put('webauthn_board_reg_' . $info['bio_key'], $challengeB64, now()->addMinutes(5));

        return response()->json([
            'status'  => 'success',
            'options' => [
                'challenge' => $challengeB64,
                'rp'        => [
                    'name' => config('app.name', 'JankiVilla ERP'),
                    'id'   => $request->getHost(),
                ],
                'user' => [
                    'id'          => $this->base64UrlEncode($info['bio_key']),
                    'name'        => $info['identifier'],
                    'displayName' => $info['display_name'],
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
            ],
        ]);
    }

    // 3. Dashboard: Save Captured Biometric Credential (Auth Required)
    public function register(Request $request)
    {
        $request->validate([
            'credential_id'  => 'required|string',
            'clientDataJSON' => 'required|string',
        ]);

        $info = $this->resolveAuthenticatedBoardUser($request->user());
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $expectedChallenge = Cache::pull('webauthn_board_reg_' . $info['bio_key']);
        if (!$expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Session expired, dubara biometric scan karein.'], 422);
        }

        $clientData = json_decode($this->base64UrlDecode($request->clientDataJSON), true);
        if (!$clientData || ($clientData['challenge'] ?? '') !== $expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Invalid biometric challenge!'], 422);
        }

        DB::table('biometric_credentials')->updateOrInsert(
            ['user_id' => $info['bio_key']],
            [
                'credential_id' => $request->credential_id,
                'device_name'   => substr((string) $request->userAgent(), 0, 140),
                'last_used_at'  => now(),
                'updated_at'    => now(),
                'created_at'    => now(),
            ]
        );

        return response()->json([
            'status'      => 'success',
            'message'     => 'Biometric Login successfully enable ho gaya!',
            'portal_type' => $info['portal_type'],
            'identifier'  => $info['identifier'],
            'full_name'   => $info['display_name'],
        ]);
    }

    // 4. Dashboard: Remove / Reset Biometric Credential (Auth Required)
    public function remove(Request $request)
    {
        $info = $this->resolveAuthenticatedBoardUser($request->user());
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        DB::table('biometric_credentials')->where('user_id', $info['bio_key'])->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Biometric credential remove ho gaya. Aap kabhi bhi dubara register kar sakte hain.',
        ]);
    }

    // 5. Login Page: Check if Biometric Registered & Return Challenge (Public)
    public function loginOptions(Request $request)
    {
        $request->validate([
            'identifier'  => 'required|string',
            'portal_type' => 'required|in:ceo,director',
        ]);

        $info = $this->findBoardAccount($request->portal_type, $request->identifier);
        if (!$info) {
            return response()->json(['status' => 'not_registered', 'registered' => false]);
        }

        $accStatus = strtolower((string) ($info['model']->status ?? 'active'));
        if ($accStatus !== '' && $accStatus !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Account active nahi hai!'], 403);
        }

        $cred = DB::table('biometric_credentials')->where('user_id', $info['bio_key'])->first();
        if (!$cred || empty($cred->credential_id)) {
            return response()->json(['status' => 'not_registered', 'registered' => false]);
        }

        $challengeB64 = $this->base64UrlEncode(random_bytes(32));
        Cache::put('webauthn_board_login_' . $info['bio_key'], $challengeB64, now()->addMinutes(5));

        return response()->json([
            'status'       => 'success',
            'registered'   => true,
            'full_name'    => $info['display_name'],
            'identifier'   => $info['identifier'],
            'portal_type'  => $info['portal_type'],
            'options'      => [
                'challenge'        => $challengeB64,
                'rpId'             => $request->getHost(),
                'userVerification' => 'required',
                'timeout'          => 60000,
                'allowCredentials' => [
                    [
                        'type'       => 'public-key',
                        'id'         => $cred->credential_id,
                        'transports' => ['internal'],
                    ],
                ],
            ],
        ]);
    }

    // 6. Login Page: Verify Thumbprint & Issue Sanctum Token Directly (Public)
    public function biometricLogin(Request $request)
    {
        $request->validate([
            'identifier'        => 'required|string',
            'portal_type'       => 'required|in:ceo,director',
            'credential_id'     => 'required|string',
            'clientDataJSON'    => 'required|string',
            'authenticatorData' => 'required|string',
        ]);

        $info = $this->findBoardAccount($request->portal_type, $request->identifier);
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => 'Account nahi mila!'], 404);
        }

        $acc = $info['model'];
        $accStatus = strtolower((string) ($acc->status ?? 'active'));
        if ($accStatus !== '' && $accStatus !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Your account is inactive.'], 403);
        }

        $expectedChallenge = Cache::pull('webauthn_board_login_' . $info['bio_key']);
        if (!$expectedChallenge) {
            return response()->json(['status' => 'error', 'message' => 'Session expired, dubara touch karein ya OTP/Passkey use karein.'], 422);
        }

        $cred = DB::table('biometric_credentials')
            ->where('user_id', $info['bio_key'])
            ->where('credential_id', $request->credential_id)
            ->first();

        if (!$cred) {
            return response()->json(['status' => 'error', 'message' => 'Yeh device is account se registered nahi hai. OTP/Passkey se login karein.'], 403);
        }

        $clientData = json_decode($this->base64UrlDecode($request->clientDataJSON), true);
        if (!$clientData || ($clientData['challenge'] ?? '') !== $expectedChallenge || ($clientData['type'] ?? '') !== 'webauthn.get') {
            return response()->json(['status' => 'error', 'message' => 'Biometric verification fail ho gayi.'], 422);
        }

        $authData = $this->base64UrlDecode($request->authenticatorData);
        if (strlen($authData) < 33 || (ord($authData[32]) & 0x05) !== 0x05) {
            return response()->json(['status' => 'error', 'message' => 'Fingerprint verify nahi hua.'], 422);
        }

        DB::table('biometric_credentials')->where('id', $cred->id)->update(['last_used_at' => now()]);

        $token = $acc->createToken('admin_token')->plainTextToken;

        return response()->json([
            'status'      => 'success',
            'message'     => 'Biometric Login Successful!',
            'token'       => $token,
            'portal_type' => $info['portal_type'],
            'redirect'    => $info['redirect'],
            'identifier'  => $info['identifier'],
            'full_name'   => $info['display_name'],
        ]);
    }
}
