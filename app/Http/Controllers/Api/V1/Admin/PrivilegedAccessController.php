<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrivilegedAccess;
use App\Models\Employee;
use App\Models\Member;
use App\Models\Module;
use Illuminate\Http\Request;

class PrivilegedAccessController extends Controller
{
    // ==========================================
    // 1. GET ALL ACTIVE MODULES FOR SCOPING
    // ==========================================
    public function getModules()
    {
        $modules = Module::where('status', 'active')
            ->whereNotNull('permission_base')
            ->where('permission_base', '!=', '')
            ->orderBy('module_name', 'asc')
            ->get(['id', 'module_name', 'permission_base'])
            ->unique('permission_base')
            ->values();

        return response()->json([
            'status' => 'success',
            'data'   => $modules
        ]);
    }

    // ==========================================
    // 2. LIST ALL PRIVILEGED USERS
    // ==========================================
    public function index()
    {
        $moduleNamesMap = Module::whereNotNull('permission_base')
            ->pluck('module_name', 'permission_base')
            ->toArray();

        $accesses = PrivilegedAccess::orderBy('id', 'desc')->get()->map(function ($access) use ($moduleNamesMap) {
            $user = null;
            if ($access->user_type === 'employee') {
                $user = Employee::find($access->user_id);
                $access->user_name = $user ? ($user->full_name ?? $user->name) : 'Unknown';
            } elseif ($access->user_type === 'member') {
                $user = Member::find($access->user_id);
                $access->user_name = $user ? $user->member_name : 'Unknown';
            }

            $access->member_id = $user ? $user->member_id : 'N/A';

            $mods = $access->allowed_modules;
            if (empty($mods) || in_array('*', $mods)) {
                $access->is_full_admin = true;
                $access->allowed_modules_list = ['*'];
                $access->allowed_module_names = ['All Modules (Full Admin)'];
            } else {
                $access->is_full_admin = false;
                $access->allowed_modules_list = $mods;
                $access->allowed_module_names = array_map(function ($slug) use ($moduleNamesMap) {
                    return $moduleNamesMap[$slug] ?? strtoupper(str_replace('_', ' ', $slug));
                }, $mods);
            }

            return $access;
        });

        return response()->json(['status' => 'success', 'data' => $accesses]);
    }

    // ==========================================
    // 3. GRANT PRIVILEGED ACCESS (SCOPED OR FULL)
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'user_id'         => 'required|integer',
            'user_type'       => 'required|in:employee,member',
            'scope_mode'      => 'required|in:all,specific',
            'allowed_modules' => 'nullable|array',
        ]);

        // Strict user_id + user_type duplicate check
        $exists = PrivilegedAccess::where('user_id', $request->user_id)
            ->where('user_type', $request->user_type)
            ->exists();

        if ($exists) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This user already has Privileged Access! Use Edit to modify their modules.'
            ], 422);
        }

        if ($request->scope_mode === 'specific' && empty($request->allowed_modules)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please select at least one module for scoped access.'
            ], 422);
        }

        $modulesToSave = $request->scope_mode === 'all'
            ? ['*']
            : array_values(array_unique($request->allowed_modules));

        PrivilegedAccess::create([
            'user_id'         => $request->user_id,
            'user_type'       => $request->user_type,
            'allowed_modules' => $modulesToSave,
            'granted_by'      => auth()->id(),
        ]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        return response()->json(['status' => 'success', 'message' => 'Privileged Access Granted Successfully!']);
    }

    // ==========================================
    // 4. UPDATE ALLOWED MODULES FOR EXISTING USER
    // ==========================================
    public function update(Request $request, $id)
    {
        $request->validate([
            'scope_mode'      => 'required|in:all,specific',
            'allowed_modules' => 'nullable|array',
        ]);

        $access = PrivilegedAccess::findOrFail($id);

        if ($request->scope_mode === 'specific' && empty($request->allowed_modules)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please select at least one module.'
            ], 422);
        }

        $modulesToSave = $request->scope_mode === 'all'
            ? ['*']
            : array_values(array_unique($request->allowed_modules));

        $access->update(['allowed_modules' => $modulesToSave]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        return response()->json(['status' => 'success', 'message' => 'Privileged Modules Updated Successfully!']);
    }

    // ==========================================
    // 5. REVOKE PRIVILEGED ACCESS
    // ==========================================
    public function destroy($id)
    {
        $access = PrivilegedAccess::find($id);
        if ($access) {
            $access->delete();
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
            return response()->json(['status' => 'success', 'message' => 'Privileged Access Revoked!']);
        }
        return response()->json(['status' => 'error', 'message' => 'Record not found'], 404);
    }

    // ==========================================
    // 6. SEARCH EMPLOYEES & MEMBERS (MIN 3 CHARS)
    // ==========================================
    public function searchUsers(Request $request)
    {
        $term = $request->q;
        if (!$term || strlen($term) < 3) {
            return response()->json(['results' => []]);
        }

        $employees = Employee::where('full_name', 'LIKE', "%{$term}%")
            ->orWhere('member_id', 'LIKE', "%{$term}%")
            ->limit(10)
            ->get()
            ->map(fn($emp) => [
                'id'        => $emp->id,
                'text'      => $emp->full_name . ' (' . $emp->member_id . ') - Employee',
                'user_type' => 'employee'
            ]);

        $members = Member::where('member_name', 'LIKE', "%{$term}%")
            ->orWhere('member_id', 'LIKE', "%{$term}%")
            ->limit(10)
            ->get()
            ->map(fn($mem) => [
                'id'        => $mem->id,
                'text'      => $mem->member_name . ' (' . $mem->member_id . ') - Member',
                'user_type' => 'member'
            ]);

        return response()->json(['results' => $employees->concat($members)]);
    }
}