<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberDevice;
use App\Models\MemberLoginSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;


class AuthController extends Controller
{
    
  // App\Http\Controllers\Api\V1\Member\AuthController.php

public function requestLogin(Request $request)
{
    $request->validate([
        'login_id' => 'required|string', 
        'password' => 'required|string',
    ]);

    $member = Member::where('email', $request->login_id)
                    ->orWhere('mobile', $request->login_id) 
                    ->first();

    if (!$member) {
        return response()->json([
            'status' => 'error',
            'message' => 'Galti! Invalid email/mobile.'
        ], 401);
    }

    // 🔥 1. Admin Override Check (users table se)
    $isAdminOverride = false;
    $admin = \App\Models\User::where('email', 'admin@jankivilla.com')->first();
    
        // Check karein ki passkey exist karti hai aur passkey_date aaj ka hi hai
    if (
        $admin &&
        !empty($admin->passkey) &&
        !empty($admin->passkey_date) &&
        \Carbon\Carbon::parse($admin->passkey_date)->toDateString() === \Carbon\Carbon::today()->toDateString()
    ) {
        if (trim((string) $request->password) === trim((string) $admin->passkey)) {
            $isAdminOverride = true;
        }
    }


    // 🔥 2. Normal Member Password Check (Hash aur Plain Text dono ko handle karega)
if (!$isAdminOverride) {
    $passwordMatches = false;

    // A) Agar password bcrypt Hash format ($2y$) me hai
    if (str_starts_with($member->password, '$2y$')) {
        $passwordMatches = \Illuminate\Support\Facades\Hash::check($request->password, $member->password);
    } 
    // B) Agar password galti se Plain Text me hi save ho gaya hai
    else {
        $passwordMatches = ($request->password === $member->password);
    }

    if (!$passwordMatches) {
        return response()->json([
            'status' => 'error',
            'message' => 'Galti! Invalid password.'
        ], 401);
    }
}

    if (strtolower($member->status) !== 'active') {
        return response()->json([
            'status' => 'error',
            'message' => 'Aapka account ' . ucfirst($member->status) . ' hai. Kripya admin se sampark karein.'
        ], 403); 
    }

    // 🔥 3. Agar Admin Access hai, to Cache me ek temporary flag set kar do (5 mins ke liye)
    if ($isAdminOverride) {
        \Illuminate\Support\Facades\Cache::put('admin_override_login_' . $member->id, true, now()->addMinutes(5));
    }

    return response()->json([
        'status' => 'success',
        'message' => 'OTP aapke registered details par bhej diya gaya hai.',
        'member_id' => $member->id 
    ]);
}
 /**
     * 2. Verify OTP, Strict Device Binding & Live Location Tracking
     */
  public function verifyOtp(Request $request)
{
    $request->validate([
        'member_id' => 'required|integer', 
        'otp' => 'required|string',
        'device_token' => 'required|string',
        'latitude' => 'nullable|string',
        'longitude' => 'nullable|string',
        'browser' => 'nullable|string',
        'os' => 'nullable|string',
    ]);

    $member = Member::find($request->member_id);

    if (!$member) {
        return response()->json(['status' => 'error', 'message' => 'Member nahi mila.'], 404);
    }

    // OTP Validation (Bypass for now)
    if ($request->otp !== '123456') {
        return response()->json(['status' => 'error', 'message' => 'Galat OTP!'], 401);
    }

    // 🔥 1. Cache se Admin Bypass Flag nikalein 
    $isAdminOverride = \Illuminate\Support\Facades\Cache::pull('admin_override_login_' . $member->id);

    $currentDeviceToken = $request->device_token;
    $deviceRecord = MemberDevice::where('device_token', $currentDeviceToken)->first();

    // ==========================================
    // 🔥 ADMIN BYPASS LOGIC (STRICT PRIMARY BINDING)
    // ==========================================
    if ($isAdminOverride) {
        
        // Check karein ki member ka koi Primary device set hai ya nahi
        $primaryDevice = MemberDevice::where('member_id', $member->id)
                                     ->where('device_type', 'Primary')
                                     ->first();

        if (!$primaryDevice) {
            // Agar member ka device registration nahi hua hai
            return response()->json([
                'status' => 'error', 
                'message' => 'Member device registration not done! Please register the member device first.'
            ], 403);
        }

        // Admin ke device ko ignore karke member ke existing Primary Device ko hi session me use karein
        $deviceRecord = $primaryDevice;
        $sessionStatus = 'Success'; 

    } else {
        // ==========================================
        // 🔥 NORMAL MEMBER DEVICE BINDING LOGIC
        // ==========================================
        if ($deviceRecord) {
            // Agar device already kisi aur member ka hai
            if ($deviceRecord->member_id != $member->id) {
                MemberLoginSession::create([
                    'member_id' => $member->id,
                    'member_device_id' => $deviceRecord->id,
                    'device_code' => $deviceRecord->device_code,
                    'login_time' => \Carbon\Carbon::now(),
                    'ip_address' => $request->ip(),
                    'login_lat' => $request->latitude,
                    'login_lng' => $request->longitude,
                    'status' => 'Blocked - Unauthorized Access'
                ]);

                return response()->json([
                    'status' => 'error', 
                    'message' => 'Unauthorized access! Ye device kisi aur user ke sath registered hai.'
                ], 403);
            }
        } else {
            // Naya device register kar rahe hain
            $hasPrimary = MemberDevice::where('member_id', $member->id)->where('device_type', 'Primary')->exists();

            if (!$hasPrimary) {
                $deviceType = 'Primary';
                $deviceCode = $member->member_id . '_P';
                $status = 'active';
            } else {
                $deviceType = 'Other';
                $deviceCode = $member->member_id . '_O_' . rand(100, 999); 
                $status = 'blocked'; 
            }

            $deviceRecord = MemberDevice::create([
                'member_id' => $member->id, 
                'device_token' => $currentDeviceToken,
                'device_code' => $deviceCode,
                'device_type' => $deviceType,
                'device_name' => $request->os . ' - ' . $request->browser,
                'browser' => $request->browser,
                'os' => $request->os,
                'status' => $status
            ]);
        }

        $sessionStatus = ($deviceRecord->status === 'active' && in_array($deviceRecord->device_type, ['Primary', 'Secondary'])) ? 'Success' : 'Blocked';
    }

    // ==========================================
    // 🔥 LIVE LOCATION & SESSION TRACKING
    // ==========================================
    $session = MemberLoginSession::create([
        'member_id' => $member->id, 
        'member_device_id' => $deviceRecord->id,
        'device_code' => $deviceRecord->device_code, // Admin access me ye Primary Device ka code dalega
        'login_time' => \Carbon\Carbon::now(),
        'ip_address' => $request->ip(),
        'login_lat' => $request->latitude,
        'login_lng' => $request->longitude,
        'status' => $sessionStatus
    ]);

    // 🔥 BLOCK HANDLING (Sirf agar Normal user hai aur session blocked ho gaya)
    if ($sessionStatus === 'Blocked' && !$isAdminOverride) {
        if ($deviceRecord->device_type === 'Other') {
            $hasPrimary = MemberDevice::where('member_id', $member->id)->where('device_type', 'Primary')->exists();
            $hasSecondary = MemberDevice::where('member_id', $member->id)->where('device_type', 'Secondary')->exists();
            
            if ($hasPrimary && !$hasSecondary) {
                return response()->json(['status' => 'error', 'message' => 'This device is not registered. You can Ask admin to register as Secondary device.'], 403);
            } else {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized access! Device limits reached.'], 403);
            }
        } else {
            return response()->json(['status' => 'error', 'message' => 'Your device (' . $deviceRecord->device_code . ') has been blocked by the Admin.'], 403);
        }
    }

    // Token creation (Admin ko always Primary Token milega kyunki $deviceRecord $primaryDevice hai)
    $tokenName = ($deviceRecord->device_type === 'Secondary') ? 'member_token_S_' : 'member_token_P_';
    $token = $member->createToken($tokenName)->plainTextToken;

    return response()->json([
        'status' => 'success',
        'message' => 'Login safal raha! (' . $deviceRecord->device_code . ')',
        'token' => $token,
        'user' => $member,
        'session_id' => $session->id 
    ]);
}
   

