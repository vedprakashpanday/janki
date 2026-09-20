<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrivilegedAccess;
use App\Models\Employee;
use Illuminate\Http\Request;

class PrivilegedAccessController extends Controller
{
   public function index()
    {
        // Get all privileged users with their details
        $accesses = PrivilegedAccess::all()->map(function($access) {
            $user = null;

            // 🔥 FIX: Check user_type before querying the database
            if ($access->user_type === 'employee') {
                $user = \App\Models\Employee::find($access->user_id);
                $access->user_name = $user ? ($user->full_name ?? $user->name) : 'Unknown';
            } 
            elseif ($access->user_type === 'member') {
                // Agar type member hai, toh specifically Member model me hi dhoondho
                $user = \App\Models\Member::find($access->user_id);
                $access->user_name = $user ? $user->member_name : 'Unknown';
            }

            $access->member_id = $user ? $user->member_id : 'N/A';
            return $access;
        });

        return response()->json(['status' => 'success', 'data' => $accesses]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'user_type' => 'required'
        ]);

        // Check if already exists
        if(PrivilegedAccess::where('user_id', $request->user_id)->exists()){
            return response()->json(['status' => 'error', 'message' => 'User is already a Privileged Admin.']);
        }

        PrivilegedAccess::create([
            'user_id' => $request->user_id,
            'user_type' => $request->user_type,
            'granted_by' => auth()->id()
        ]);

        return response()->json(['status' => 'success', 'message' => 'Privileged Access Granted!']);
    }

    public function destroy($id)
    {
        $access = PrivilegedAccess::find($id);
        if($access){
            $access->delete();
            return response()->json(['status' => 'success', 'message' => 'Privileged Access Revoked!']);
        }
        return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
    }

    // Baki functions (index, store, destroy) ke baad ye add karein
    public function searchUsers(Request $request)
    {
        $term = $request->q;
        
        // Agar 3 letters se kam type kiya hai toh blank return karein
        if (!$term || strlen($term) < 3) {
            return response()->json(['results' => []]);
        }

        // 1. Search in Employees (adm_regist table)
        // Note: Aapka Employee model automatically adm_regist/employees map karta hai
        $employees = \App\Models\Employee::where('full_name', 'LIKE', "%{$term}%")
            ->orWhere('member_id', 'LIKE', "%{$term}%")
            ->limit(10)
            ->get()
            ->map(function ($emp) {
                return [
                    'id' => $emp->id, // Database ka Asli ID (Integer)
                    'text' => $emp->full_name . ' (' . $emp->member_id . ') - Employee', // UI par kya dikhega
                    'user_type' => 'employee' // Automatically tag karne ke liye
                ];
            });

        // 2. Search in Members (members table)
        $members = \App\Models\Member::where('member_name', 'LIKE', "%{$term}%")
            ->orWhere('member_id', 'LIKE', "%{$term}%")
            ->limit(10)
            ->get()
            ->map(function ($mem) {
                return [
                    'id' => $mem->id, // Database ka Asli ID (Integer)
                    'text' => $mem->member_name . ' (' . $mem->member_id . ') - Member', // UI par kya dikhega
                    'user_type' => 'member' // Automatically tag karne ke liye
                ];
            });

        // Dono results ko mila dein (Concat)
        $results = $employees->concat($members);

        // Select2 by default "results" key expect karta hai
        return response()->json(['results' => $results]);
    }
}