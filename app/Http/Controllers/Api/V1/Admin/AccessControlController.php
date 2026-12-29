<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLogin;
use App\Models\EmployeeSessionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccessControlController extends Controller
{
    // ==========================================
    // HELPER: INSTANT SANCTUM TOKEN REVOCATION
    // ==========================================
    private function revokeDeviceTokens(string $memberId, ?string $deviceToken = null): void
    {
        $employee = Employee::where('member_id', $memberId)->first();
        if (!$employee) return;

        if ($deviceToken) {
            // Base token extract karein (e.g., DEV-xxxx) taaki _P_ ya _S_ dono match ho sakein
            $baseToken = $deviceToken;
            if (preg_match('/_(P|S|O)_(.+)$/', $deviceToken, $matches)) {
                $baseToken = $matches[2];
            }

            $employee->tokens()
                ->where(function ($q) use ($deviceToken, $baseToken) {
                    $q->where('name', $deviceToken)
                        ->orWhere('name', 'LIKE', '%_' . $baseToken);
                })
                ->delete();
        } else {
            // Sabhi active sessions kick-out karein (Hard Reset / Bulk Delete)
            $employee->tokens()->delete();
        }
    }

    // ==========================================
    // HELPER: EXTRACT BASE DEVICE TOKEN
    // ==========================================
    private function extractBaseToken(string $token): string
    {
        if (preg_match('/_(P|S|O)_(.+)$/', $token, $matches)) {
            return $matches[2];
        }
        return $token;
    }

    // ==========================================
    // HELPER: GENERATE 6-DIGIT PASSKEY
    // ==========================================
    private function generateSixDigitPasskey(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    // ==========================================
    // GET ALL PANEL ACCESS (SMART CONTEXT)
    // ==========================================
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();

        $query = EmployeeLogin::query()
            ->join('adm_regist', 'employee_logins.user_id', '=', 'adm_regist.member_id')
            ->select('employee_logins.*', 'adm_regist.full_name', 'adm_regist.branch_id', 'adm_regist.company_id');

        if (!$context->is_god) {
            if ($context->is_director) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $query->whereIn('adm_regist.company_id', !empty($allowedIds) ? $allowedIds : [0]);
                if ($request->filled('company_id')) {
                    $query->where('adm_regist.company_id', $request->company_id);
                }
                if ($request->filled('branch_id')) {
                    if (str_starts_with($request->branch_id, 'HO_')) {
                        $compId = str_replace('HO_', '', $request->branch_id);
                        $query->where('adm_regist.company_id', $compId)
                            ->where(function ($q) {
                                $q->whereNull('adm_regist.branch_id')
                                    ->orWhere('adm_regist.branch_id', '')
                                    ->orWhere('adm_regist.branch_id', '0')
                                    ->orWhereRaw('LOWER(adm_regist.branch_id) = ?', ['ho']);
                            });
                    } else {
                        $query->where('adm_regist.branch_id', $request->branch_id);
                    }
                }
            } else {
                $query->where('adm_regist.branch_id', $context->branch_id);
            }
        } else {
            if ($request->filled('company_id')) {
                $query->where('adm_regist.company_id', $request->company_id);
            }

            if ($request->has('branch_id') && $request->branch_id != '') {
                if (str_starts_with($request->branch_id, 'HO_')) {
                    $compId = str_replace('HO_', '', $request->branch_id);
                    $query->where('adm_regist.company_id', $compId)
                        ->where(function ($q) {
                            $q->whereNull('adm_regist.branch_id')
                                ->orWhere('adm_regist.branch_id', '')
                                ->orWhere('adm_regist.branch_id', '0')
                                ->orWhereRaw('LOWER(adm_regist.branch_id) = ?', ['ho']);
                        });
                } else {
                    $query->where('adm_regist.branch_id', $request->branch_id);
                }
            }
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('employee_logins.user_id', 'LIKE', "%{$search}%")
                    ->orWhere('employee_logins.panel_id', 'LIKE', "%{$search}%")
                    ->orWhere('adm_regist.full_name', 'LIKE', "%{$search}%");
            });
        }

        $totalData = EmployeeLogin::count();
        $totalFiltered = $query->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);

        if ($length != -1) {
            $query->offset($start)->limit($length);
        }

        return response()->json([
            'draw'            => intval($request->input('draw')),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data'            => $query->orderBy('employee_logins.id', 'desc')->get()
        ]);
    }

    // ==========================================
    // REUSABLE SECURITY CHECKER FOR DEVICES
    // ==========================================
    private function checkEmployeeScope($context, $memberId)
    {
        if ($context->is_god) return true;

        $employee = DB::table('adm_regist')->where('member_id', $memberId)->first();
        if (!$employee) return false;

        if ($context->is_director && !$this->isCompanyAllowed($context, $employee->company_id)) return false;

        if ($context->is_employee && $employee->branch_id != $context->branch_id) return false;

        return true;
    }

    // ==========================================
    // GET EMPLOYEES LIST FOR DROPDOWN
    // ==========================================
    public function getEmployeesList(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = DB::table('adm_regist')->select('full_name', 'member_id', 'branch_id');

        if (!$context->is_god) {
            if ($context->is_director) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
                if ($request->filled('company_id')) {
                    $query->where('company_id', $request->company_id);
                }

                if ($request->has('branch_id') && $request->branch_id != '') {
                    $query->where('branch_id', $request->branch_id);
                } else {
                    $query->where(function ($q) {
                        $q->whereNull('branch_id')->orWhere('branch_id', 0)->orWhere('branch_id', '');
                    });
                }
            } else {
                $query->where('branch_id', $context->branch_id);
            }
        } else {
            if ($request->has('company_id') && $request->company_id != '') {
                $query->where('company_id', $request->company_id);
            }
            if ($request->has('branch_id') && $request->branch_id != '') {
                $query->where('branch_id', $request->branch_id);
            } else {
                $query->where(function ($q) {
                    $q->whereNull('branch_id')->orWhere('branch_id', 0)->orWhere('branch_id', '');
                });
            }
        }

        if ($request->has('department_name') && $request->department_name != '') {
            $deptIds = DB::table('departments')->where('department_name', $request->department_name)->pluck('id');
            $query->whereIn('department_id', $deptIds);
        } elseif ($request->has('department_id') && $request->department_id != '') {
            $query->where('department_id', $request->department_id);
        }

        $query->where(function ($q) {
            $q->whereNotIn('emp_status', ['terminated', 'resigned', 'Inactive'])
                ->orWhereNull('emp_status');
        });

        return response()->json(['status' => 'success', 'data' => $query->get()]);
    }

    // ==========================================
    // GENERATE NEW EMPLOYEE ACCESS (WITH 6-DIGIT PASSKEY)
    // ==========================================
    public function generateEmployeeAccess(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'user_id'      => 'required|string',
            'panel_assign' => 'required|string',
            'p_time_from'  => 'required',
            'p_time_to'    => 'required'
        ]);

        if (!$this->checkEmployeeScope($context, $request->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $existing = EmployeeLogin::where('user_id', $request->user_id)->first();
        if ($existing) {
            return response()->json(['status' => 'error', 'message' => 'Active panel already assigned!'], 400);
        }

        $panelId = 'EMP-' . rand(10000000, 99999999);
        $panelPassword = Str::random(10);
        $passkey = $this->generateSixDigitPasskey();

        $access = EmployeeLogin::create([
            'user_id'             => $request->user_id,
            'panel_assign'        => $request->panel_assign,
            'panel_id'            => $panelId,
            'panel_password'      => $panelPassword,
            'passkey'             => $passkey,
            'primary_device_type' => 'office',
            'p_time_from'         => $request->p_time_from,
            'p_time_to'           => $request->p_time_to,
            'p_status'            => 'allow'
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Credentials & Passkey generated successfully!',
            'data'    => [
                'panel_id'       => $access->panel_id,
                'panel_password' => $access->panel_password,
                'passkey'        => $access->passkey,
            ]
        ]);
    }

    // ==========================================
    // NEW: REGENERATE 6-DIGIT PASSKEY
    // ==========================================
    public function regeneratePasskey(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_id' => 'required|string']);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $newPasskey = $this->generateSixDigitPasskey();
        $login->update([
            'passkey'              => $newPasskey,
            'passkey_attempts'     => 0,
            'passkey_locked_until' => null,
        ]);

        return response()->json([
            'status'      => 'success',
            'message'     => 'New 6-digit Passkey generated successfully!',
            'new_passkey' => $newPasskey
        ]);
    }

    // ==========================================
    // NEW: TOGGLE PRIMARY DEVICE TYPE (OFFICE <-> PERSONAL)
    // ==========================================
    public function togglePrimaryDeviceType(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'    => 'required|string',
            'device_type' => 'required|in:office,personal',
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $login->update(['primary_device_type' => $request->device_type]);

        return response()->json([
            'status'      => 'success',
            'message'     => 'Primary device switched to ' . ucfirst($request->device_type) . ' Device!',
            'device_type' => $request->device_type
        ]);
    }

    // ==========================================
    // NEW: ONE-CLICK DEVICE ROLE SWAP (PRIMARY <-> SECONDARY <-> OTHER)
    // ==========================================
    public function swapDeviceRole(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'             => 'required|string',
            'device_token'         => 'required|string',
            'target_role'          => 'required|in:primary,secondary',
            'primary_device_type'  => 'nullable|in:office,personal',
            'use_existing_time'    => 'nullable|boolean',
            's_date_from'          => 'nullable|date',
            's_date_to'            => 'nullable|date',
            's_time_from'          => 'nullable',
            's_time_to'            => 'nullable',
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $incomingToken = $request->device_token;
        $baseToken = $this->extractBaseToken($incomingToken);
        $empId = $login->user_id;

        $otherDevices = $login->other_devices ?? [];
        // Remove incoming token from other_devices if present
        $otherDevices = array_values(array_filter($otherDevices, function ($d) use ($baseToken) {
            return !str_ends_with($d['device_token'], '_' . $baseToken);
        }));

        if ($request->target_role === 'primary') {
            $newPrimary = $empId . '_P_' . $baseToken;
            $updateData = [
                'primary_device'      => $newPrimary,
                'primary_device_type' => $request->primary_device_type ?? $login->primary_device_type ?? 'office',
                'other_devices'       => $otherDevices,
            ];

            // Agar ye device pehle secondary tha, toh secondary slot khali karo
            if (!empty($login->secondary_device) && str_ends_with($login->secondary_device, '_' . $baseToken)) {
                $updateData['secondary_device'] = null;
            }

            // Purane primary device ko other_devices me archive kar do taaki kho na jaye
            if (!empty($login->primary_device) && !str_ends_with($login->primary_device, '_' . $baseToken)) {
                $oldBase = $this->extractBaseToken($login->primary_device);
                $otherDevices[] = [
                    'device_token' => $empId . '_O_' . $oldBase,
                    'latitude'     => 'Previous Primary',
                    'longitude'    => 'Previous Primary',
                    'time'         => now()->format('Y-m-d h:i A'),
                    'status'       => 'pending'
                ];
                $updateData['other_devices'] = $otherDevices;
                $this->revokeDeviceTokens($empId, $login->primary_device);
            }

            $this->revokeDeviceTokens($empId, $incomingToken);
            $login->update($updateData);

            return response()->json([
                'status'  => 'success',
                'message' => 'Device successfully set as PRIMARY (' . ucfirst($updateData['primary_device_type']) . ')!'
            ]);
        }

        // TARGET ROLE: SECONDARY
        $newSecondary = $empId . '_S_' . $baseToken;
        $useExisting = $request->boolean('use_existing_time', false);

        $updateData = [
            'secondary_device' => $newSecondary,
            's_status'         => 'allow',
            'other_devices'    => $otherDevices,
        ];

        if (!$useExisting) {
            $request->validate([
                's_date_from' => 'required|date',
                's_time_from' => 'required',
            ]);
            $updateData['s_date_from'] = $request->s_date_from;
            $updateData['s_date_to']   = $request->filled('s_date_to') ? $request->s_date_to : null;
            $updateData['s_time_from'] = $request->s_time_from;
            $updateData['s_time_to']   = $request->filled('s_time_to') ? $request->s_time_to : null;
        } else {
            // Agar existing time use karna hai par pehle se kuch set nahi tha
            if (empty($login->s_date_from)) {
                $updateData['s_date_from'] = now()->format('Y-m-d');
                $updateData['s_time_from'] = now()->format('H:i:s');
            }
        }

        // Agar ye device pehle primary tha, toh primary slot khali karo
        if (!empty($login->primary_device) && str_ends_with($login->primary_device, '_' . $baseToken)) {
            $updateData['primary_device'] = null;
        }

        // Purane secondary device ko other_devices me archive kar do
        if (!empty($login->secondary_device) && !str_ends_with($login->secondary_device, '_' . $baseToken)) {
            $oldSecBase = $this->extractBaseToken($login->secondary_device);
            $otherDevices[] = [
                'device_token' => $empId . '_O_' . $oldSecBase,
                'latitude'     => 'Previous Secondary',
                'longitude'    => 'Previous Secondary',
                'time'         => now()->format('Y-m-d h:i A'),
                'status'       => 'pending'
            ];
            $updateData['other_devices'] = $otherDevices;
            $this->revokeDeviceTokens($empId, $login->secondary_device);
        }

        $this->revokeDeviceTokens($empId, $incomingToken);
        $login->update($updateData);

        return response()->json([
            'status'  => 'success',
            'message' => 'Device successfully set as SECONDARY!'
        ]);
    }

    // ==========================================
    // DEVICE MANAGEMENT & EMERGENCY OVERRIDES
    // ==========================================
    public function rejectDeviceRequest(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_id' => 'required|string', 'device_token' => 'required|string']);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $otherDevices = $login->other_devices ?? [];
        foreach ($otherDevices as &$device) {
            if ($device['device_token'] === $request->device_token) {
                $device['status'] = 'rejected';
            }
        }
        $login->update(['other_devices' => $otherDevices]);

        return response()->json(['status' => 'success', 'message' => 'Device marked as rejected.']);
    }

    public function revokeDeviceAccess(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_id' => 'required|string', 'device_token' => 'required|string']);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $updateData = [];
        if ($login->primary_device === $request->device_token) {
            $updateData['primary_device'] = null;
        }
        if ($login->secondary_device === $request->device_token) {
            $updateData['s_status'] = 'deny';
            $updateData['s_time_from'] = null;
            $updateData['s_time_to'] = null;
            $updateData['s_date_from'] = null;
            $updateData['s_date_to'] = null;
            $updateData['secondary_device'] = null;
        }

        if (count($updateData) > 0) {
            $login->update($updateData);
            $this->revokeDeviceTokens($login->user_id, $request->device_token);
        }

        return response()->json(['status' => 'success', 'message' => 'Access Revoked & active session terminated!']);
    }

    public function blockDevice(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_id' => 'required|string', 'device_token' => 'required|string']);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $otherDevices = $login->other_devices ?? [];
        $blockedDevices = $login->blocked_devices ?? [];

        $filteredDevices = array_filter($otherDevices, function ($item) use ($request) {
            return $item['device_token'] !== $request->device_token;
        });

        if (!in_array($request->device_token, $blockedDevices)) {
            $blockedDevices[] = $request->device_token;
        }

        $updateData = [
            'other_devices'   => array_values($filteredDevices),
            'blocked_devices' => $blockedDevices
        ];
        if ($login->primary_device === $request->device_token) $updateData['primary_device'] = null;
        if ($login->secondary_device === $request->device_token) {
            $updateData['secondary_device'] = null;
            $updateData['s_status'] = 'deny';
        }

        $login->update($updateData);
        $this->revokeDeviceTokens($login->user_id, $request->device_token);

        return response()->json(['status' => 'success', 'message' => 'Device permanently blocked & session terminated.']);
    }

    public function unblockDevice(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_id' => 'required|string', 'device_token' => 'required|string']);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $blockedDevices = $login->blocked_devices ?? [];
        $otherDevices = $login->other_devices ?? [];

        $blockedDevices = array_filter($blockedDevices, function ($token) use ($request) {
            return $token !== $request->device_token;
        });

        $otherDevices[] = [
            'device_token' => $request->device_token,
            'latitude'     => 'Unblocked',
            'longitude'    => 'Unblocked',
            'time'         => now()->format('Y-m-d h:i A'),
            'status'       => 'pending'
        ];

        $login->update([
            'blocked_devices' => array_values($blockedDevices),
            'other_devices'   => $otherDevices
        ]);

        return response()->json(['status' => 'success', 'message' => 'Device unblocked and moved to other devices list.']);
    }

    // Multi-Day / Indefinite Secondary Access
    public function grantEmergencyAccess(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'    => 'required|string',
            's_date_from' => 'required|date',
            's_date_to'   => 'nullable|date', // Optional: blank = indefinite
            's_time_from' => 'required',
            's_time_to'   => 'nullable',      // Optional: blank = indefinite
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $updateData = [
            's_status'    => 'allow',
            's_date_from' => $request->s_date_from,
            's_date_to'   => $request->filled('s_date_to') ? $request->s_date_to : null,
            's_time_from' => $request->s_time_from,
            's_time_to'   => $request->filled('s_time_to') ? $request->s_time_to : null,
        ];

        if ($request->filled('device_token')) {
            $token = $request->device_token;
            $baseToken = $this->extractBaseToken($token);
            $updateData['secondary_device'] = $login->user_id . '_S_' . $baseToken;

            $otherDevices = $login->other_devices ?? [];
            $filteredOther = array_filter($otherDevices, function ($d) use ($baseToken) {
                return !str_ends_with($d['device_token'], '_' . $baseToken);
            });
            $updateData['other_devices'] = array_values($filteredOther);
        }

        $login->update($updateData);

        $modeMsg = (empty($updateData['s_date_to']) && empty($updateData['s_time_to']))
            ? 'Indefinite Secondary Access Authorized (Active until manually revoked)!'
            : 'Secondary Access Time Parameters Authorized!';

        return response()->json(['status' => 'success', 'message' => $modeMsg]);
    }

    // Smart Unbind Workflow API
    public function processSmartUnbind(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'            => 'required|string',
            'action_type'         => 'required|in:replace_existing,clear_fresh',
            'target_device_token' => 'nullable|string'
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $newPassword = Str::random(10);
        $updateData = ['panel_password' => $newPassword];

        if ($request->action_type === 'replace_existing') {
            if (!$request->filled('target_device_token')) {
                return response()->json(['status' => 'error', 'message' => 'Please select a replacement device.'], 400);
            }

            $oldToken = $request->target_device_token;
            $baseToken = $this->extractBaseToken($oldToken);
            $newToken = $login->user_id . '_P_' . $baseToken;

            $otherDevices = $login->other_devices ?? [];
            $filteredOther = array_filter($otherDevices, function ($d) use ($baseToken) {
                return !str_ends_with($d['device_token'], '_' . $baseToken);
            });

            $updateData['primary_device'] = $newToken;
            $updateData['other_devices'] = array_values($filteredOther);
        } else {
            $updateData['primary_device'] = null;
        }

        $updateData['secondary_device'] = null;
        $updateData['s_status'] = 'deny';

        $login->update($updateData);
        $this->revokeDeviceTokens($login->user_id);

        return response()->json([
            'status'       => 'success',
            'message'      => 'Hardware configuration re-routed & active sessions cleared!',
            'new_password' => $newPassword
        ]);
    }

    // ==========================================
    // COMPLETE SESSION LOGS (WITH AUTO-LOGOUT & RE-LOGIN COUNT)
    // ==========================================
    public function getSessionLogs(Request $request)
    {
        $request->validate(['user_id' => 'required', 'date' => 'required|date']);

        $events = EmployeeSessionLog::where('user_id', $request->user_id)
            ->where('event_date', $request->date)
            ->orderBy('id', 'asc')
            ->get();

        $totalLogins = 0;
        $autoLogouts = 0;
        $manualLogouts = 0;
        $reloginsAfterAutoLogout = 0;
        $lastEventWasAutoLogout = false;

        foreach ($events as $ev) {
            if ($ev->event_type === 'login') {
                $totalLogins++;
                if ($lastEventWasAutoLogout) {
                    $reloginsAfterAutoLogout++;
                    $lastEventWasAutoLogout = false;
                }
            } elseif ($ev->event_type === 'auto_logout') {
                $autoLogouts++;
                $lastEventWasAutoLogout = true;
            } elseif ($ev->event_type === 'manual_logout') {
                $manualLogouts++;
                $lastEventWasAutoLogout = false;
            }
        }

        // Legacy attendance punch sessions (for reference)
        $attendance = \App\Models\Attendance::where('user_id', $request->user_id)
            ->where('date', $request->date)
            ->first();
        $punchLogs = [];
        if ($attendance && $attendance->session_logs) {
            $punchLogs = is_string($attendance->session_logs)
                ? json_decode($attendance->session_logs, true)
                : $attendance->session_logs;
        }

        return response()->json([
            'status'  => 'success',
            'summary' => [
                'total_logins'                => $totalLogins,
                'auto_logouts'                => $autoLogouts,
                'manual_logouts'              => $manualLogouts,
                'relogins_after_auto_logout'  => $reloginsAfterAutoLogout,
            ],
            'data'       => $events,
            'punch_logs' => $punchLogs,
        ]);
    }

    // ==========================================
    // HARD RESET & PASSWORD + PASSKEY REGENERATE
    // ==========================================
    public function hardResetDevice(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_id' => 'required|string']);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();

        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $newPassword = Str::random(10);
        $newPasskey = $this->generateSixDigitPasskey();

        $login->update([
            'primary_device'       => null,
            'secondary_device'     => null,
            's_status'             => 'deny',
            's_time_from'          => null,
            's_time_to'            => null,
            's_date_from'          => null,
            's_date_to'            => null,
            'panel_password'       => $newPassword,
            'passkey'              => $newPasskey,
            'passkey_attempts'     => 0,
            'passkey_locked_until' => null,
        ]);

        $this->revokeDeviceTokens($login->user_id);

        return response()->json([
            'status'       => 'success',
            'message'      => 'Device bindings cleared, sessions revoked & new credentials generated!',
            'new_password' => $newPassword,
            'new_passkey'  => $newPasskey,
        ]);
    }

    // ==========================================
    // SET DEVICE ROLE (PRIMARY / UNBIND)
    // ==========================================
    public function setDeviceRole(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'     => 'required|string',
            'device_token' => 'required|string',
            'role'         => 'required|in:primary,unbind'
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();

        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $token = $request->device_token;
        $baseToken = $this->extractBaseToken($token);
        $otherDevices = $login->other_devices ?? [];

        if ($request->role === 'primary') {
            $newToken = $login->user_id . '_P_' . $baseToken;

            $filteredOther = array_filter($otherDevices, function ($d) use ($baseToken) {
                return !str_ends_with($d['device_token'], '_' . $baseToken);
            });

            if (!empty($login->primary_device)) {
                $this->revokeDeviceTokens($login->user_id, $login->primary_device);
            }

            $login->update([
                'primary_device' => $newToken,
                'other_devices'  => array_values($filteredOther)
            ]);

            return response()->json(['status' => 'success', 'message' => 'Device successfully promoted to PRIMARY!']);
        }

        if ($request->role === 'unbind') {
            if ($login->primary_device === $token) {
                $login->update(['primary_device' => null]);
                $this->revokeDeviceTokens($login->user_id, $token);
                return response()->json(['status' => 'success', 'message' => 'Primary Device Unbound & session terminated.']);
            }
            if ($login->secondary_device === $token) {
                $login->update([
                    'secondary_device' => null,
                    's_status'         => 'deny',
                    's_time_from'      => null,
                    's_time_to'        => null,
                    's_date_from'      => null,
                    's_date_to'        => null,
                ]);
                $this->revokeDeviceTokens($login->user_id, $token);
                return response()->json(['status' => 'success', 'message' => 'Secondary Device Unbound & session terminated.']);
            }
        }

        return response()->json(['status' => 'error', 'message' => 'Device not found in active slots.'], 404);
    }

    // ==========================================
    // BULK DELETE PANEL ACCESS
    // ==========================================
    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate(['panel_ids' => 'required|array']);

        $logins = EmployeeLogin::whereIn('panel_id', $request->panel_ids)->get();
        $deletedCount = 0;

        foreach ($logins as $login) {
            if ($this->checkEmployeeScope($context, $login->user_id)) {
                $this->revokeDeviceTokens($login->user_id);
                $login->delete();
                $deletedCount++;
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => "{$deletedCount} panel access record(s) deleted & active sessions terminated!"
        ]);
    }

    // ==========================================
    // UPDATE SHIFT TIMINGS
    // ==========================================
    public function updateShiftTimings(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'    => 'required|string',
            'p_time_from' => 'required',
            'p_time_to'   => 'required'
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $login->update([
            'p_time_from' => $request->p_time_from,
            'p_time_to'   => $request->p_time_to
        ]);

        return response()->json(['status' => 'success', 'message' => 'Shift timings updated successfully.']);
    }

    // ==========================================
    // BULK COMPANY SHIFT UPDATE
    // ==========================================
    public function updateCompanyShiftTimings(Request $request)
    {
        $context = $this->getGlobalContext();

        $request->validate([
            'company_id'  => 'required',
            'p_time_from' => 'required',
            'p_time_to'   => 'required'
        ]);

        if (!$context->is_god && $context->is_director && !$this->isCompanyAllowed($context, $request->company_id)) {

            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope! You can only update your own company.'], 403);
        }

        $memberIds = DB::table('adm_regist')
            ->where('company_id', $request->company_id)
            ->pluck('member_id');

        if ($memberIds->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'No employees found in this company.'], 404);
        }

        EmployeeLogin::whereIn('user_id', $memberIds)->update([
            'p_time_from' => $request->p_time_from,
            'p_time_to'   => $request->p_time_to
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Shift timings successfully updated for all employees of the selected company!'
        ]);
    }


    // ==========================================
    // REMOVE DEVICE FROM OTHER DEVICES LIST
    // ==========================================
    public function removeOtherDevice(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'panel_id'     => 'required|string',
            'device_token' => 'required|string',
        ]);

        $login = EmployeeLogin::where('panel_id', $request->panel_id)->firstOrFail();
        if (!$this->checkEmployeeScope($context, $login->user_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $baseToken = $this->extractBaseToken($request->device_token);
        $otherDevices = is_array($login->other_devices) ? $login->other_devices : [];

        $filtered = array_values(array_filter($otherDevices, function ($d) use ($request, $baseToken) {
            $tok = $d['device_token'] ?? '';
            return $tok !== $request->device_token && !str_ends_with($tok, '_' . $baseToken);
        }));

        $login->other_devices = $filtered;
        $login->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Device removed from Other Devices list!'
        ]);
    }
}
