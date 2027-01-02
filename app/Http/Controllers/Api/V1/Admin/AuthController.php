<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Events\LoginApproved;
use App\Http\Controllers\Controller;
use App\Jobs\SendAdminActionMailJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * admin@jankivilla.com ke case mein purana To + BCC use hoga.
     * Baaki kisi bhi admin email ke case mein seedha usi ke email par jayega.
     */
    private function resolveApprovalMailConfig(User $user): array
    {
        if (strtolower(trim($user->email)) === 'admin@jankivilla.com') {
            return [
                'to'  => 'ved526pandit@gmail.com',
                'cc'  => [],
                'bcc' => ['abdeveloperspl@gmail.com'],
            ];
        }

        return [
            'to'  => $user->email,
            'cc'  => [],
            'bcc' => [],
        ];
    }

    // ==========================================
    // 1. LOGIN REQUEST (STRICTLY 1 MAIL & 1 PASSKEY PER DAY)
    // ==========================================
    public function loginRequest(Request $request)
    {
        $request->validate([
            'email'      => 'required|email',
            'password'   => 'required|string',
            'session_id' => 'required|string',
        ]);

        $user = User::where('email', $request->email)
            ->where('role', 'admin')
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your admin account is pending approval or inactive.',
            ], 403);
        }

        $today = now()->toDateString();
        $hasTodayPasskey = !empty($user->passkey)
            && !empty($user->passkey_date)
            && Carbon::parse($user->passkey_date)->toDateString() === $today;

        // STRICT RULE: Aaj ka mail & passkey pehle hi ja chuka hai -> Dobara koi mail nahi jayega
        if ($hasTodayPasskey) {
            return response()->json([
                'status'  => 'passkey_required',
                'message' => "Today's approval email & passkey were already sent. Please enter your 6-digit passkey to login.",
            ]);
        }

        // Din mein sirf 1 baar passkey generate hoga aur 1 hi baar mail jayega
        $passkey = $user->getOrGenerateDailyPasskey();

        $actionToken = Str::random(40);
        Cache::put('admin_login_req_' . $actionToken, [
            'user_id'    => $user->id,
            'session_id' => $request->session_id,
        ], now()->addMinutes(15));

        $approveUrl = url("/api/v1/admin/auth/login-action/{$actionToken}/approve");
        $rejectUrl  = url("/api/v1/admin/auth/login-action/{$actionToken}/reject");
        $mailCfg    = $this->resolveApprovalMailConfig($user);

        SendAdminActionMailJob::dispatch(
            $mailCfg['to'],
            'Admin Login Approval',
            $user->email,
            $approveUrl,
            $rejectUrl,
            $passkey,
            $mailCfg['cc'],
            $mailCfg['bcc']
        );

        return response()->json([
            'status'  => 'approval_sent',
            'message' => 'Approval email & today\'s passkey sent to ' . $mailCfg['to'],
        ]);
    }

    // Alias taaki agar kahin purana route requestLogin call kare toh crash na ho
    public function requestLogin(Request $request)
    {
        return $this->loginRequest($request);
    }

    // ==========================================
    // 2. EMAIL APPROVE / REJECT LINK HANDLER (REVERB)
    // ==========================================
    public function handleLoginAction(string $token, string $decision)
    {
        $cacheKey = 'admin_login_req_' . $token;
        $payload = Cache::get($cacheKey);

        if (!$payload) {
            return response('<h3>Link expired or already used.</h3>', 410);
        }

        Cache::forget($cacheKey);
        $user = User::find($payload['user_id']);

        if (!$user) {
            return response('<h3>Admin user not found.</h3>', 404);
        }

        if ($decision === 'approve') {
            $sanctumToken = $user->createToken('admin_web_token')->plainTextToken;

            broadcast(new LoginApproved(
                $payload['session_id'],
                'approved',
                $sanctumToken,
                [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $user->role,
                ]
            ));

            return response('<h2 style="color:green;font-family:sans-serif;text-align:center;margin-top:50px;">✅ Login Approved! You can close this tab.</h2>');
        }

        broadcast(new LoginApproved($payload['session_id'], 'rejected', null, null));

        return response('<h2 style="color:red;font-family:sans-serif;text-align:center;margin-top:50px;">❌ Login Request Rejected.</h2>');
    }

    // ==========================================
    // 3. VERIFY DAILY PASSKEY
    // ==========================================
    public function verifyPasskey(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
            'passkey'  => 'required|digits:6',
        ]);

        $user = User::where('email', $request->email)
            ->where('role', 'admin')
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid credentials.'], 401);
        }

        if (!$user->is_active) {
            return response()->json(['status' => 'error', 'message' => 'Account is inactive.'], 403);
        }

        $today = now()->toDateString();
        if (
            empty($user->passkey) ||
            empty($user->passkey_date) ||
            Carbon::parse($user->passkey_date)->toDateString() !== $today ||
            (string) $user->passkey !== (string) $request->passkey
        ) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or expired passkey for today.',
            ], 422);
        }

        $token = $user->createToken('admin_web_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'token'  => $token,
            'user'   => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ]);
    }

    // ==========================================
    // 4. ADMIN REGISTRATION REQUEST
    // ==========================================
    public function registerRequest(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'required|digits:10',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'phone'     => $request->phone,
            'password'  => $request->password,
            'role'      => 'admin',
            'is_active' => 0,
        ]);

        $actionToken = Str::random(40);
        Cache::put('admin_reg_req_' . $actionToken, $user->id, now()->addHours(24));

        $approveUrl = url("/api/v1/admin/auth/register-action/{$actionToken}/approve");
        $rejectUrl  = url("/api/v1/admin/auth/register-action/{$actionToken}/reject");
        $mailCfg    = $this->resolveApprovalMailConfig($user);

        SendAdminActionMailJob::dispatch(
            $mailCfg['to'],
            'New Admin Registration Approval',
            $user->email,
            $approveUrl,
            $rejectUrl,
            null,
            $mailCfg['cc'],
            $mailCfg['bcc']
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Registration submitted! Approval link sent to ' . $mailCfg['to'],
        ]);
    }

    public function handleRegisterAction(string $token, string $decision)
    {
        $cacheKey = 'admin_reg_req_' . $token;
        $userId = Cache::get($cacheKey);

        if (!$userId) {
            return response('<h3>Registration link expired or already processed.</h3>', 410);
        }

        Cache::forget($cacheKey);
        $user = User::find($userId);

        if (!$user) {
            return response('<h3>User not found.</h3>', 404);
        }

        if ($decision === 'approve') {
            $user->update(['is_active' => 1]);
            return response('<h2 style="color:green;font-family:sans-serif;text-align:center;margin-top:50px;">✅ Admin Account Approved & Activated!</h2>');
        }

        $user->delete();
        return response('<h2 style="color:red;font-family:sans-serif;text-align:center;margin-top:50px;">❌ Admin Registration Rejected & Removed.</h2>');
    }

    // ==========================================
    // 5. FORGOT PASSWORD (SEND OTP)
    // ==========================================
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)
            ->where('role', 'admin')
            ->first();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No admin account found with this email.',
            ], 404);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'reset_otp'            => $otp,
            'reset_otp_expires_at' => now()->addMinutes(15),
        ]);

        $mailCfg = $this->resolveApprovalMailConfig($user);

        SendAdminActionMailJob::dispatch(
            $mailCfg['to'],
            'Admin Password Reset OTP',
            $user->email,
            null,
            null,
            $otp,
            $mailCfg['cc'],
            $mailCfg['bcc']
        );

        return response()->json([
            'status'  => 'success',
            'message' => '6-digit reset OTP sent to ' . $mailCfg['to'],
        ]);
    }

    // ==========================================
    // 6. RESET PASSWORD (VERIFY OTP & UPDATE)
    // ==========================================
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'otp'      => 'required|digits:6',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::where('email', $request->email)
            ->where('role', 'admin')
            ->first();

        if (
            !$user ||
            empty($user->reset_otp) ||
            (string) $user->reset_otp !== (string) $request->otp ||
            empty($user->reset_otp_expires_at) ||
            now()->greaterThan(Carbon::parse($user->reset_otp_expires_at))
        ) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or expired OTP.',
            ], 422);
        }

        $user->update([
            'password'             => $request->password,
            'reset_otp'            => null,
            'reset_otp_expires_at' => null,
        ]);

        $user->tokens()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Password updated successfully! You can now sign in.',
        ]);
    }

    // ==========================================
    // 7. AUTH ME & SESSION MANAGEMENT
    // ==========================================
    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $userData = $user->toArray();
        $permissions = method_exists($this, 'getLiveActivePermissions')
            ? self::getLiveActivePermissions($user)
            : [];

        $userData['permissions'] = $permissions;

        return response()->json(array_merge($userData, [
            'status'      => 'success',
            'data'        => $userData,
            'user'        => $userData,
            'permissions' => $permissions,
        ]));
    }

    public function getActiveSessions(Request $request)
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $sessions = $user->tokens()->orderBy('last_used_at', 'desc')->get()->map(function ($t) use ($currentTokenId) {
            return [
                'id'           => $t->id,
                'name'         => $t->name,
                'last_used_at' => $t->last_used_at,
                'created_at'   => $t->created_at,
                'is_current'   => $t->id === $currentTokenId,
            ];
        });

        return response()->json([
            'status'   => 'success',
            'data'     => $sessions,
            'sessions' => $sessions,
        ]);
    }

    public function logoutCurrent(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Logged out from current device.',
        ]);
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Logged out from all devices.',
        ]);
    }

    public function logoutDevice(Request $request, $id)
    {
        $request->user()->tokens()->where('id', $id)->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Device session terminated.',
        ]);
    }
}
