<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TelecallerAllocation;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use App\Mail\DailyTelecallerReportMail;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TelecallingController extends Controller
{


public function reportSecurityBreach(Request $request)
{
    try {
        $user = auth()->user(); 

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $companyName = 'JankiVilla - Amitabh Builders & Developers';
        if ($user->company) {
            $companyName = $user->company->company_name ?? $user->company->name ?? $companyName;
        }

        $branchName = 'Head Office';
        if ($user->branch) {
            $branchName = $user->branch->branch_name ?? $user->branch->name ?? $branchName;
        }

        $designation = 'Unknown Designation';
        if (!empty($user->designation_id)) {
            $fetchedDesignation = DB::table('designations')
                                    ->where('id', $user->designation_id)
                                    ->value('designation_name');
            if ($fetchedDesignation) {
                $designation = $fetchedDesignation;
            }
        }

        $timeOfBreach = \Carbon\Carbon::now()->timezone('Asia/Kolkata')->format('d-M-Y H:i:s A');

        // 🔥 NAYA: Frontend se bheja gaya call_status catch kar rahe hain 🔥
        $attemptedList = $request->input('call_status', 'All/General'); 

        $details = [
            'name' => $user->full_name ?? $user->name ?? 'Unknown User',
            'member_id' => $user->member_id ?? $user->emp_id ?? 'N/A',
            'designation' => $designation,
            'company' => $companyName,
            'branch' => $branchName,
            'time' => $timeOfBreach,
            'ip_address' => $request->ip(),
            'photo' => $user->passport_photo ?? null,
            'list_name' => $attemptedList // List ka naam array me daal diya
        ];

        $adminEmail = 'ved526543@gmail.com'; 

        \Mail::send([], [], function ($message) use ($adminEmail, $details) {
            $message->to($adminEmail)
                ->subject("⚠️ CRITICAL: Security Breach Detected (Screen Capture Attempt) - JankiVilla")
                ->html('
                    <h2 style="color: red;">Security Breach Alert</h2>
                    
                    <!-- 🔥 NAYA: Paragraph update kar diya gaya hai 🔥 -->
                    <p>A screen capture or unauthorized background switching attempt was blocked on <b>' . htmlspecialchars($details['list_name']) . '</b> call list on telecaller portal.</p>
                    
                    <table border="1" cellpadding="8" style="border-collapse: collapse;">
                        <tr><td><b>Name</b></td><td>' . $details['name'] . '</td></tr>
                        <tr><td><b>Member ID</b></td><td>' . $details['member_id'] . '</td></tr>
                        <tr><td><b>Designation</b></td><td>' . $details['designation'] . '</td></tr>
                        <tr><td><b>Company</b></td><td>' . $details['company'] . '</td></tr>
                        <tr><td><b>Branch</b></td><td>' . $details['branch'] . '</td></tr>
                        <tr><td><b>Time (IST)</b></td><td>' . $details['time'] . '</td></tr>
                        <tr><td><b>IP Address</b></td><td>' . $details['ip_address'] . '</td></tr>
                    </table>
                    <br><p>This user\'s session on the print view was permanently locked.</p>
                ');

            if (!empty($details['photo'])) {
                $photoPath = public_path($details['photo']); 
                if (file_exists($photoPath)) {
                    $message->attach($photoPath, [
                        'as' => 'breach_suspect_photo.' . pathinfo($photoPath, PATHINFO_EXTENSION),
                        'mime' => mime_content_type($photoPath)
                    ]);
                }
            }
        });

        return response()->json(['status' => 'success', 'message' => 'Breach reported']);

    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => 'Failed to send report'], 500);
    }
}



  public function getAllocations(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $query = \App\Models\TelecallerAllocation::query();

        // 1. RBAC SECURITY SCOPE
        $hasAppr = in_array('tele_appr', $context->permissions ?? []);

        if ($context->is_god || $hasAppr) {
            // Admin / Main Incharge sees all
        } elseif ($context->is_director) {
            $companyId = $context->company_id;
            $request->merge(['company_ids' => $companyId]);
            $query->whereHas('task', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        } else {
            // Particular telecaller sees only own data
            $query->where('assignee_type', get_class($user))
                  ->where('assignee_id', $user->id);
        }

        // 1.5 CASCADING HIERARCHY FILTERS
        $compIds = $request->filled('company_ids') ? explode(',', $request->company_ids) : [];
        $branchIds = $request->filled('branch_ids') ? explode(',', $request->branch_ids) : [];
        $deptIds = $request->filled('department_ids') ? explode(',', $request->department_ids) : [];
        $desigIds = $request->filled('designation_ids') ? explode(',', $request->designation_ids) : [];

        if (!empty($compIds) || !empty($branchIds) || !empty($deptIds) || !empty($desigIds)) {
            $query->whereHasMorph('assignee', ['App\Models\Employee', 'App\Models\Member'], function($q) use ($compIds, $branchIds, $deptIds, $desigIds) {
                if (!empty($compIds)) $q->whereIn('company_id', $compIds);
                if (!empty($branchIds)) {
                    $normalBIds = []; $hoCIds = [];
                    foreach ($branchIds as $bId) {
                        if (str_starts_with($bId, 'HO_')) $hoCIds[] = str_replace('HO_', '', $bId);
                        else $normalBIds[] = $bId;
                    }
                    $q->where(function($sq) use ($normalBIds, $hoCIds) {
                        if (count($normalBIds) > 0) $sq->whereIn('branch_id', $normalBIds);
                        if (count($hoCIds) > 0) {
                            $sq->orWhere(function($ssq) use ($hoCIds) {
                                $ssq->whereIn('company_id', $hoCIds)->whereNull('branch_id');
                            });
                        }
                    });
                }
                if (!empty($deptIds)) $q->whereIn('department_id', $deptIds);
                if (!empty($desigIds)) $q->whereIn('designation_id', $desigIds);
            });
        }

        if ($request->filled('assignee_ids')) {
            $query->whereIn('assignee_id', explode(',', $request->assignee_ids));
        }

        // 2. CALL STATUS & INDEX-FRIENDLY DATE MATCHING
        $isFilterApplied = $request->boolean('is_filter');
        $fStatus = $request->filled('call_status') ? trim($request->call_status) : 'all';
        $leadType = $request->filled('lead_type') ? $request->lead_type : 'all';

        if ($fStatus !== 'all') {
            if (in_array(strtolower($fStatus), ['pending', 'pending status'])) {
                $query->whereIn('telecaller_allocations.call_status', ['Pending', 'pending', 'Pending status', ''])
                      ->whereNull('telecaller_allocations.called_at');

                if ($leadType === 'fresh') $query->where('telecaller_allocations.is_rollover', 0);
                elseif ($leadType === 'rollover') $query->where('telecaller_allocations.is_rollover', 1);
            } else {
                $query->where(function($q) use ($fStatus) {
                    if ($fStatus === 'Connected') $q->whereIn('telecaller_allocations.call_status', ['Connected', 'Connected ']);
                    else $q->where('telecaller_allocations.call_status', $fStatus);
                })->whereNotNull('telecaller_allocations.called_at');
            }
        }

        if ($request->filled('followup_date_filter')) {
            $fDate = date('Y-m-d', strtotime($request->followup_date_filter));
            $query->where('telecaller_allocations.followup_date', $fDate);
        }
        if ($request->filled('called_at_filter')) {
            $cDate = date('Y-m-d', strtotime($request->called_at_filter));
            $query->whereBetween('telecaller_allocations.called_at', [$cDate . ' 00:00:00', $cDate . ' 23:59:59']);
        }

        $filterDate = $request->filled('date') ? date('Y-m-d', strtotime($request->date)) : null;
        $filterMonth = $request->filled('month') ? $request->month : null;

        if (!$isFilterApplied && empty($filterDate) && empty($filterMonth) && !$request->filled('followup_date_filter') && !$request->filled('called_at_filter')) {
            $filterDate = now()->toDateString();
        }

        // 🔥 Index-friendly range queries (whereDate ki jagah whereBetween)
        if (!empty($filterDate)) {
            $range = [$filterDate . ' 00:00:00', $filterDate . ' 23:59:59'];
            if ($fStatus !== 'all' && !in_array(strtolower($fStatus), ['pending', 'pending status'])) {
                $query->whereBetween('telecaller_allocations.called_at', $range);
            } else {
                $query->whereBetween('telecaller_allocations.created_at', $range);
            }
        } elseif (!empty($filterMonth)) {
            $startMonth = Carbon::parse($filterMonth . '-01')->startOfMonth()->toDateTimeString();
            $endMonth = Carbon::parse($filterMonth . '-01')->endOfMonth()->toDateTimeString();
            if ($fStatus !== 'all' && !in_array(strtolower($fStatus), ['pending', 'pending status'])) {
                $query->whereBetween('telecaller_allocations.called_at', [$startMonth, $endMonth]);
            } else {
                $query->whereBetween('telecaller_allocations.created_at', [$startMonth, $endMonth]);
            }
        }

        if ($request->filled('preferred_location')) {
            $prefLoc = $request->preferred_location;
            $query->where(function($q) use ($prefLoc) {
                $q->where('telecaller_allocations.preferred_location', 'LIKE', "%{$prefLoc}%")
                  ->orWhereHas('customer', function($cq) use ($prefLoc) {
                      $cq->where('preferred_location', 'LIKE', "%{$prefLoc}%");
                  });
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('cust_name', 'LIKE', "%{$search}%")
                  ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        $query->orderBy('telecaller_allocations.id', 'desc');
        $isExport = $request->boolean('is_export');
        $offset = (int) ($request->offset ?? 0);
// 🔥 Default 'pending' aur 'all' views ke liye count & summary ko 45s cache karo
        $isDefaultView = empty($compIds) && empty($branchIds) && empty($deptIds) && empty($desigIds)
            && !$request->filled('assignee_ids') && in_array(strtolower($fStatus), ['all', 'pending'])
            && !$request->filled('followup_date_filter') && !$request->filled('called_at_filter')
            && empty($filterMonth) && !$request->filled('preferred_location') && !$request->filled('search');

        $viewCacheSuffix = md5(($isFilterApplied ? '1' : '0') . '|' . strtolower($fStatus) . '|' . ($filterDate ?? 'all'));

        if ($offset === 0) {
            if ($isDefaultView && ($context->is_god || $hasAppr)) {
                $totalCount = \Illuminate\Support\Facades\Cache::remember("tele_alloc_cnt_{$viewCacheSuffix}", 45, fn () => (clone $query)->count());
            } else {
                $totalCount = (clone $query)->count();
            }
        } else {
            $totalCount = null;
        }

        $employeeSummary = [];

        if ($offset === 0 && !$isExport) {
            if (!$context->is_god && !$context->is_director && !$hasAppr) {
                $employeeSummary[] = [
                    'id' => $user->id,
                    'type' => get_class($user),
                    'name' => $user->name ?? $user->full_name ?? 'You'
                ];
            } else {
                $buildSummary = function () use ($query) {
                    $summaryQuery = clone $query;
                    $summaryQuery->getQuery()->orders = null;

                    $employeeSplit = $summaryQuery->select('assignee_id', 'assignee_type')->distinct()->get();
                    $groupedAssignees = $employeeSplit->groupBy('assignee_type');
                    $list = [];

                    foreach ($groupedAssignees as $type => $records) {
                        if (class_exists($type)) {
                            $ids = $records->pluck('assignee_id')->toArray();
                            $users = $type::select('id', 'full_name')->whereIn('id', $ids)->get()->keyBy('id');

                            foreach ($records as $split) {
                                if (isset($users[$split->assignee_id])) {
                                    $list[] = [
                                        'id' => $users[$split->assignee_id]->id,
                                        'type' => $split->assignee_type,
                                        'name' => $users[$split->assignee_id]->full_name ?? 'Unknown'
                                    ];
                                }
                            }
                        }
                    }
                    return $list;
                };

                if ($isDefaultView && ($context->is_god || $hasAppr)) {
                    $employeeSummary = \Illuminate\Support\Facades\Cache::remember("tele_emp_sum_{$viewCacheSuffix}", 60, $buildSummary);
                } else {
                    $employeeSummary = $buildSummary();
                }
            }
        }

        
        // Sirf wahi columns aur relations jo screen par zaroori hain
        $query->select(
            'telecaller_allocations.id', 'telecaller_allocations.customer_id', 'telecaller_allocations.task_id',
            'telecaller_allocations.phase_id', 'telecaller_allocations.assignee_id', 'telecaller_allocations.assignee_type',
            'telecaller_allocations.call_status', 'telecaller_allocations.remark',
            'telecaller_allocations.created_at', 'telecaller_allocations.called_at',
            'telecaller_allocations.followup_date', 'telecaller_allocations.preferred_location',
            'telecaller_allocations.probability', 'telecaller_allocations.state'
        );

        $relations = [
            'customer:id,cust_name,mobile,alternate_no,email,address,dob,anniversary_date,preferred_location',
            'task:id,title',
            'phase:id,phase_name,phase_details,phase_image',
            'assignee:id,full_name,member_id,company_id,branch_id,department_id,designation_id',
        ];

        // Heavy nested relations sirf Export par load karo
        if ($isExport) {
            $relations = array_merge($relations, [
                'assignee.company:id,company_name',
                'assignee.branch:id,branch_name',
                'assignee.department:id,department_name',
                'assignee.designation:id,designation_name',
            ]);
        }

        $query->with($relations);

        if ($isExport) {
            $data = $query->get();
            $hasMore = false;
        } else {
            // 🔥 Sirf 3 rows fetch karo (20 nahi)
            $limit = (int) ($request->length ?: 3);
            $data = $query->skip($offset)->take($limit + 1)->get();

            $hasMore = $data->count() > $limit;
            if ($hasMore) {
                $data->pop();
            }
        }

        return response()->json([
            'success' => true,
            'data' => $data,
            'has_more' => $hasMore,
            'total_count' => $totalCount,
            'employee_summary' => $employeeSummary
        ]);
    }

  // ======================================================================
    // 2. UPDATE FEEDBACK & PROGRESS BAR (With Asynchronous Background Job)
    // ======================================================================
    public function updateFeedback(Request $request, $id)
    {
        $request->validate([
            'call_status' => 'required|string',
            'calling_time' => 'required',
            'call_mins' => 'required|integer|min:0',
            'call_secs' => 'required|integer|min:0|max:59',
        ]);

        DB::beginTransaction();
        try {
            $user = auth()->user();
            $now = now();
            $todayStr = $now->toDateString();

            // 1. Get the allocation sent by frontend
            $passedAllocation = TelecallerAllocation::with('customer')->findOrFail($id);

            // 🔥 BUG FIX: Agar customer ka AAJ koi naya allocation bana hai, toh USEY update karo, purane ko nahi!
            $allocation = TelecallerAllocation::where('customer_id', $passedAllocation->customer_id)
                ->where('assignee_id', $user->id)
                ->whereDate('created_at', $todayStr)
                ->orderBy('id', 'desc')
                ->first();

            // Agar aaj ka nahi mila (say real backdate update hai), toh purana hi le lo
            if (!$allocation) {
                $allocation = $passedAllocation;
            }

            $startOfDay = $now->copy()->startOfDay();
            $endOfDay = $now->copy()->endOfDay();
            $totalSeconds = ($request->call_mins * 60) + $request->call_secs;
            
            $isLate = false;
            $lateByMinutes = 0;
            // $callingTime = \Carbon\Carbon::parse($todayStr . ' ' . $request->calling_time);
            // $expectedEndTime = $callingTime->copy()->addMinutes((int)$request->calling_duration)->addMinute();
            
            // if ($now->greaterThan($expectedEndTime->copy()->addSeconds(20))) {
            //     $isLate = true;
            //     $lateByMinutes += abs((int) $expectedEndTime->diffInMinutes($now)); 
            // }

            // $lastCall = TelecallerAllocation::where('assignee_id', $allocation->assignee_id)
            //     ->where('assignee_type', $allocation->assignee_type)
            //     ->whereBetween('called_at', [$startOfDay, $endOfDay]) 
            //     ->where('id', '!=', $allocation->id)
            //     ->whereNotNull('called_at')
            //     ->latest('called_at')
            //     ->first();

            // if ($lastCall) {
            //     $lastCallTime = \Carbon\Carbon::parse($lastCall->called_at);
            //     $expectedNextCallTime = $lastCallTime->copy()->addMinute();
            //     if ($callingTime->greaterThan($expectedNextCallTime)) {
            //         $isLate = true;
            //         $gapLate = abs((int) $expectedNextCallTime->diffInMinutes($callingTime));
            //         $lateByMinutes += $gapLate;
            //     }
            // }

            // 🔥 ONLY UPDATE ALLOCATION TABLE (Ultra Fast)
          $allocation->update([
                'call_status'      => $request->call_status,
                'interested_for'   => $request->interested_for,
                'budget'           => $request->budget,
                'probability'      => $request->probability ?? 0, // 🔥 YE LINE ADD KAREIN
                'followup_date'    => $request->followup_date,
                'followup_time'    => $request->followup_time,
                'followup_month'   => $request->followup_month,
                'dob'              => $request->dob,
                'anniversary_date' => $request->anniversary_date,
                'preferred_location' => $request->preferred_location,
                'remark'           => $request->remark,
                'state'            => $request->state,
                'calling_time'     => $request->calling_time,
                'calling_duration' => $totalSeconds,
                'is_late'          => $isLate ? 1 : 0,
                'late_by_minutes'  => $lateByMinutes,
                'called_at'        => $now, 
            ]);

            DB::commit();

            // ================================================================
            // 🔥 DISPATCH HEAVY TASKS TO BACKGROUND JOB
            // ================================================================
            $jobData = [
                'customer_id'      => $allocation->customer_id,
                'assignee_id'      => $allocation->assignee_id,
                'assignee_type'    => $allocation->assignee_type,
                'user_id'          => $user->id,
                'user_name'        => $user->name ?? $user->full_name ?? 'Telecaller',
                'user_member_id'   => $user->member_id ?? $user->id,
                'user_class'       => get_class($user),
                'is_late'          => false,  // 🔥 NAYA: Sirf Job/Timeline ke liye isko false bhej rahe hain
                'late_by_minutes'  => 0,
                'phone'            => $allocation->customer ? $allocation->customer->mobile : 'N/A',
                'time_formatted'   => \Carbon\Carbon::parse($request->calling_time)->format('h:i A'),
                'calling_duration' => ceil($totalSeconds / 60),
                // Heavy Master Table Data
                'customer_data'    => [
                    'alternate_no'        => $request->alternate_no, 
                    'email'               => $request->email,        
                    'address'             => $request->address,      
                    'dob'                 => $request->dob,          
                    'anniversary_date'    => $request->anniversary_date, 
                    'preferred_location'  => $request->preferred_location,
                    'status'              => $request->call_status,
                    'budget'              => $request->budget,
                    'interested_for'      => $request->interested_for,
                    'followup_date'       => $request->followup_date,
                    'followup_month'      => $request->followup_month,
                    'remark'              => $request->remark,
                    'state'               => $request->state,
                ]
            ];

            // Send success immediately, run everything else in background
            \App\Jobs\UpdateTaskProgressJob::dispatch($jobData)->afterResponse();

            return response()->json([
                'success' => true, 
                'message' => 'Feedback saved successfully!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    
    // ==========================================
    // 3. DYNAMIC PROVIDER LIST API
    // ==========================================
  public function getAvailableProviders(Request $request)
{
    $query = DB::table('interested_customers')
        ->where('entry_status', 'active') 
        ->where(function($q) {
            $q->whereNotNull('provider_id')->where('provider_id', '!=', '')
              ->orWhereNotNull('provider_name')->where('provider_name', '!=', '');
        });

    if ($request->filled('member_id')) {
        $query->where('is_member', 1)
              ->where('member_id', $request->member_id);
    } else {
        $query->whereIn('status', ['Pending', 'pending', 'Pending status', 'General', 'general']);
    }

    // Provider ID aur Name dono ko club karke unique list nikalna taaki data na chute
    $providers = $query->select(
            DB::raw('COALESCE(provider_id, provider_name) as id'),
            DB::raw('COALESCE(provider_name, provider_id) as name')
        )
        ->distinct()
        ->get();

    return response()->json([
        'success' => true,
        'data' => $providers
    ]);
}

  public function getProviderStats(Request $request, $providerId)
{
    // Provider ID ya Provider Name dono se match karke saara data fetch karega (~700 accurate total)
    $query = \App\Models\InterestedCustomer::where(function($q) use ($providerId) {
        $q->where('provider_id', $providerId)
          ->orWhere('provider_name', $providerId);
        
        // Agar ID di hai toh usse jude naam ko bhi include karo
        $names = \App\Models\InterestedCustomer::where('provider_id', $providerId)->pluck('provider_name')->unique()->filter();
        foreach($names as $name) {
            $q->orWhere('provider_name', $name);
        }
        
        // Agar Name diya hai toh usse judi ID ko bhi include karo
        $ids = \App\Models\InterestedCustomer::where('provider_name', $providerId)->pluck('provider_id')->unique()->filter();
        foreach($ids as $id) {
            $q->orWhere('provider_id', $id);
        }
    });

    $total = (clone $query)->count();
    
    // Aapke bataye mutabik: is_assigned = 1 matlab assign ho chuka hai
    $assigned = (clone $query)->where('is_assigned', 1)->count();
    
    // is_assigned = 0 matlab abhi baki hai
    $remaining = (clone $query)->where('is_assigned', 0)->count();

    return response()->json([
        'success' => true,
        'data' => [
            'total'     => $total,
            'assigned'  => $assigned,
            'remaining' => $remaining
        ]
    ]);
}

    // ==========================================
    // 4. PRINT REPORT FUNCTION
    // ==========================================
    public function printReport(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $compId = 1; 
        $branchId = null; 

        if ($request->filled('company_ids')) {
            $cIds = explode(',', $request->company_ids);
            if (!empty($cIds[0])) $compId = $cIds[0];
        }

        if ($request->filled('branch_ids')) {
            $bIds = explode(',', $request->branch_ids);
            foreach ($bIds as $bId) {
                if (!str_starts_with($bId, 'HO_')) {
                    $branchId = $bId;
                    break;
                }
            }
        }

        $company = \App\Models\Company::find($compId);
        $branch = $branchId ? \App\Models\Branch::find($branchId) : null;

      $query = TelecallerAllocation::with([
            // 🔥 Niche wali line me 'preferred_location' add kiya hai end me
            'customer:id,cust_name,mobile,status,interested_for,refer_by,preferred_location', 
            'task:id,title', 
            'phase:id,phase_name',
            'assignee:id,company_id,branch_id,department_id,designation_id,full_name', 'assignee.company:id,company_name', 
            'assignee.branch:id,branch_name', 
            'assignee.department:id,department_name', 
            'assignee.designation:id,designation_name'
        ]);

        // // 🔥 BUG FIX: Print Report me bhi sirf latest entries hi aani chahiye
        // $query->whereIn('telecaller_allocations.id', function($q) {
        //     $q->select(\Illuminate\Support\Facades\DB::raw('MAX(id)'))
        //       ->from('telecaller_allocations')
        //       ->groupBy('customer_id');
        // });

       $hasAppr = in_array('tele_appr', $context->permissions ?? []); // 🟢 NAYA FIX

        if ($context->is_god || $hasAppr) { // 🟢 NAYA FIX
            // All Access
        } elseif ($context->is_director) {
            $companyId = $context->company_id;
            $request->merge(['company_ids' => $companyId]);
            $query->whereHas('task', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        } else {
            $request->merge(['assignee_ids' => $user->id]);
            $query->where('assignee_type', get_class($user))
                  ->where('assignee_id', $user->id);
        }

        $compIds = $request->filled('company_ids') ? explode(',', $request->company_ids) : [];
        $branchIds = $request->filled('branch_ids') ? explode(',', $request->branch_ids) : [];
        $deptIds = $request->filled('department_ids') ? explode(',', $request->department_ids) : [];
        $desigIds = $request->filled('designation_ids') ? explode(',', $request->designation_ids) : [];

        if (!empty($compIds) || !empty($branchIds) || !empty($deptIds) || !empty($desigIds)) {
            $query->whereHasMorph('assignee', ['App\Models\Employee', 'App\Models\Member'], function($q, $type) use ($compIds, $branchIds, $deptIds, $desigIds) {
                if (!empty($compIds)) $q->whereIn('company_id', $compIds);
                if (!empty($branchIds)) {
                    $normalBIds = []; $hoCIds = [];
                    foreach ($branchIds as $bId) {
                        if (str_starts_with($bId, 'HO_')) $hoCIds[] = str_replace('HO_', '', $bId);
                        else $normalBIds[] = $bId;
                    }
                    $q->where(function($sq) use ($normalBIds, $hoCIds) {
                        if (count($normalBIds) > 0) $sq->whereIn('branch_id', $normalBIds);
                        if (count($hoCIds) > 0) {
                            $sq->orWhere(function($ssq) use ($hoCIds) {
                                $ssq->whereIn('company_id', $hoCIds)->whereNull('branch_id');
                            });
                        }
                    });
                }
                if (!empty($deptIds)) $q->whereIn('department_id', $deptIds);
                if (!empty($desigIds)) $q->whereIn('designation_id', $desigIds);
            });
        }

        if ($request->filled('assignee_ids')) {
            $query->whereIn('assignee_id', explode(',', $request->assignee_ids));
        }
       // 🔥 NAYA: Call Status capture kar rahe hain yahan 🔥
        $currentStatus = 'All/General';
        if ($request->filled('call_status')) {
            $currentStatus = $request->call_status;
            $query->where('call_status', $currentStatus);
        }
        if ($request->filled('month')) {
            $parts = explode('-', $request->month);
            if (count($parts) == 2) {
                $query->whereYear('created_at', $parts[0])->whereMonth('created_at', $parts[1]);
            }
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }
        if ($request->filled('preferred_location')) {
            $prefLoc = $request->preferred_location;
            $query->where(function($q) use ($prefLoc) {
                $q->where('preferred_location', 'LIKE', "%{$prefLoc}%")
                  ->orWhereHas('customer', function($cq) use ($prefLoc) {
                      $cq->where('preferred_location', 'LIKE', "%{$prefLoc}%");
                  });
            });
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('customer', function($q) use ($search) {
                $q->where('cust_name', 'LIKE', "%{$search}%")
                  ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        $query->orderByRaw("FIELD(call_status, 'Pending') DESC")->orderBy('created_at', 'desc');
       $allocations = $query->select('id', 'customer_id', 'task_id', 'phase_id', 'assignee_id', 'assignee_type', 'call_status', 'remark', 'created_at', 'called_at', 'preferred_location', 'probability')->get(); 

        // 🔥 FLAG CAPTURE KARO 🔥
        $is_secure_view = $request->boolean('is_secure_view');

        // 🔥 NAYA: `$currentStatus` ko compact ke zariye view me bhej diya 🔥
      return view('employee.print_calling_report', [
        'allocations' => $allocations,
        'company' => $company,
        'branch' => $branch,
        'is_secure_view' => $is_secure_view,
        'call_status' => $currentStatus
    ]);
    }

// ======================================================================
    // 5. SUMMARY DATA ARRAYS (STRICT FULLY SYNCED LOGIC FIXED)
    // ======================================================================
 private function getSummaryDataArray($request, $isPrint = false)
    {
        $empId = ($request->filled('emp_id') && $request->emp_id !== 'undefined' && $request->emp_id !== 'null') ? $request->emp_id : auth()->id();
        $empType = ($request->filled('emp_type') && $request->emp_type !== 'undefined' && $request->emp_type !== 'null') ? $request->emp_type : 'App\\Models\\Employee';

        $isFilterApplied = $request->boolean('is_filter');
        $filterDate = $request->filled('date') ? date('Y-m-d', strtotime($request->date)) : null;
        $filterMonth = $request->filled('month') ? $request->month : null;

        // Agar Apply nahi dabaya aur koi filter nahi hai, tabhi aaj ki date lo
        if (!$isFilterApplied && empty($filterDate) && empty($filterMonth) && !$request->filled('followup_date_filter') && !$request->filled('called_at_filter')) {
            $filterDate = now()->toDateString();
        }

        // Base query builder (Reusable for fast SQL aggregation)
        $baseQuery = function () use ($empId, $empType, $request, $filterDate, $filterMonth) {
            $q = \App\Models\TelecallerAllocation::where('assignee_id', $empId)
                ->where('assignee_type', $empType);

            if ($request->filled('followup_date_filter')) {
                $q->where('followup_date', date('Y-m-d', strtotime($request->followup_date_filter)));
            }
            if ($request->filled('called_at_filter')) {
                $cDate = date('Y-m-d', strtotime($request->called_at_filter));
                $q->whereBetween('called_at', [$cDate . ' 00:00:00', $cDate . ' 23:59:59']);
            }

            if (!empty($filterDate)) {
                $start = $filterDate . ' 00:00:00';
                $end = $filterDate . ' 23:59:59';
                $q->where(function ($sub) use ($start, $end) {
                    $sub->whereBetween('created_at', [$start, $end])
                        ->orWhereBetween('called_at', [$start, $end]);
                });
            } elseif (!empty($filterMonth)) {
                $start = Carbon::parse($filterMonth . '-01')->startOfMonth()->toDateTimeString();
                $end = Carbon::parse($filterMonth . '-01')->endOfMonth()->toDateTimeString();
                $q->where(function ($sub) use ($start, $end) {
                    $sub->whereBetween('created_at', [$start, $end])
                        ->orWhereBetween('called_at', [$start, $end]);
                });
            }

            return $q;
        };

        // 🔥 1. ULTRA-FAST SQL GROUP BY (63,000 rows RAM me load karne ke bajay direct SQL count)
        $hasRange = !empty($filterDate) || !empty($filterMonth);
        $rangeStart = null;
        $rangeEnd = null;

        if (!empty($filterDate)) {
            $rangeStart = $filterDate . ' 00:00:00';
            $rangeEnd = $filterDate . ' 23:59:59';
        } elseif (!empty($filterMonth)) {
            $rangeStart = Carbon::parse($filterMonth . '-01')->startOfMonth()->toDateTimeString();
            $rangeEnd = Carbon::parse($filterMonth . '-01')->endOfMonth()->toDateTimeString();
        }

        $aggQuery = $baseQuery()->selectRaw("
            CASE 
                WHEN call_status IS NULL OR TRIM(call_status) = '' OR LOWER(TRIM(call_status)) IN ('pending', 'pending status') 
                THEN 'Pending' 
                ELSE TRIM(call_status) 
            END as status_label,
            COUNT(*) as total_rows,
            SUM(CASE WHEN called_at IS NULL THEN 1 ELSE 0 END) as uncalled_rows,
            SUM(CASE WHEN called_at IS NOT NULL THEN 1 ELSE 0 END) as called_rows
        ");

        if ($hasRange) {
            $aggQuery->selectRaw("
                SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as assigned_in_range,
                SUM(CASE WHEN created_at BETWEEN ? AND ? AND called_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as called_fresh_in_range,
                SUM(CASE WHEN (created_at NOT BETWEEN ? AND ?) AND called_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as backdate_in_range,
                SUM(CASE WHEN created_at BETWEEN ? AND ? AND (called_at IS NULL OR called_at NOT BETWEEN ? AND ?) THEN 1 ELSE 0 END) as left_in_range
            ", [
                $rangeStart, $rangeEnd,
                $rangeStart, $rangeEnd, $rangeStart, $rangeEnd,
                $rangeStart, $rangeEnd, $rangeStart, $rangeEnd,
                $rangeStart, $rangeEnd, $rangeStart, $rangeEnd
            ]);
        }

        $groupedRows = $aggQuery->groupBy('status_label')->get();

        $summary = [];
        foreach ($groupedRows as $row) {
            $st = $row->status_label;
            if ($hasRange) {
                $summary[$st] = [
                    'assigned'        => (int) $row->assigned_in_range,
                    'called'          => (int) $row->called_fresh_in_range,
                    'backdate_called' => ($st === 'Pending') ? 0 : (int) $row->backdate_in_range,
                    'left'            => (int) $row->left_in_range,
                ];
            } else {
                // 🔥 Jab All History (koi date/month nahi) select ho toh poora exact breakdown dikhao
                $summary[$st] = [
                    'assigned'        => (int) $row->total_rows,
                    'called'          => ($st === 'Pending') ? 0 : (int) $row->called_rows,
                    'backdate_called' => 0,
                    'left'            => (int) $row->uncalled_rows,
                ];
            }
        }

        // 🔥 2. HOT LEADS (Sirf Interested/Site Visit statuses hi fetch karo, saari 63k rows nahi)
        $hotStatusesList = [
            'Interested', 'Interested Call', 'Highly Interested',
            'Site visit Scheduled', 'Site visit Scheduled Call',
            'Site Visit Done', 'Site Visit Done Call'
        ];

        $hotAllocations = $baseQuery()
            ->select('id', 'customer_id', 'call_status', 'assigned_status', 'remark', 'is_rollover')
            ->whereIn('call_status', $hotStatusesList)
            ->with(['customer:id,cust_name,mobile,refer_by'])
            ->orderBy('id', 'desc')
            ->get();

        $freshInterestedCustomers = [];
        $oldInterestedCustomers = [];
        $othersInterestedCustomers = [];

        foreach ($hotAllocations as $alloc) {
            if ($alloc->customer) {
                $dataToPush = [
                    'name'       => $alloc->customer->cust_name,
                    'mobile'     => $alloc->customer->mobile,
                    'refer_by'   => $alloc->customer->refer_by ?? 'N/A',
                    'status'     => trim($alloc->call_status),
                    'old_status' => $alloc->assigned_status ?? 'N/A',
                    'remark'     => $alloc->remark
                ];
                if ($alloc->is_rollover == 1) $oldInterestedCustomers[] = $dataToPush;
                else $freshInterestedCustomers[] = $dataToPush;
            }
        }

        // 🔥 3. COMPLETED CALLS & EXTRA STATS (Sirf Print / PDF ke liye load karo, Modal ke liye skip!)
        $completedCalls = [];
        $blankLocationCalls = [];
        $extraStats = [
            'total_duration_sec' => 0,
            'total_late_calls'   => 0,
            'total_connected'    => 0,
            'total_calls_made'   => 0,
            'total_time_sec'     => 0
        ];

        if ($isPrint) {
            $calledAllocations = $baseQuery()
                ->select('id', 'customer_id', 'call_status', 'remark', 'called_at', 'calling_duration', 'is_late', 'calling_time', 'preferred_location', 'probability')
                ->whereNotNull('called_at')
                ->with(['customer:id,cust_name,mobile,refer_by,address,preferred_location'])
                ->get();

            $conStatuses = ['connected', 'interested', 'highly interested', 'site visit scheduled', 'followup required', 'price discussion', 'call back requested', 'not interested', 'lost lead', 'on hold', 'site visit done call', 'booking done', 'follow up'];
            $excludedBlankLocStatuses = ['not answering call', 'not reachable', "number doesn't exists call", 'busy', 'switched off', 'dnd/call rejected', 'incoming call not available'];

            foreach ($calledAllocations as $alloc) {
                $status = trim((string) $alloc->call_status);
                $extraStats['total_duration_sec'] += (int) $alloc->calling_duration;
                $extraStats['total_calls_made']++;

                if ($alloc->is_late) $extraStats['total_late_calls']++;
                if (in_array(strtolower($status), $conStatuses)) $extraStats['total_connected']++;

                $loc = $alloc->preferred_location ?? ($alloc->customer->preferred_location ?? null);
                $custAddress = $alloc->customer->address ?? null;

                if (!in_array(strtolower($status), $excludedBlankLocStatuses) && empty(trim((string) $loc))) {
                    $blankLocationCalls[] = [
                        'name'    => $alloc->customer->cust_name ?? 'N/A',
                        'address' => !empty(trim((string) $custAddress)) ? $custAddress : 'N/A',
                        'remark'  => $alloc->remark ?? '-'
                    ];
                }

                if ($alloc->customer) {
                    $durSecs = (int) $alloc->calling_duration;
                    $durMins = floor($durSecs / 60);
                    $remSecs = $durSecs % 60;
                    $durStr = ($durMins > 0 ? "{$durMins}m " : "") . "{$remSecs}s";

                    $completedCalls[] = [
                        'name'          => $alloc->customer->cust_name,
                        'mobile'        => $alloc->customer->mobile ?? 'N/A',
                        'refer_by'      => $alloc->customer->refer_by ?? 'N/A',
                        'call_status'   => $status,
                        'calling_time'  => $alloc->calling_time ? date('h:i A', strtotime($alloc->calling_time)) : 'N/A',
                        'call_duration' => $durStr ?: '0s',
                        'remark'        => $alloc->remark ?? '-',
                        'probability'   => $alloc->probability ?? 0
                    ];
                }
            }

            $extraStats['total_time_sec'] = $extraStats['total_duration_sec'] + ($extraStats['total_calls_made'] * 60);
        }

        return [
            'summary'              => $summary,
            'fresh_interested'     => $freshInterestedCustomers,
            'old_interested'       => $oldInterestedCustomers,
            'others_interested'    => $othersInterestedCustomers,
            'completed_calls'      => $completedCalls,
            'blank_location_calls' => $blankLocationCalls,
            'extra_stats'          => $extraStats,
            'empId'                => $empId,
            'empType'              => $empType
        ];
    }


            public function getSummary(Request $request)
             { 
                return response()->json(['success' => true, 'data' => $this->getSummaryDataArray($request)['summary']]); 
            }
    
        public function getDetailedSummary(Request $request) {
        $data = $this->getSummaryDataArray($request);
        return response()->json([
            'status' => 'success', 
            'summary' => $data['summary'], 
            'fresh_interested_customers' => $data['fresh_interested'], 
            'old_interested_customers' => $data['old_interested'],      
            'others_interested_customers' => $data['others_interested'] 
        ]);
    }

 public function printSummary(Request $request)
    {
        $data = $this->getSummaryDataArray($request, true);
        $employee = null; $company = null; $branch = null;
        if (class_exists($data['empType'])) {
            $employee = $data['empType']::with(['company', 'branch'])->find($data['empId']);
            if ($employee) { $company = $employee->company; $branch = $employee->branch; }
        }
        return view('admin.telecalling.summary_print', [
            'summary' => $data['summary'], 
            'employee' => $employee, 
            'company' => $company, 
            'branch' => $branch, 
            'request' => $request, 
            'completedCalls' => $data['completed_calls'],
            'blankLocationCalls' => $data['blank_location_calls'], // 🔥 Added here
            'interestedCustomers' => array_merge($data['fresh_interested'], $data['old_interested'], $data['others_interested']), 
            'extraStats' => $data['extra_stats'] 
        ]);
    }


    public function fixBlunder(Request $request)
    {
        $mobiles = $request->mobiles;
        
        if (empty($mobiles) || !is_array($mobiles)) {
            return response()->json(['status' => 'error', 'message' => 'No mobiles provided'], 400);
        }

        $customerCount = 0;
        $allocationCount = 0;

        $customers = \App\Models\InterestedCustomer::whereIn('mobile', $mobiles)->get();

        foreach ($customers as $customer) {
            $customer->assigned_telecaller = 'ABDPL-A/0021';
            $customer->save();
            $customerCount++;

            $allocUpdated = TelecallerAllocation::where('customer_id', $customer->id)
                            ->update(['assignee_id' => 33]);
            
            $allocationCount += $allocUpdated;
        }

        return response()->json([
            'status' => 'success',
            'customer_count' => $customerCount,
            'allocation_count' => $allocationCount
        ]);
    }


    public function getTodayStats()
    {
        $today = now()->toDateString();

        // Raw SQL Query to calculate all metrics in a single hit for today's allocations
        $stats = \App\Models\TelecallerAllocation::select(
                'assignee_id',
                'assignee_type',
                DB::raw('COUNT(id) as total_assigned_today'),
                
                // Rollover Counts (Follow-ups, Leftovers, 3-Day Rollovers)
                DB::raw('SUM(CASE WHEN is_rollover = 1 THEN 1 ELSE 0 END) as total_rollover'),
                DB::raw('SUM(CASE WHEN is_rollover = 1 AND call_status LIKE "%Interested%" THEN 1 ELSE 0 END) as rollover_interested'),
                
                // Fresh Leads Counts
                DB::raw('SUM(CASE WHEN is_rollover = 0 THEN 1 ELSE 0 END) as total_fresh'),
                DB::raw('SUM(CASE WHEN is_rollover = 0 AND call_status LIKE "%Interested%" THEN 1 ELSE 0 END) as fresh_interested')
            )
            ->whereDate('created_at', $today)
            ->with(['assignee' => function($q) {
                // Fetching basic details of assignee to show in response
                $q->select('id', 'full_name', 'member_id', 'member_name'); 
            }])
            ->groupBy('assignee_id', 'assignee_type')
            ->get();

        // Format data for clean JSON output
        $formattedStats = $stats->map(function ($stat) {
            $name = $stat->assignee->full_name ?? $stat->assignee->member_name ?? 'Unknown';
            $memberId = $stat->assignee->member_id ?? 'N/A';
            
            return [
                'telecaller_name'      => $name,
                'telecaller_id'        => $memberId,
                'total_assigned_today' => (int) $stat->total_assigned_today,
                'total_rollover'       => (int) $stat->total_rollover,
                'rollover_interested'  => (int) $stat->rollover_interested,
                'total_fresh'          => (int) $stat->total_fresh,
                'fresh_interested'     => (int) $stat->fresh_interested,
            ];
        });

        return response()->json([
            'success' => true,
            'date'    => $today,
            'message' => 'Today\'s Data Distribution by Assignee',
            'data'    => $formattedStats
        ]);
    }
        public function debugTodayStats()
            {
                $today = now()->toDateString();

                // Database se aaj ki date ka saara kachha- चिट्ठा (post-mortem)
                $stats = \App\Models\TelecallerAllocation::select(
                        'assignee_id',
                        'assignee_type',
                        DB::raw('COUNT(id) as total_assigned_today'),
                        
                        // Rollover Math (1)
                        DB::raw('SUM(CASE WHEN is_rollover = 1 THEN 1 ELSE 0 END) as total_rollover'),
                        DB::raw('SUM(CASE WHEN is_rollover = 1 AND call_status LIKE "%Interested%" THEN 1 ELSE 0 END) as rollover_interested'),
                        
                        // Fresh Leads Math (0)
                        DB::raw('SUM(CASE WHEN is_rollover = 0 THEN 1 ELSE 0 END) as total_fresh'),
                        DB::raw('SUM(CASE WHEN is_rollover = 0 AND call_status LIKE "%Interested%" THEN 1 ELSE 0 END) as fresh_interested')
                    )
                    ->whereDate('created_at', $today)
                    ->with(['assignee' => function($q) {
                        // Name aur ID lane ke liye
                        $q->select('id', 'full_name', 'member_id'); 
                    }])
                    ->groupBy('assignee_id', 'assignee_type')
                    ->get();

                // Seedha Controller se HTML return kar rahe hain temporary view ke liye
                $html = '<!DOCTYPE html><html><head><title>Today Allocation Stats</title>';
                $html .= '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">';
                $html .= '</head><body class="bg-light p-5">';
                $html .= '<div class="container bg-white p-4 rounded shadow-lg">';
                $html .= '<h3 class="fw-bold text-dark mb-4 border-bottom pb-2">🎯 Allocation Post-Mortem (Date: '.$today.')</h3>';
                $html .= '<table class="table table-bordered table-hover text-center align-middle">';
                $html .= '<thead class="table-dark">
                            <tr>
                                <th class="text-start">Telecaller Name</th>
                                <th>Member ID</th>
                                <th class="text-primary">Total Assigned</th>
                                <th class="text-warning">Total Rollover (1)</th>
                                <th class="text-success">Rollover Interested</th>
                                <th class="text-info">Total Fresh (0)</th>
                                <th class="text-success">Fresh Interested</th>
                            </tr>
                        </thead><tbody>';

                if($stats->isEmpty()) {
                    $html .= '<tr><td colspan="7" class="text-danger fw-bold py-4">Aaj ('.$today.') koi bhi task allocate nahi hua hai!</td></tr>';
                }

                foreach($stats as $stat) {
                    $name = $stat->assignee->full_name ?? $stat->assignee->member_name ?? 'Unknown';
                    $memberId = $stat->assignee->member_id ?? 'N/A';
                    
                    $html .= "<tr>
                                <td class='text-start fw-bold text-secondary'>{$name}</td>
                                <td><span class='badge bg-secondary'>{$memberId}</span></td>
                                <td class='fw-bold fs-5 text-primary bg-light'>{$stat->total_assigned_today}</td>
                                <td class='fw-bold fs-5 text-warning'>{$stat->total_rollover}</td>
                                <td class='fw-bold fs-5 text-success'>{$stat->rollover_interested}</td>
                                <td class='fw-bold fs-5 text-info bg-light'>{$stat->total_fresh}</td>
                                <td class='fw-bold fs-5 text-success bg-light'>{$stat->fresh_interested}</td>
                            </tr>";
                }

                $html .= '</tbody></table></div></body></html>';

                return response($html);
            }

    // ======================================================================
    // ONE-TIME SYNC: Purane Data ko naye 'is_assigned' model par shift karna
    // ======================================================================
    public function syncLegacyData()
    {
        // Data zyada ho sakta hai, isliye script timeout badha rahe hain
        set_time_limit(0); 

        // Har customer ki sirf sabse LATEST allocation uthayenge
        $allocations = \App\Models\TelecallerAllocation::select('customer_id', 'assignee_id', 'assignee_type')
            ->whereIn('id', function ($query) {
                $query->select(\Illuminate\Support\Facades\DB::raw('MAX(id)'))
                      ->from('telecaller_allocations')
                      ->groupBy('customer_id');
            })
            ->get();

        $updateCount = 0;

        foreach ($allocations as $alloc) {
            $memberId = null;

            // Assignee (Employee/Member) ki table se member_id nikalna
            if (class_exists($alloc->assignee_type)) {
                $assignee = $alloc->assignee_type::find($alloc->assignee_id);
                if ($assignee) {
                    $memberId = $assignee->member_id ?? null;
                }
            }

            // Data prepare karna
            $updateData = ['is_assigned' => 1];
            
            if ($memberId) {
                $updateData['assigned_telecaller'] = $memberId;
            }

            // interested_customers table me master update
            \App\Models\InterestedCustomer::where('id', $alloc->customer_id)
                ->update($updateData);

            $updateCount++;
        }

        return response()->json([
            'success' => true,
            'message' => "Jadoo ho gaya bhai! Total {$updateCount} purane customers ka data successfully sync aur update ho gaya hai.",
        ]);
    }

   // ======================================================================
    // SEND DAILY REPORT EMAIL (Summary + PDF Attachments)
    // ======================================================================
    public function sendDailyReportEmail(Request $request)
    {
        $request->validate([
            'email_to' => 'required|email'
        ]);

        $date = $request->date ?? now()->format('Y-m-d');
        $displayDate = Carbon::parse($date)->format('d/m/Y');
        
        // Sirf unhi active employees ko lein jinki aaj koi allocation hai ya entry hai
        $today = now()->toDateString();
        $assigneeIds = \App\Models\TelecallerAllocation::whereDate('created_at', $today)
            ->orWhereDate('called_at', $today)
            ->pluck('assignee_id')
            ->unique();

        $telecallers = \App\Models\Employee::whereIn('id', $assigneeIds)
            ->where('emp_status', 'active')
            ->get();

        $globalAssigned = 0;
        $globalCalled = 0;
        $globalConnected = 0;
        $globalLeft = 0;
        
        $individualSummary = "";
        $pdfAttachments = [];

        // 2. Har Telecaller ke liye loop chalayein
        foreach ($telecallers as $emp) {
            
            // Ek custom request banayenge jisme is employee ki details hongi
            $customReq = new Request([
                'emp_id' => $emp->id,
                'emp_type' => get_class($emp),
                'date' => $date,
                'is_filter' => 1
            ]);

            // Aapke existing function se data extract kar rahe hain
            $data = $this->getSummaryDataArray($customReq, true);

            $summary = $data['summary'];
            $completedCalls = $data['completed_calls'];
            $blankLocationCalls = $data['blank_location_calls'];
            $extraStats = $data['extra_stats'];
            
            // Teeno type ki hot leads ko ek single array me merge karna 
            $interestedCustomers = array_merge($data['fresh_interested'], $data['old_interested'], $data['others_interested']);

            // 3. Email ki body ke liye totals calculate karein
            $empAssigned = 0; 
            $empCalled = 0; 
            $empLeft = 0;
            
            foreach($summary as $s) {
                $empAssigned += $s['assigned'] ?? 0;
                $empCalled += $s['called'] ?? 0;
                $empLeft += $s['left'] ?? 0;
            }
            $empConnected = $extraStats['total_connected'] ?? 0;

            // Global (Sabhi telecallers ka mila kar) total add karein
            $globalAssigned += $empAssigned;
            $globalCalled += $empCalled;
            $globalConnected += $empConnected;
            $globalLeft += $empLeft;

            // Email me likhne ke liye is telecaller ka ek line ka text banayein
            $individualSummary .= "🔹 {$emp->full_name} ({$emp->member_id}):\n";
            $individualSummary .= "   Assigned: {$empAssigned} | Called: {$empCalled} | Connected: {$empConnected} | Pending: {$empLeft}\n\n";

            // 4. PDF GENERATE KAREIN 
                    $pdf = Pdf::loadView('admin.telecalling.summary_print', [
                'employee' => $emp,
                'summary' => $summary,
                'completedCalls' => $completedCalls,
                'interestedCustomers' => $interestedCustomers,
                'blankLocationCalls' => $blankLocationCalls,
                'extraStats' => $extraStats,
                'company' => $emp->company ?? null,
                'branch' => $emp->branch ?? null,
                'request' => (object)['date' => $date],
                'is_pdf' => true // 🔥 Yeh line add karni hai taaki pata chale PDF ban raha hai
            ]);

            // PDF ko array me attach karein
            $fileName = str_replace(' ', '_', $emp->full_name) . '_Report_' . $date . '.pdf';
            $pdfAttachments[] = [
                'data' => $pdf->output(),
                'filename' => $fileName
            ];
                    }

                    // 5. Email ki Main Text Body Prepare karein 
                    $finalSummaryText = "📊 **TODAY's OVERALL SUMMARY** 📊\n";
                    $finalSummaryText .= "Total Assigned: $globalAssigned\n";
                    $finalSummaryText .= "Total Called: $globalCalled\n";
                    $finalSummaryText .= "Total Connected: $globalConnected\n";
                    $finalSummaryText .= "Total Left (Pending): $globalLeft\n";
                    $finalSummaryText .= "----------------------------------------\n\n";
                    $finalSummaryText .= "👤 **INDIVIDUAL TELECALLER STATS** 👤\n\n";
                    $finalSummaryText .= $individualSummary;

                    // 6. Mail Bhej dein
                    Mail::to($request->email_to)->send(new DailyTelecallerReportMail($finalSummaryText, $pdfAttachments, $displayDate));

                    return back()->with('success', 'Email sent successfully with ' . count($pdfAttachments) . ' attached PDFs!');
    }

    public function showEmailSender()
    {
        // Yahan 'reports.email_sender' us blade file ka path hai 
        // jahan aapne wo UI banaya hai
        return view('admin.reports.email_sender'); 
    }

       // ======================================================================
    // 🔥 REASSIGNMENT MODULE: GET ALLOCATED TELECALLERS LIST
    // ======================================================================
    public function getAllocatedTelecallersList(Request $request)
    {
        // Un sabhi assignees ki list nikalna jinhe aaj tak data assign hua hai
        $allocations = \App\Models\TelecallerAllocation::select('assignee_id', 'assignee_type')
            ->distinct()
            ->get();

        $telecallers = [];

        foreach ($allocations as $alloc) {
            if (class_exists($alloc->assignee_type)) {
                $user = $alloc->assignee_type::select('id', 'full_name', 'member_id', 'emp_status')
                            ->find($alloc->assignee_id);
                
                if ($user) {
                    $name = $user->full_name ?? $user->member_name ?? 'Unknown';
                    $memberId = $user->member_id ?? 'N/A';
                    
                    // Active/Inactive status flag (optional, bas UI me dikhane ke liye)
                    $isActive = true;
                    if (isset($user->emp_status) && $user->emp_status !== 'active') $isActive = false;
                    if (isset($user->status) && $user->status !== 'active') $isActive = false;

                    $telecallers[] = [
                        'id' => $user->id,
                        'type' => $alloc->assignee_type,
                        'name' => "{$name} ({$memberId}) " . ($isActive ? "" : "[Inactive]"),
                    ];
                }
            }
        }

        return response()->json(['success' => true, 'data' => $telecallers]);
    }

    // ======================================================================
    // 🔥 REASSIGNMENT MODULE: GET LIVE STATS BASED ON FILTERS
    // ======================================================================
    public function getReassignmentStats(Request $request)
    {
        $request->validate([
            'old_assignee_id' => 'required|integer',
            'old_assignee_type' => 'required|string',
            'status' => 'required|string',
        ]);

        $query = \App\Models\TelecallerAllocation::where('assignee_id', $request->old_assignee_id)
                    ->where('assignee_type', $request->old_assignee_type);

        // Date ya Month filter apply karna
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        } elseif ($request->filled('month')) {
            $parts = explode('-', $request->month); // YYYY-MM
            if (count($parts) == 2) {
                $query->whereYear('created_at', $parts[0])->whereMonth('created_at', $parts[1]);
            }
        }

        // 1. Total Assigned (is date range me usko total kitna data mila)
        $totalAssigned = (clone $query)->count();

        // 2. Total Status Data (us range me se kitno ka current call_status selected status se match karta hai)
        $statusQuery = (clone $query)->where('call_status', $request->status)
                                     ->select('customer_id')
                                     ->distinct();
                                     
        $customerIdsWithStatus = $statusQuery->pluck('customer_id')->toArray();
        
        // 🔥 FIX: Sirf unhi leads ko gino jo Master Table me abhi bhi ZINDA (exist) hain 🔥
        $totalStatusData = 0;
        if (!empty($customerIdsWithStatus)) {
            $totalStatusData = \App\Models\InterestedCustomer::whereIn('id', $customerIdsWithStatus)->count();
        }

        // 3. Total Left Data (In status walo me se kitne customers abhi bhi usi telecaller ke paas assigned hain)
        // Agar customer kisi aur ko assign ho chuka hai (is_assigned = 1 to other), toh wo 'Left' me count nahi hoga.
        $customerIdsWithStatus = $statusQuery->pluck('customer_id')->toArray();
        
        $totalLeftData = 0;
        if (!empty($customerIdsWithStatus)) {
            // Find member_id of the old telecaller
            $oldTelecaller = $request->old_assignee_type::find($request->old_assignee_id);
            $oldMemberId = $oldTelecaller->member_id ?? $request->old_assignee_id;

            $totalLeftData = \App\Models\InterestedCustomer::whereIn('id', $customerIdsWithStatus)
                                ->where(function($q) use ($oldMemberId) {
                                    $q->where('assigned_telecaller', $oldMemberId)
                                      ->orWhere('is_assigned', 0); // 🟢 Unlocked data ko bhi Available manega
                                }) 
                                ->count();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'total_assigned' => $totalAssigned,
                'total_status_data' => $totalStatusData,
                'total_left_data' => $totalLeftData
            ]
        ]);
    }

    // ======================================================================
    // 🔥 REASSIGNMENT MODULE: RESET & FREE LEADS
    // ======================================================================
    public function resetReassignData(Request $request)
    {
        $request->validate([
            'old_assignee_id' => 'required|integer',
            'old_assignee_type' => 'required|string',
            'status' => 'required|string',
        ]);

        $query = \App\Models\TelecallerAllocation::where('assignee_id', $request->old_assignee_id)
                    ->where('assignee_type', $request->old_assignee_type);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        } elseif ($request->filled('month')) {
            $parts = explode('-', $request->month);
            if (count($parts) == 2) {
                $query->whereYear('created_at', $parts[0])->whereMonth('created_at', $parts[1]);
            }
        }

        // Status match karne wale unique customers
        $customerIdsWithStatus = (clone $query)->where('call_status', $request->status)
                                     ->distinct()
                                     ->pluck('customer_id')
                                     ->toArray();
                                     
        if (!empty($customerIdsWithStatus)) {
            // 🔥 MASTER TABLE ME SABKO UNLOCK KAR DO 🔥
            \App\Models\InterestedCustomer::whereIn('id', $customerIdsWithStatus)
                ->update([
                    'is_assigned' => 0,
                    // 'assigned_telecaller' => null, // Optional: pura blank karne ke liye
                    'updated_at' => now()
                ]);
        }

        // Action ke baad instantly naye fresh stats waapas bhej do
        return $this->getReassignmentStats($request);
    }


    // ======================================================================
    // 🔥 ADVANCED REASSIGNMENT: GET DATE-WISE STATS & PROVIDER LIST
    // ======================================================================
    public function getReassignDateStats(Request $request)
    {
        $request->validate([
            'old_assignee_id' => 'required|integer',
            'old_assignee_type' => 'required|string',
        ]);

        $query = \App\Models\TelecallerAllocation::where('assignee_id', $request->old_assignee_id)
                    ->where('assignee_type', $request->old_assignee_type);

        // Date Range ya Month filter apply karna
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        } elseif ($request->filled('month')) {
            $parts = explode('-', $request->month);
            if (count($parts) == 2) {
                $query->whereYear('created_at', $parts[0])->whereMonth('created_at', $parts[1]);
            }
        }

        // 1. Total Assigned Data in this specific date range
        $totalAssignedInRange = (clone $query)->count();

        // 2. Fetch Unique Providers for these specific customers
        $customerIds = (clone $query)->distinct()->pluck('customer_id')->toArray();
        
        $providers = [];
        if (!empty($customerIds)) {
            // Master table me ja kar in customers ke providers check karenge
            $providers = \App\Models\InterestedCustomer::whereIn('id', $customerIds)
                            ->whereNotNull('provider_name')
                            ->where('provider_name', '!=', '')
                            ->distinct()
                            ->pluck('provider_name')
                            ->toArray();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'total_assigned' => $totalAssignedInRange,
                'providers' => $providers
            ]
        ]);
    }



}