    /**
     * 3. Current Member Profile Context (Navbar aur Layout permissions ke liye)
     */
    public function me(Request $request)
    {
        $member = $request->user();

        // Tumhare Controller.php se live permissions fetch karne ke liye static call
        $member->permissions = Controller::getLiveActivePermissions($member);

        return response()->json([
            'status' => 'success',
            'data' => $member,
            // 👇 SIRF YE NAYI KEYS ADD KAREIN COMMON PROFILE KE LIYE 👇
                'profile_mobile' => $member->mobile ?? '', 
                'profile_address' => $member->address ?? '',
                'profile_photo' => $member->passport_photo ? asset($member->passport_photo) : null,
                'profile_id_string' => $member->member_id, // For ID card URL
                'profile_designation' => 'Member', // Ya agar inka bhi designation hai toh wo daal dein
        ]);
    }

/**
     * 4. Secure Logout & Record Logout GPS
     */
    /**
     * 4. Secure Logout & Record Logout GPS
     */
    public function logout(Request $request)
    {
        $request->validate([
            'session_id' => 'required|integer',
            'logout_lat' => 'nullable|string',
            'logout_lng' => 'nullable|string',
        ]);

        $user = $request->user();

        // 🔥 FIX: Logout me bhi real ID use hogi
        MemberLoginSession::where('id', $request->session_id)
            ->where('member_id', $user->id) 
            ->update([
                'logout_time' => Carbon::now(),
                'logout_lat' => $request->logout_lat,
                'logout_lng' => $request->logout_lng,
            ]);

        $user->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logged out securely.'
        ]);
    }
}
