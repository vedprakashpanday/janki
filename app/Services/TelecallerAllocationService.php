<?php

namespace App\Services;

use App\Models\InterestedCustomer;
use App\Models\TelecallerAllocation;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TelecallerAllocationService
{
    protected $blacklistStatuses = [
        'Number Doesn\'t Exists call',
        'Number Does Not exists',
        'Booking Done',
        'Booking Confirm',
        'Lost',
        'Lost Lead',
        'Not Interested',
        'Not Interested Call',
        'Registry Completed',
        'registry Done',
        'Site Visit Done Call',
        'Site Visit Done'
    ];
  
    protected $rolloverStatuses = [
        'Busy',
        'Switch Off',
        'Switched Off',
        'DND/Call Rejected',
        'DND/Call Restricted',
        'Not Reachable',
        'Not Reachable call',
        'Not Answering',
        'Not Answering Call',
        'Incoming Call Not Available'
    ];

    protected $priorityStatuses = [
        'Follow Up',
        'Interested',
        'Highly Interested',
        'Connected',
        'Connected ',
        'Call Back Requested',
        'On Hold',
        'Site visit Scheduled',
        'Site Visit Scheduled Call'
    ];

    private function getCustomerRemarkHistory($customerId)
    {
        $historyRecords = TelecallerAllocation::with('assignee')
            ->where('customer_id', $customerId)
            ->whereNotNull('called_at')
            ->whereNotNull('remark')
            ->orderBy('called_at', 'desc')
            ->take(3)
            ->get();

        if ($historyRecords->isEmpty()) {
            $cust = InterestedCustomer::find($customerId);
            return ($cust && $cust->remark) ? "\n--- History ---\n[Prev]: " . $cust->remark : "";
        }

        $historyText = "\n\n--- History ---";
        foreach ($historyRecords as $rec) {
            $date = Carbon::parse($rec->called_at)->format('d-M-y');
            $callerName = $rec->assignee ? ($rec->assignee->full_name ?? $rec->assignee->member_name) : 'Unknown';
            $cleanRemark = explode("\n--- History ---", $rec->remark)[0];
            $cleanRemark = preg_replace('/^(🔥|⚠️|⏰|✨|🚨|🔄)\s*\[.*?\]\s*/', '', $cleanRemark);
            $historyText .= "\n[{$date} | {$callerName}]: {$rec->call_status} - " . trim($cleanRemark);
        }
        return $historyText;
    }

   
   public function allocateMasterData($task, $targetCount)
    {
        if ($targetCount <= 0) {
            return ['total' => 0, 'breakdown' => []];
        }

        $remainingTarget = $targetCount;
        $breakdown = ['followups' => 0, 'wednesday_rotations' => 0, 'rollovers' => 0, 'leftovers' => 0, 'fresh' => 0];

        // =======================================================================
        // 🔥 FIX: GUARANTEED PROVIDER ALLOCATION (SABSE PEHLE CHALEGA)
        // =======================================================================
        // Agar admin ne explicitly kisi provider ko select kiya hai, toh system 
        // baaki rotation ko rok kar sabse pehle provider ki fresh leads dega.
        if (!empty($task->provider_id) && $task->provider_percent > 0) {
            $providerQuota = min($task->provider_percent, $remainingTarget);
            $providerCount = $this->allocateProviderCustomers($task, $providerQuota);
            
            $breakdown['fresh'] += $providerCount; // Ise fresh me jodein
            $remainingTarget -= $providerCount;
        }

        // Agar provider se hi pura target (jaise 137) bhar gaya, toh yahin se wapas!
        if ($remainingTarget <= 0) {
            return [
                'total' => $targetCount - $remainingTarget,
                'breakdown' => $breakdown
            ];
        }

        // 🧠 Task ka allocation mode database se aayega
        $allocationMode = $task->allocation_mode ?? 'mixed';

        // =======================================================================
        // 🚀 MODE 1: STRICTLY PRIORITY / FOLLOW-UPS
        // =======================================================================
        if ($allocationMode === 'priority_only') {
            $priorityCount = $this->allocatePriorityCustomers($task, $remainingTarget);
            $breakdown['followups'] = $priorityCount;
            $remainingTarget -= $priorityCount;

            $leftoverCount = $this->allocatePendingLeftovers($task, $remainingTarget);
            $breakdown['leftovers'] = $leftoverCount;
            $remainingTarget -= $leftoverCount;
            
            return [
                'total' => $targetCount - $remainingTarget,
                'breakdown' => $breakdown
            ];
        }

        // =======================================================================
        // 🌱 MODE 2: FRESH & ROLLOVERS
        // =======================================================================
        if ($allocationMode === 'fresh_only') {
            if (method_exists($this, 'allocateRolloverCustomers')) {
                $rolloverCount = $this->allocateRolloverCustomers($task, $remainingTarget);
                $breakdown['rollovers'] = $rolloverCount;
                $remainingTarget -= $rolloverCount;
            }

            $rotationCount = $this->allocateWednesdayRotations($task, $remainingTarget);
            $breakdown['wednesday_rotations'] = $rotationCount;
            $remainingTarget -= $rotationCount;

            $freshCount = $this->allocateFreshCustomers($task, $remainingTarget);
            $breakdown['fresh'] += $freshCount;
            $remainingTarget -= $freshCount;

            $leftoverCount = $this->allocatePendingLeftovers($task, $remainingTarget);
            $breakdown['leftovers'] = $leftoverCount;
            $remainingTarget -= $leftoverCount;

            return [
                'total' => $targetCount - $remainingTarget,
                'breakdown' => $breakdown
            ];
        }

        // =======================================================================
        // 🔀 MODE 3: MIXED MODE (Default / Purana Flow)
        // =======================================================================
        $priorityCount = $this->allocatePriorityCustomers($task, $remainingTarget);
        $breakdown['followups'] = $priorityCount;
        $remainingTarget -= $priorityCount;

        if (method_exists($this, 'allocateRolloverCustomers')) {
            $rolloverCount = $this->allocateRolloverCustomers($task, $remainingTarget);
            $breakdown['rollovers'] = $rolloverCount;
            $remainingTarget -= $rolloverCount;
        }

        $rotationCount = $this->allocateWednesdayRotations($task, $remainingTarget);
        $breakdown['wednesday_rotations'] = $rotationCount;
        $remainingTarget -= $rotationCount;

        $leftoverCount = $this->allocatePendingLeftovers($task, $remainingTarget);
        $breakdown['leftovers'] = $leftoverCount;
        $remainingTarget -= $leftoverCount;

        if ($remainingTarget > 0) {
            $freshCount = $this->allocateFreshCustomers($task, $remainingTarget);
            $breakdown['fresh'] += $freshCount;
            $remainingTarget -= $freshCount;
        }

        return [
            'total' => $targetCount - $remainingTarget,
            'breakdown' => $breakdown
        ];
    }
   public function allocateFreshCustomers($task, $targetCount)
    {
        if ($targetCount <= 0) return 0;
        $allocatedCount = 0;

        $assigneeRecord = $task->assignee_type::find($task->assignee_id);
        if (!$assigneeRecord) return 0;

        $memberId = $assigneeRecord->member_id ?? $task->assignee_id;
        $isEmployee = str_contains($task->assignee_type, 'Employee');

        $baseQuery = InterestedCustomer::whereIn('status', ['Pending', 'pending', 'Pending status', 'General', 'general'])
            ->whereNotIn('status', $this->blacklistStatuses)
            ->where(function ($q) {
                $q->where('status', 'not like', 'Permanent%')
                  ->orWhereNull('status');
            })
            ->where('is_assigned', 0); 

        $baseQuery->whereNotIn('id', function ($query) use ($task) {
            $query->select('customer_id')
                  ->from('telecaller_allocations')
                  ->where('assignee_id', $task->assignee_id);
        });

        if ($task->company_id) {
            $baseQuery->where(function($q) use ($task) {
                $q->where('company_id', $task->company_id)->orWhereNull('company_id');
            });
        }
        if ($task->branch_id) {
            $baseQuery->where(function($q) use ($task) {
                $q->where('branch_id', $task->branch_id)->orWhereNull('branch_id');
            });
        }

        if ($isEmployee) {
            $baseQuery->where(function ($q) {
                $q->where('is_member', 0)->orWhereNull('is_member');
            });
            
            // 🔥 STRICT DATA LOGIC FOR GENERAL LEADS 🔥
            if (isset($task->is_strict_my_data) && $task->is_strict_my_data == 1) {
                $baseQuery->where('assigned_telecaller', $memberId);
            } else {
                $baseQuery->where(function ($q) use ($memberId) {
                    $q->whereNull('assigned_telecaller')
                      ->orWhere('assigned_telecaller', 'ABDPL-A/0001')
                      ->orWhere('assigned_telecaller', '') 
                      ->orWhere('assigned_telecaller', $memberId);
                });
            }
        } else {
             $baseQuery->where('is_member', 1)->whereNull('called_by');
             if (isset($task->is_strict_my_data) && $task->is_strict_my_data == 1) {
                 $baseQuery->where('assigned_telecaller', $memberId);
             }
        }

        if (!empty($task->provider_id)) {
            $providerId = $task->provider_id;
            $baseQuery->where(function ($q) use ($providerId) {
                $q->where('provider_id', '!=', $providerId)
                  ->where('provider_name', '!=', $providerId)
                  ->orWhereNull('provider_id');
            });
        }

        $fallbackLeads = $baseQuery->orderBy('id', 'asc')
            ->limit($targetCount)
            ->get();
            
        $newlyAssignedIds = [];
        foreach ($fallbackLeads as $customer) {
            TelecallerAllocation::create([
                'task_id'         => $task->id,
                'phase_id'        => $task->phase_id,
                'customer_id'     => $customer->id,
                'assignee_type'   => $task->assignee_type,
                'assignee_id'     => $task->assignee_id,
                'call_status'     => 'Pending',
                'assigned_status' => 'Pending',
                'remark'          => '✨ [Fresh Lead] Picked from Master DB.',
                'is_rollover'     => 0, 
            ]);
            $newlyAssignedIds[] = $customer->id;
            $allocatedCount++;
        }

        if (!empty($newlyAssignedIds)) {
            $telecallerIdentifier = $memberId ?? $task->assignee_id;
            InterestedCustomer::whereIn('id', $newlyAssignedIds)
                ->update([
                    'is_assigned'         => 1, 
                    'assigned_telecaller' => $telecallerIdentifier,
                    'updated_at'          => now()
                ]);
        }

        return $allocatedCount;
    }
    public function allocateProviderCustomers($task, $targetCount)
    {
        if ($targetCount <= 0) return 0;
        $allocatedCount = 0;

        $assigneeRecord = $task->assignee_type::find($task->assignee_id);
        if (!$assigneeRecord) return 0;

        $memberId = $assigneeRecord->member_id ?? $task->assignee_id;
        $isEmployee = str_contains($task->assignee_type, 'Employee');
        $providerId = $task->provider_id;

        $providerQuery = InterestedCustomer::where(function($q) use ($providerId) {
            $q->where('provider_id', $providerId)
              ->orWhere('provider_name', $providerId);
            
            $names = InterestedCustomer::where('provider_id', $providerId)->pluck('provider_name')->unique()->filter();
            foreach($names as $name) { $q->orWhere('provider_name', $name); }
            
            $ids = InterestedCustomer::where('provider_name', $providerId)->pluck('provider_id')->unique()->filter();
            foreach($ids as $id) { $q->orWhere('provider_id', $id); }
        })
        ->whereIn('status', ['Pending', 'pending', 'Pending status', 'General', 'general'])
        ->whereNotIn('status', $this->blacklistStatuses)
        ->where(function ($q) {
            $q->where('status', 'not like', 'Permanent%')->orWhereNull('status');
        })
        ->where('is_assigned', 0)
        ->whereNotIn('id', function ($query) use ($task) {
            $query->select('customer_id')
                  ->from('telecaller_allocations')
                  ->where('assignee_id', $task->assignee_id);
        });

        if ($isEmployee) {
            $providerQuery->where(function ($q) {
                $q->where('is_member', 0)->orWhereNull('is_member');
            });
            // 🔥 STRICT DATA LOGIC FOR PROVIDER 🔥
            if (isset($task->is_strict_my_data) && $task->is_strict_my_data == 1) {
                $providerQuery->where('assigned_telecaller', $memberId);
            } else {
                $providerQuery->where(function ($q) use ($memberId) {
                    $q->whereNull('assigned_telecaller')
                      ->orWhere('assigned_telecaller', 'ABDPL-A/0001')
                      ->orWhere('assigned_telecaller', '') 
                      ->orWhere('assigned_telecaller', $memberId);
                });
            }
        } else {
             $providerQuery->where('is_member', 1)->whereNull('called_by');
             if (isset($task->is_strict_my_data) && $task->is_strict_my_data == 1) {
                 $providerQuery->where('assigned_telecaller', $memberId);
             }
        }

        $providerLeads = $providerQuery->orderBy('id', 'asc')
            ->limit($targetCount)
            ->get();
            
        $newlyAssignedIds = [];
        foreach ($providerLeads as $customer) {
            TelecallerAllocation::create([
                'task_id'         => $task->id,
                'phase_id'        => $task->phase_id,
                'customer_id'     => $customer->id,
                'assignee_type'   => $task->assignee_type,
                'assignee_id'     => $task->assignee_id,
                'call_status'     => 'Pending',
                'assigned_status' => 'Pending',
                'remark'          => '✨ [Provider Lead] Explicitly picked from Master DB.',
                'is_rollover'     => 0, 
            ]);
            $newlyAssignedIds[] = $customer->id;
            $allocatedCount++;
        }

        if (!empty($newlyAssignedIds)) {
            $telecallerIdentifier = $memberId ?? $task->assignee_id;
            InterestedCustomer::whereIn('id', $newlyAssignedIds)
                ->update([
                    'is_assigned'         => 1, 
                    'assigned_telecaller' => $telecallerIdentifier,
                    'updated_at'          => now()
                ]);
        }

        return $allocatedCount;
    }


    public function allocatePendingLeftovers($task, $targetCount)
    {
        if ($targetCount <= 0) return 0;
        $allocatedCount = 0;
        $today = now()->toDateString();
        $recentAllocations = TelecallerAllocation::with('customer')
            ->where('assignee_id', $task->assignee_id)
            ->where('assignee_type', $task->assignee_type)
            ->whereNull('called_at')
            ->where('task_id', '!=', $task->id)
            ->whereDate('created_at', '<', $today)
            ->orderBy('created_at', 'asc')
            ->get()->unique('customer_id');

        foreach ($recentAllocations as $alloc) {
            $customer = $alloc->customer;
            $shouldDeleteGhost = false;

            if (!$customer) {
                $shouldDeleteGhost = true;
            } else {
                if (in_array($customer->status, $this->blacklistStatuses) || str_starts_with(strtolower($customer->status), 'permanent')) {
                    $shouldDeleteGhost = true;
                } elseif (in_array($customer->status, $this->priorityStatuses)) {
                    $fDate = $customer->followup_date ? Carbon::parse($customer->followup_date)->toDateString() : null;
                    if ($fDate !== $today) {
                        $shouldDeleteGhost = true;
                    }
                } elseif (in_array($customer->status, $this->rolloverStatuses)) {
                    $shouldDeleteGhost = true;
                }
            }

            if ($shouldDeleteGhost) {
                TelecallerAllocation::where('id', $alloc->id)->delete();
                continue;
            }
            if ($allocatedCount >= $targetCount) break;

            $alreadyToday = TelecallerAllocation::where('customer_id', $customer->id)->whereDate('created_at', $today)->exists();
            if (!$alreadyToday) {
                TelecallerAllocation::create([
                    'task_id' => $task->id,
                    'phase_id' => $task->phase_id,
                    'customer_id' => $customer->id,
                    'assignee_type' => $task->assignee_type,
                    'assignee_id' => $task->assignee_id,
                    'call_status' => 'Pending',
                    'assigned_status' => $customer->status,
                    'remark' => '⚠️ [Pending Leftover] Purana data.' . $this->getCustomerRemarkHistory($customer->id),
                    'is_rollover' => 1,
                ]);
                $allocatedCount++;
            }
        }
        return $allocatedCount;
    }

    public function allocatePriorityCustomers($task, $targetCount)
    {
        if ($targetCount <= 0) return 0;
        $today = now()->toDateString();
        $assigneeRecord = $task->assignee_type::find($task->assignee_id);
        if (!$assigneeRecord) return 0;
        $telecallerId = $assigneeRecord->member_id ?? $task->assignee_id;

        $priorityCustomers = InterestedCustomer::where('assigned_telecaller', $telecallerId)
            ->whereIn('status', $this->priorityStatuses)->whereNotNull('followup_date')->whereDate('followup_date', $today)->get();

        $allocatedCount = 0;
        foreach ($priorityCustomers as $customer) {
            if ($allocatedCount >= $targetCount) break;
            $alreadyToday = TelecallerAllocation::where('customer_id', $customer->id)->whereDate('created_at', $today)->exists();
            if (!$alreadyToday) {
                TelecallerAllocation::create([
                    'task_id' => $task->id,
                    'phase_id' => $task->phase_id,
                    'customer_id' => $customer->id,
                    'assignee_type' => $task->assignee_type,
                    'assignee_id' => $task->assignee_id,
                    'call_status' => 'Pending',
                    'assigned_status' => $customer->status,
                    'remark' => "🔥 [Today FollowUp] Status: {$customer->status}" . $this->getCustomerRemarkHistory($customer->id),
                    'is_rollover' => 1,
                ]);
                $allocatedCount++;
            }
        }
        return $allocatedCount;
    }

    public function allocateWednesdayRotations($task, $targetCount)
    {
        if ($targetCount <= 0 || !now()->isWednesday()) {
            return 0;
        }
        $allocatedCount = 0;
        $today = now()->toDateString();
        $sevenDaysAgo = now()->subDays(7)->endOfDay();
        $assigneeRecord = $task->assignee_type::find($task->assignee_id);
        if (!$assigneeRecord) return 0;
        $memberId = $assigneeRecord->member_id ?? $task->assignee_id;

        $query = InterestedCustomer::whereIn('status', $this->rolloverStatuses)
            ->where('updated_at', '<=', $sevenDaysAgo)->where(function ($q) use ($memberId) {
                $q->where('assigned_telecaller', '!=', $memberId)->orWhereNull('assigned_telecaller');
            });
        $query->whereNotIn('id', function ($q) use ($task) {
            $q->select('customer_id')->from('telecaller_allocations')->where('assignee_id', $task->assignee_id);
        });
        if ($task->company_id) $query->where('company_id', $task->company_id);
        if ($task->branch_id) $query->where('branch_id', $task->branch_id);

        $eligibleCustomers = $query->limit($targetCount)->get();
        $newlyAssignedIds = [];
        foreach ($eligibleCustomers as $customer) {
            TelecallerAllocation::create([
                'task_id' => $task->id,
                'phase_id' => $task->phase_id,
                'customer_id' => $customer->id,
                'assignee_type' => $task->assignee_type,
                'assignee_id' => $task->assignee_id,
                'call_status' => 'Pending',
                'remark' => '🔄 [Wednesday Rotation] Re-assigned lead.' . $this->getCustomerRemarkHistory($customer->id),
                'assigned_status' => $customer->status,
                'is_rollover' => 1,
            ]);
            $newlyAssignedIds[] = $customer->id;
            $allocatedCount++;
        }
        if (!empty($newlyAssignedIds) && $memberId) {
            InterestedCustomer::whereIn('id', $newlyAssignedIds)->update(['is_assigned' => 1, 'assigned_telecaller' => $memberId, 'updated_at' => now()]);
        }
        if (!empty($newlyAssignedIds) && $memberId) {
            // 1. Assign karein aur rotation count badhayein
            InterestedCustomer::whereIn('id', $newlyAssignedIds)->update([
                'is_assigned' => 1, 
                'assigned_telecaller' => $memberId, 
                'updated_at' => now(),
                'rotation_count' => DB::raw('rotation_count + 1') // 🔥 Har rotation par count 1 badhega
            ]);

            // 2. 🔥 PERMANENT BLOCK LOGIC (Agar 4 rotation ho gaye hain)
            InterestedCustomer::whereIn('id', $newlyAssignedIds)
                ->where('rotation_count', '>=', 4)
                ->update([
                    'status' => 'Permanent Block',
                    'remark' => DB::raw("CONCAT(IFNULL(remark,''), '\n🚨 [System] Permanently blocked after 4 Wednesday rotations.')")
                ]);
        }
        return $allocatedCount;
    }

    public function checkUncalledLeftovers($assigneeId, $assigneeType)
    {
        $today = now()->toDateString();
        $leftovers = TelecallerAllocation::with('customer')->where('assignee_id', $assigneeId)->where('assignee_type', $assigneeType)
            ->whereNull('called_at')->whereDate('created_at', '<', $today)->whereNotIn('customer_id', function ($q) use ($today) {
                $q->select('customer_id')->from('telecaller_allocations')->whereDate('created_at', $today);
            })->get();
        foreach ($leftovers as $alloc) {
            $customer = $alloc->customer;
            if (!$customer) continue;
            if (in_array($customer->status, $this->blacklistStatuses) || str_starts_with(strtolower($customer->status), 'permanent')) continue;
            if (in_array($customer->status, $this->priorityStatuses)) {
                $fDate = $customer->followup_date ? Carbon::parse($customer->followup_date)->toDateString() : null;
                if ($fDate !== $today) continue;
            }
            return true;
        }
        return false;
    }

    public function allocateOverrideMemberLeads($task, $memberId, $status, $targetCount)
    {
        if ($targetCount <= 0 || !str_contains($task->assignee_type, 'Employee')) return 0;
        $allocatedCount = 0;

        $query = InterestedCustomer::where('is_member', 1)->where('assigned_telecaller', $memberId)->where('is_assigned', 0);
        if ($status !== 'all' && !empty($status)) {
            $query->where('status', $status);
        }

        $leads = $query->limit($targetCount)->get();
        $newlyAssignedIds = [];
        foreach ($leads as $customer) {
            TelecallerAllocation::create([
                'task_id' => $task->id,
                'phase_id' => $task->phase_id,
                'customer_id' => $customer->id,
                'assignee_type' => $task->assignee_type,
                'assignee_id' => $task->assignee_id,
                'call_status' => 'Pending',
                'assigned_status' => $customer->status,
                'remark' => "🚨 [Admin Override] Member ID {$memberId}. Status: {$customer->status} " . $this->getCustomerRemarkHistory($customer->id),
                'is_rollover' => 0,
            ]);
            $newlyAssignedIds[] = $customer->id;
            $allocatedCount++;
        }

        if ($allocatedCount > 0) {
            $assigneeRecord = $task->assignee_type::find($task->assignee_id);
            $employeeTelecallerId = $assigneeRecord->member_id ?? $task->assignee_id;
            InterestedCustomer::whereIn('id', $newlyAssignedIds)->update(['is_assigned' => 1, 'assigned_telecaller' => $employeeTelecallerId, 'is_member' => 0, 'updated_at' => now()]);
        }
        return $allocatedCount;
    }

 

    // =======================================================================
    // 🔥 REASSIGNMENT LOGIC: PURANE TELECALLER SE DATA CHHEEN KAR NAYE KO DENA
    // =======================================================================
    public function allocateReassignedData($task, $reassignData, $targetCount)
    {
        if ($targetCount <= 0 || empty($reassignData['telecaller']) || empty($reassignData['status'])) {
            return 0;
        }

        $allocatedCount = 0;

        // Purane telecaller ki details parse karna (format: Type_Id)
        $parts = explode('_', $reassignData['telecaller']);
        if (count($parts) != 2) return 0;
        
        $oldType = $parts[0];
        $oldId = $parts[1];

        if (!class_exists($oldType)) return 0;
        
        $oldTelecaller = $oldType::find($oldId);
        if (!$oldTelecaller) return 0;

        $oldName = $oldTelecaller->full_name ?? $oldTelecaller->member_name ?? 'Unknown';
        $oldMemberId = $oldTelecaller->member_id ?? $oldId;

        // Step 1: Purani allocations fetch karna based on filters
        $query = TelecallerAllocation::where('assignee_id', $oldId)
            ->where('assignee_type', $oldType)
            ->where('call_status', $reassignData['status']);

        if (!empty($reassignData['start_date']) && !empty($reassignData['end_date'])) {
            $query->whereBetween('created_at', [
                $reassignData['start_date'] . ' 00:00:00',
                $reassignData['end_date'] . ' 23:59:59'
            ]);
        } elseif (!empty($reassignData['month'])) {
            $monthParts = explode('-', $reassignData['month']);
            if (count($monthParts) == 2) {
                $query->whereYear('created_at', $monthParts[0])->whereMonth('created_at', $monthParts[1]);
            }
        }

        // Unke unique customer IDs nikalna
        $customerIds = $query->distinct()->pluck('customer_id')->toArray();
        if (empty($customerIds)) return 0;

        // Step 2: Sirf wahi customers uthana jo uske paas hain YA reset/unlock ho chuke hain
        $customersToReassign = InterestedCustomer::whereIn('id', $customerIds)
            ->where(function($q) use ($oldMemberId) {
                $q->where('assigned_telecaller', $oldMemberId)
                  ->orWhere('is_assigned', 0); // 🟢 Reset kiye hue leads bhi yahan mil jayenge
            })
            ->limit($targetCount)
            ->get();

        // Naye telecaller ki ID nikalna
        $newAssigneeRecord = $task->assignee_type::find($task->assignee_id);
        $newMemberId = $newAssigneeRecord->member_id ?? $task->assignee_id;
        
        $newlyAssignedIds = [];

        foreach ($customersToReassign as $customer) {
            // Purani history maintain karna
            $history = $this->getCustomerRemarkHistory($customer->id);
            
            TelecallerAllocation::create([
                'task_id'         => $task->id,
                'phase_id'        => $task->phase_id,
                'customer_id'     => $customer->id,
                'assignee_type'   => $task->assignee_type,
                'assignee_id'     => $task->assignee_id,
                'call_status'     => 'Pending',
                'assigned_status' => $customer->status,
                'remark'          => "🔄 [Reassigned] Taken from {$oldName} (Prev: {$reassignData['status']})." . $history,
                'is_rollover'     => 1, // Isey rollover me treat karenge kyunki ye purana data hai
            ]);
            
            $newlyAssignedIds[] = $customer->id;
            $allocatedCount++;
        }

        // Step 3: Godown (Master Table) me customer ko Naye Telecaller ke naam pe lock karna
        if (!empty($newlyAssignedIds)) {
            InterestedCustomer::whereIn('id', $newlyAssignedIds)->update([
                'assigned_telecaller' => $newMemberId,
                'updated_at'          => now()
            ]);
        }

        return $allocatedCount;
    }

    // =======================================================================
    // 🔥 ADVANCED REASSIGNMENT ENGINE: PROVIDERS FIRST -> STRICT PRIORITY FALLBACK
    // =======================================================================
    public function allocateAdvancedReassignedData($task, $advData, $targetCount)
    {
        if ($targetCount <= 0 || empty($advData['telecaller'])) {
            return 0;
        }

        $parts = explode('_', $advData['telecaller']);
        if (count($parts) != 2) return 0;
        
        $oldType = $parts[0];
        $oldId = $parts[1];

        if (!class_exists($oldType)) return 0;
        
        $oldTelecaller = $oldType::find($oldId);
        if (!$oldTelecaller) return 0;

        $oldName = $oldTelecaller->full_name ?? $oldTelecaller->member_name ?? 'Unknown';
        $oldMemberId = $oldTelecaller->member_id ?? $oldId;

        // Step 1: Us date range ke sabhi allocations nikalna
        $allocQuery = TelecallerAllocation::where('assignee_id', $oldId)
            ->where('assignee_type', $oldType);

        if (!empty($advData['start_date']) && !empty($advData['end_date'])) {
            $allocQuery->whereBetween('created_at', [
                $advData['start_date'] . ' 00:00:00',
                $advData['end_date'] . ' 23:59:59'
            ]);
        } elseif (!empty($advData['month'])) {
            $monthParts = explode('-', $advData['month']);
            if (count($monthParts) == 2) {
                $allocQuery->whereYear('created_at', $monthParts[0])->whereMonth('created_at', $monthParts[1]);
            }
        }

        $baseCustomerIds = $allocQuery->distinct()->pluck('customer_id')->toArray();
        if (empty($baseCustomerIds)) return 0;

        $remainingTarget = $targetCount;
        $pickedCustomerIds = [];
        $customersToReassign = collect();

        // 🧠 REUSABLE HELPER: Data nikalne aur array me dalne ka chhota engine
        $fetchAndAppend = function($statusArray, $isProviderOnly = false) use (&$remainingTarget, &$pickedCustomerIds, &$customersToReassign, $baseCustomerIds, $oldMemberId, $advData) {
            if ($remainingTarget <= 0) return;

            $query = InterestedCustomer::whereIn('id', $baseCustomerIds)
                ->whereNotIn('id', $pickedCustomerIds) // Jo uth gaye unhe chhod do
                ->where(function($q) use ($oldMemberId) {
                    $q->where('assigned_telecaller', $oldMemberId)
                      ->orWhere('is_assigned', 0); // Sirf wahi jo available hain ya usi purane bande par lock hain
                });

            if ($isProviderOnly && !empty($advData['providers'])) {
                $query->whereIn('provider_name', $advData['providers']);
            } elseif (!$isProviderOnly && !empty($statusArray)) {
                $query->whereIn('status', $statusArray);
            }

            // Target ke hisaab se hi leads bahar aayengi
            $results = $query->limit($remainingTarget)->get();

            foreach ($results as $cust) {
                $customersToReassign->push($cust);
                $pickedCustomerIds[] = $cust->id;
                $remainingTarget--;
            }
        };

        // ==========================================
        // 🚀 PHASE 1: PREFERRED PROVIDERS FIRST
        // ==========================================
        if (!empty($advData['providers'])) {
            $fetchAndAppend([], true);
        }

        // ==========================================
        // 🚀 PHASE 2: STRICT PRIORITY FALLBACK QUEUE
        // ==========================================
        // Agar provider ka data Target se kam pad gaya, toh is sequence me list filter hogi
        if ($remainingTarget > 0) {
            $priorityQueue = [
                ['Pending', 'pending', 'Pending status', 'General', 'general', ''], // 1. Pending Leftovers
                ['Not Answering Call'],                                             // 2. Not Answering
                ['Busy'],                                                           // 3. Busy
                ['Switch Off', 'Switched Off'],                                     // 4. Switch Off
                ['Incoming Call Not Available'],                                    // 5. Incoming Call Not Available
                ['Not Interested Call', 'Not Interested']                           // 6. Not Interested Call
            ];

            foreach ($priorityQueue as $statuses) {
                if ($remainingTarget <= 0) break;
                $fetchAndAppend($statuses, false);
            }
        }

        // ==========================================
        // 🚀 PHASE 3: EXECUTE ALLOCATION
        // ==========================================
        $allocatedCount = 0;
        $newAssigneeRecord = $task->assignee_type::find($task->assignee_id);
        $newMemberId = $newAssigneeRecord->member_id ?? $task->assignee_id;
        $newlyAssignedIds = [];

        foreach ($customersToReassign as $customer) {
            $history = $this->getCustomerRemarkHistory($customer->id);
            
            TelecallerAllocation::create([
                'task_id'         => $task->id,
                'phase_id'        => $task->phase_id,
                'customer_id'     => $customer->id,
                'assignee_type'   => $task->assignee_type,
                'assignee_id'     => $task->assignee_id,
                'call_status'     => 'Pending',
                'assigned_status' => $customer->status,
                'remark'          => "🔄 [Adv Reassign] Extracted from {$oldName} (Status: {$customer->status})." . $history,
                'is_rollover'     => 1, 
            ]);
            
            $newlyAssignedIds[] = $customer->id;
            $allocatedCount++;
        }

        // Update Master Table
        if (!empty($newlyAssignedIds)) {
            InterestedCustomer::whereIn('id', $newlyAssignedIds)->update([
                'is_assigned'         => 1,
                'assigned_telecaller' => $newMemberId,
                'updated_at'          => now()
            ]);
        }

        return $allocatedCount;
    }

    // =======================================================================
    // 🔥 ASSIGN SPECIFIC CUSTOMERS (Manual Selection from UI)
    // =======================================================================
    public function assignSpecificCustomers($task, $customerIds)
    {
        if (empty($customerIds)) return 0;
        
        $allocatedCount = 0;
        $newAssigneeRecord = $task->assignee_type::find($task->assignee_id);
        $newMemberId = $newAssigneeRecord->member_id ?? $task->assignee_id;
        $newlyAssignedIds = [];

        $customersToAssign = InterestedCustomer::whereIn('id', $customerIds)->get();

        foreach ($customersToAssign as $customer) {
            
            // Duplicate check: Ek hi din me same customer dobara assign na ho
            $alreadyToday = TelecallerAllocation::where('customer_id', $customer->id)
                ->whereDate('created_at', now()->toDateString())
                ->exists();

            if (!$alreadyToday) {
                // Purani history uthana
                $history = $this->getCustomerRemarkHistory($customer->id);

                TelecallerAllocation::create([
                    'task_id'         => $task->id,
                    'phase_id'        => $task->phase_id,
                    'customer_id'     => $customer->id,
                    'assignee_type'   => $task->assignee_type,
                    'assignee_id'     => $task->assignee_id,
                    'call_status'     => 'Pending',
                    'assigned_status' => $customer->status,
                    'remark'          => "🎯 [Specific Selection] Explicitly assigned by Admin." . $history,
                    'is_rollover'     => 0, 
                ]);
                
                $newlyAssignedIds[] = $customer->id;
                $allocatedCount++;
            }
        }

        // Master table me data ko naye employee ke naam par lock karna
        if (!empty($newlyAssignedIds)) {
            InterestedCustomer::whereIn('id', $newlyAssignedIds)->update([
                'is_assigned'         => 1,
                'assigned_telecaller' => $newMemberId,
                'updated_at'          => now()
            ]);
        }

        return $allocatedCount;
    }


}
