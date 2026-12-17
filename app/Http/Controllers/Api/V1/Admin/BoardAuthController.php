<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use App\Models\Director;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Mail\BoardLoginOtpMail;


class BoardAuthController extends Controller
{
    /**
     * 🔄 Helper: Ensure 24-hour rotating 6-digit Passkey is fresh
     */
    private function ensureFreshDailyPasskey($user): string
    {
        $needsRotation = empty($user->daily_passkey)
            || empty($user->passkey_generated_at)
            || Carbon::parse($user->passkey_generated_at)->diffInHours(now()) >= 24;

        if ($needsRotation) {
            $user->daily_passkey = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $user->passkey_generated_at = now();
            $user->save();
        }

        return $user->daily_passkey;
    }

    /**
     * 🔍 Helper: Find active CEO or Director by Email or Mobile
     */
    private function findBoardUser(string $identifier, ?string $portalType = null)
    {
        $identifier = trim($identifier);

        if (!$portalType || $portalType === 'ceo') {
            $ceo = SuperAdmin::where('status', 'active')
                ->where(function ($q) use ($identifier) {
                    $q->where('email', $identifier)->orWhere('contact_no', $identifier);
                })->first();
            if ($ceo) return ['user' => $ceo, 'type' => 'ceo'];
        }

        if (!$portalType || $portalType === 'director') {
            $dir = Director::where('status', 'active')
                ->where(function ($q) use ($identifier) {
                    $q->where('email', $identifier)->orWhere('contact_no', $identifier);
                })->first();
            if ($dir) return ['user' => $dir, 'type' => 'director'];
        }

        return null;
    }

    /**
     * 📩 STEP 1: Mobile ya Email verify karke Email par OTP bhejna
     */
    public function requestOtp(Request $request)
    {
        $request->validate([
            'identifier'  => 'required|string',
            'portal_type' => 'nullable|in:ceo,director',
        ], [
            'identifier.required' => 'Please enter your registered Mobile No or Email ID.'
        ]);

        $found = $this->findBoardUser($request->identifier, $request->portal_type);

        if (!$found) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No active CEO or Director account found with this Mobile/Email.'
            ], 404);
        }

        $user = $found['user'];
        $type = $found['type'];

        if (empty($user->email)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No email address is registered on this profile to receive OTP.'
            ], 422);
        }

        // 1. Fresh 24-hr passkey ensure karein
        $this->ensureFreshDailyPasskey($user);

        // 2. 6-digit OTP generate karein (10 minutes validity)
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $user->login_otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        // 3. Email par OTP bhejna
        try {
            $roleLabel = $type === 'ceo' ? 'CEO' : 'Director';
            Mail::to($user->email)->send(new BoardLoginOtpMail($user->full_name, $roleLabel, $otp));
        } catch (\Exception $e) {
            Log::error('Board OTP Mail Error: ' . $e->getMessage());
            return response()->json([
                'status'       => 'warning',
                'message'      => 'OTP email sending delayed. You can use your 24-Hour Backup Passkey to login.',
                'masked_email' => $this->maskEmail($user->email),
                'portal_type'  => $type,
                'full_name'    => $user->full_name,
            ]);
        }


        return response()->json([
            'status'       => 'success',
            'message'      => 'OTP sent to your registered email: ' . $this->maskEmail($user->email),
            'masked_email' => $this->maskEmail($user->email),
            'portal_type'  => $type,
            'full_name'    => $user->full_name,
        ]);
    }

    /**
     * 🔐 STEP 2: OTP ya 24-Hour Backup Passkey se Verify & Login
     */
    public function verifyLogin(Request $request)
    {
        $request->validate([
            'identifier'  => 'required|string',
            'code'        => 'required|string|size:6',
            'portal_type' => 'nullable|in:ceo,director',
        ], [
            'code.required' => 'Please enter the 6-digit OTP or Backup Passkey.',
            'code.size'     => 'Code must be exactly 6 digits.'
        ]);

        $found = $this->findBoardUser($request->identifier, $request->portal_type);
        if (!$found) {
            return response()->json(['status' => 'error', 'message' => 'Account not found or inactive.'], 404);
        }

        $user = $found['user'];
        $type = $found['type'];
        $code = trim($request->code);

        // Fresh passkey check (agar 24 hrs ho gaye hon toh rotate ho jaye)
        $currentPasskey = $this->ensureFreshDailyPasskey($user);

        $isValidOtp = !empty($user->login_otp)
            && hash_equals((string) $user->login_otp, $code)
            && $user->otp_expires_at
            && Carbon::now()->lte(Carbon::parse($user->otp_expires_at));

        $isValidPasskey = hash_equals((string) $currentPasskey, $code);

        if (!$isValidOtp && !$isValidPasskey) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or expired OTP / Passkey. Please try again.'
            ], 401);
        }

        // OTP use hone ke baad clear kar dein
        if ($isValidOtp) {
            $user->login_otp = null;
            $user->otp_expires_at = null;
            $user->save();
        }

        // Sanctum Token generate karein (admin_token ke sath compatible)
        $tokenName = ($type === 'ceo' ? 'CEO_PORTAL_' : 'DIR_PORTAL_') . now()->timestamp;
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'status'      => 'success',
            'message'     => 'Login Successful! Redirecting...',
            'token'       => $token,
            'login_via'   => $isValidOtp ? 'otp' : 'passkey',
            'portal_type' => $type,
            'redirect' => $type === 'ceo' ? '/ceo/dashboard' : '/director/dashboard', // Shared admin layout dashboard
            'user'        => [
                'id'          => $user->id,
                'code'        => $type === 'ceo' ? $user->ceo_id : $user->director_id,
                'full_name'   => $user->full_name,
                'email'       => $user->email,
                'company_id'  => $user->company_id,
                'role_level'  => $type,
            ]
        ]);
    }

    /**
     * 🔑 Admin Helper: View current 24-hr Passkey for a CEO or Director
     */
    public function getPasskey(Request $request)
    {
        $ctx = $this->getGlobalContext();
        if (!$ctx || !in_array($ctx->role_level, ['developer', 'admin'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Only Admin can view backup passkeys.'], 403);
        }

        $request->validate([
            'type' => 'required|in:ceo,director',
            'id'   => 'required|integer',
        ]);

        $user = $request->type === 'ceo' ? SuperAdmin::find($request->id) : Director::find($request->id);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'User not found.'], 404);
        }

        $passkey = $this->ensureFreshDailyPasskey($user);
        $expiresAt = Carbon::parse($user->passkey_generated_at)->addHours(24)->format('d M Y, h:i A');

        return response()->json([
            'status'     => 'success',
            'passkey'    => $passkey,
            'expires_at' => $expiresAt,
        ]);
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) return $email;
        $name = $parts[0];
        $masked = substr($name, 0, 2) . str_repeat('*', max(strlen($name) - 2, 2));
        return $masked . '@' . $parts[1];
    }
}
