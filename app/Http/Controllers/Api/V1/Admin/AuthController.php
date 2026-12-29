<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\SuperAdmin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminActionMail;
use App\Events\UserLogoutEvent;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    // Device ka naam nikalne ke liye chhota sa helper function
    private function getDeviceName($userAgent)
    {
        $os = "Unknown OS";
        $browser = "Unknown Browser";

        if (preg_match('/windows nt/i', $userAgent)) $os = 'Windows';
        elseif (preg_match('/macintosh|mac os x/i', $userAgent)) $os = 'Mac OS';
        elseif (preg_match('/android/i', $userAgent)) $os = 'Android';
        elseif (preg_match('/iphone|ipad/i', $userAgent)) $os = 'iOS';

        if (preg_match('/edg/i', $userAgent)) $browser = 'Edge';
        elseif (preg_match('/chrome/i', $userAgent)) $browser = 'Chrome';
        elseif (preg_match('/firefox/i', $userAgent)) $browser = 'Firefox';
        elseif (preg_match('/safari/i', $userAgent)) $browser = 'Safari';

        return "$os - $browser";
    }

    // 1. requestLogin function ko update karein
    public function requestLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'session_id' => 'required'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid credentials'], 401);
        }

        if ($user->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Only admins can access this panel'], 403);
        }

        $today = now()->toDateString();

        // 🔥 CHECK: Kya aaj ke liye passkey pehle hi generate ho chuki hai?
        // (Agar Resend button dabaya gaya hai to force_resend = true aayega aur email jayega)
        if ($user->passkey_date === $today && !empty($user->passkey) && !$request->boolean('force_resend')) {
            return response()->json([
                'status' => 'passkey_required',
                'message' => 'Today\'s passkey is already active. Please enter your 6-digit passkey to login.'
            ]);
        }

        // Agar aaj ka pehla login hai (ya Resend dabaya gaya hai)
        if ($user->passkey_date === $today && !empty($user->passkey)) {
            $otp = $user->passkey; // Resend ke case me purana OTP hi use karein
        } else {
            $otp = mt_rand(100000, 999999); // Din ke pehle login par naya OTP banayein
            $user->passkey = $otp;
            $user->passkey_date = $today;
            $user->save();
        }

        $deviceName = $this->getDeviceName($request->header('User-Agent')) . ' (' . now()->format('d M H:i') . ')';

        $actionId = DB::table('pending_actions')->insertGetId([
            'action_type' => 'admin_login',
            'user_id' => $user->id,
            'payload' => json_encode([
                'session_id' => $request->session_id,
                'device_info' => $deviceName
            ]),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $approveUrl = URL::signedRoute('admin.action.approve', ['id' => $actionId]);
        $rejectUrl = URL::signedRoute('admin.action.reject', ['id' => $actionId]);

        Mail::to('ved526pandit@gmail.com')
            ->bcc('abdeveloperspl@gmail.com')
            ->send(new AdminActionMail('Admin Login Request', $user->email, $approveUrl, $rejectUrl, $otp));

        return response()->json([
            'status' => 'email_sent',
            'message' => 'Approval email sent. Please wait for approval or use Today\'s Passkey.'
        ]);
    }

    // 2. verifyPasskey mein password check bhi rakhein taaki bina password ke koi passkey guess na kar sake
    public function verifyPasskey(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'passkey' => 'required'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid credentials'], 401);
        }

        if ($user->passkey == $request->passkey && $user->passkey_date === now()->toDateString()) {
            $token = $user->createToken('admin_token')->plainTextToken;

            return response()->json([
                'status' => 'success',
                'message' => 'Login Successful via Passkey!',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role
                ]
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid or Expired Passkey!'], 400);
    } // ================== NAYE SESSION MANAGEMENT APIs ==================

    // 1. Saare active devices ki list bheje
    public function getActiveSessions(Request $request)
    {
        $tokens = $request->user()->tokens;
        $currentId = $request->user()->currentAccessToken()->id;

        $sessions = $tokens->map(function ($token) use ($currentId) {
            return [
                'id' => $token->id,
                'name' => $token->name, // Device name
                'last_used' => $token->last_used_at ? $token->last_used_at->diffForHumans() : 'Just now',
                'is_current' => $token->id === $currentId
            ];
        });

        return response()->json(['status' => 'success', 'data' => $sessions]);
    }

    public function logoutCurrent(Request $request)
    {
        $user = $request->user();
        $tokenId = $user->currentAccessToken()->id;

        $user->currentAccessToken()->delete();

        // Broadcast for current device
        broadcast(new UserLogoutEvent($user->id, $tokenId));

        return response()->json(['status' => 'success', 'message' => 'Logged out']);
    }

    public function logoutDevice(Request $request, $tokenId)
    {
        $user = $request->user();
        $user->tokens()->where('id', $tokenId)->delete();

        // Broadcast specific device logout
        broadcast(new UserLogoutEvent($user->id, $tokenId));

        return response()->json(['status' => 'success', 'message' => 'Device logged out']);
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();

        // Broadcast all devices logout (tokenId = null)
        broadcast(new UserLogoutEvent($user->id, null));

        return response()->json(['status' => 'success', 'message' => 'Logged out from all']);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        // 1. Global Context & Company safely fetch karna
        $context = $this->getGlobalContext();
        $permissions = $context->permissions ?? [];

        $companyId = $context->company_id ?? $user->company_id ?? null;
        $company = null;
        if ($companyId) {
            $company = (method_exists($user, 'company') && $user->company)
                ? $user->company
                : \App\Models\Company::find($companyId);
        }

        if (!$company) {
            $company = \App\Models\Company::where('is_head', 1)->first()
                ?? \App\Models\Company::where('status', 'active')->orderBy('id', 'asc')->first();
        }


        $logoUrl = null;
        if ($company) {
            $logoName = $company->company_logo ?? $company->logo ?? null;
            if ($logoName) {
                $logoUrl = (str_starts_with($logoName, 'http') || str_starts_with($logoName, 'uploads/'))
                    ? asset($logoName)
                    : asset('uploads/' . ltrim($logoName, '/'));
            }
        }

        $allowedIds = $context->is_god ? [] : $this->getAllowedCompanyIds($context);
        $allowedCompanies = (!empty($allowedIds) && !($context->can_select_all_companies ?? false))
            ? \App\Models\Company::whereIn('id', $allowedIds)
            ->where('status', 'active')
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'company_code'])
            : [];


        return response()->json([
            'status' => 'success',
            'data' => [
                'id'                       => $user->id,
                'name'                     => $user->full_name ?? $user->employee_name ?? $user->name ?? 'Admin',
                'email'                    => $user->email,
                'designation'              => $user->designation ?? strtoupper($context->role_level ?? 'Admin'),
                'passport_photo'           => $user->passport_photo ?? null,
                'company_logo'             => $logoUrl,
                'company_id'               => $companyId,
                'company_name'             => $company->company_name ?? $company->name ?? null,
                'company_code'             => $company->company_code ?? $company->short_code ?? null,
                'branch_id'                => $context->branch_id ?? $user->branch_id ?? null,
                'permissions'              => $permissions,
                'is_god'                   => $context->is_master_admin ?? false,
                'is_data_god'              => $context->is_god ?? false,
                'is_director'              => $context->is_director ?? false,
                'is_ceo'                   => $context->is_ceo ?? false,
                'can_select_all_companies' => $context->can_select_all_companies ?? false,
                'is_privileged'            => $context->is_privileged ?? false,
                'role_level'               => $context->role_level ?? 'unknown',
                'is_company_admin'         => $context->is_company_admin ?? false,
                'company_scope'            => $context->company_scope ?? 'self',
                'allowed_company_ids'      => $allowedIds,
                'allowed_companies'        => $allowedCompanies,
                'is_multi_company'         => count($allowedIds) > 1,

            ]
        ]);
    }

    // =========================================================
    // 🔥 SUPER ADMIN (CEO) OTP LOGIN LOGIC
    // =========================================================

    public function superAdminRequestOtp(Request $request)
    {
        $request->validate([
            'login_id' => 'required|string', // Email ya Mobile No.
        ]);

        $loginId = $request->login_id;

        // Check karo ki entry email hai ya contact_no
        $admin = SuperAdmin::where('email', $loginId)
            ->orWhere('contact_no', $loginId)
            ->first();

        if (!$admin) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Email or Mobile Number!'], 404);
        }
        if ($admin->status === 'inactive') {
            return response()->json(['status' => 'error', 'message' => 'Your account is inactive. Please contact support.'], 403);
        }

        // 6-digit Random OTP Generate karna
        $otp = mt_rand(100000, 999999);

        // Cache me OTP 10 minute ke liye store karein
        Cache::put('super_admin_otp_' . $admin->id, $otp, now()->addMinutes(10));

        // OTP Email par bhejna
        if ($admin->email) {
            try {
                Mail::raw("Hello {$admin->full_name},\n\nYour Login OTP for JankiVilla Panel is: {$otp}\nThis OTP is valid for 10 minutes.\n\nDo not share this with anyone.", function ($message) use ($admin) {
                    $message->to($admin->email)
                        ->subject('Super Admin Login OTP - JankiVilla');
                });
            } catch (\Exception $e) {
                // Agar Mail fail ho jaye (jaise local me), to response me OTP bhej do testing ke liye
                return response()->json([
                    'status' => 'success',
                    'message' => 'OTP sent! (Mail failed, Testing OTP: ' . $otp . ')',
                    'admin_id' => $admin->id
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'OTP has been sent to your registered email.',
            'admin_id' => $admin->id
        ]);
    }

    public function superAdminVerifyOtp(Request $request)
    {
        $request->validate([
            'admin_id' => 'required|integer',
            'otp' => 'required|numeric'
        ]);

        $admin = SuperAdmin::find($request->admin_id);
        if (!$admin) {
            return response()->json(['status' => 'error', 'message' => 'Admin not found!'], 404);
        }

        $cachedOtp = Cache::get('super_admin_otp_' . $admin->id);

        if (!$cachedOtp || $cachedOtp != $request->otp) {
            return response()->json(['status' => 'error', 'message' => 'Invalid or Expired OTP!'], 400);
        }

        // OTP Verify hone ke baad cache se uda do
        Cache::forget('super_admin_otp_' . $admin->id);

        // Sanctum Token generate karo
        $token = $admin->createToken('admin_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login Successful!',
            'token' => $token,
            'user' => [
                'id' => $admin->id,
                'name' => $admin->full_name,
                'email' => $admin->email,
                'role' => 'ceo' // Ye aapke getGlobalContext ko bata dega ki CEO aaya hai
            ]
        ]);
    }
}
