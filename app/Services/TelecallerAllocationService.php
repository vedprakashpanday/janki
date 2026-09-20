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
        $breakdown = ['followups' => 0, 'wednesday_rotations' => 0, 'leftovers' => 0, 'fresh' => 0];

        // 1. Follow-ups
        $priorityCount = $this->allocatePriorityCustomers($task, $remainingTarget);
        $breakdown['followups'] = $priorityCount;
        $remainingTarget -= $priorityCount;

        // 2. Wednesday Rotation
        $rotationCount = $this->allocateWednesdayRotations($task, $remainingTarget);
        $breakdown['wednesday_rotations'] = $rotationCount;
        $remainingTarget -= $rotationCount;

        // 3. Pending Leftovers
        $leftoverCount = $this->allocatePendingLeftovers($task, $remainingTarget);
        $breakdown['leftovers'] = $leftoverCount;
        $remainingTarget -= $leftoverCount;

        // 4. FRESH DATA (🔥 FIX: Yahan se "Leftover Penalty" hata di gayi hai)
        // Ab chahe leftover ho ya na ho, bacha hua target fresh leads se poora hoga!
        if ($remainingTarget > 0) {
            $freshCount = $this->allocateFreshCustomers($task, $remainingTarget);
            $breakdown['fresh'] = $freshCount;
        }

        return [
            'total' => $priorityCount + $rotationCount + $leftoverCount + ($breakdown['fresh'] ?? 0),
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

        $freshCustomers = collect();
        $remainingFreshTarget = $targetCount;

        // =========================================================================
        // 🔥 1. EXACT PROVIDER COUNT ALLOCATION 
        // =========================================================================
        if (!empty($task->provider_id)) {
            $providerId = $task->provider_id;
            $providerQuota = $task->provider_percent ? (int) $task->provider_percent : $remainingFreshTarget;
            $providerQuota = min($providerQuota, $remainingFreshTarget);

            if ($providerQuota > 0) {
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
                }

                $providerLeads = $providerQuery->orderBy('id', 'asc')
                    ->limit($providerQuota)
                    ->get();
                
                $freshCustomers = $freshCustomers->merge($providerLeads);
                $remainingFreshTarget -= $providerLeads->count();
            }
        }

        // =========================================================================
        // 🔥 2. GENERAL FALLBACK ALLOCATION (Fresh Normal Leads)
        // =========================================================================
        if ($remainingFreshTarget > 0) {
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

            // 🔥 FIX: Global leads (jisme company/branch NAHI daali ho) unhe bhi fetch karega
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
                })->where(function ($q) use ($memberId) {
                    $q->whereNull('assigned_telecaller')
                      ->orWhere('assigned_telecaller', 'ABDPL-A/0001')
                      ->orWhere('assigned_telecaller', '') // Empty string fix
                      ->orWhere('assigned_telecaller', $memberId);
                });
            } else {
                $baseQuery->where('is_member', 1)
                          ->where('assigned_telecaller', $memberId)
                          ->whereNull('called_by');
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
                ->limit($remainingFreshTarget)
                ->get();
                
            $freshCustomers = $freshCustomers->merge($fallbackLeads);
        }

        // =========================================================================
        // 3. ALLOCATION CREATION & MASTER TABLE LOCK
        // =========================================================================
        $newlyAssignedIds = [];
        foreach ($freshCustomers as $customer) {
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
}
