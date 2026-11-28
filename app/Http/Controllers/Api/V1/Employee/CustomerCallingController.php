<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\CustomerCalling;
use App\Models\Company;
use App\Models\Branch;
use App\Services\MediaConverterService;
use Illuminate\Support\Facades\DB;

class CustomerCallingController extends Controller
{
    protected $mediaConverter;

    public function __construct(MediaConverterService $mediaConverter)
    {
        $this->mediaConverter = $mediaConverter;
    }

    public function getFilterDependencies(Request $request)
    {
        $context = $this->getGlobalContext();
        $isGlobal = $context->is_god || $context->company_id == 1 || is_null($context->branch_id);

        $companies = Company::where('status', 'active')->get();
        
        $branchesQuery = Branch::where('branch_status', 'active');
        if (!$isGlobal) {
            $branchesQuery->where('company_id', $context->company_id)
                          ->where('id', $context->branch_id);
        }
        $branches = $branchesQuery->get();

        $isAdmin = $context->is_god || $context->is_director || in_array(strtolower($context->role_level ?? ''), ['ceo', 'admin']);

        return response()->json([
            'status' => 'success',
            'is_locked' => !$isGlobal,
            'is_admin' => $isAdmin,
            'locked_company_id' => $isGlobal ? null : $context->company_id,
            'locked_branch_id' => $isGlobal ? null : $context->branch_id,
            'companies' => $companies,
            'branches' => $branches
        ]);
    }

    public function getAssignedQueue(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();
        
        $employeeIdsToSearch = [$user->id, $context->profile_id];
        $isAdmin = $context->is_god || $context->is_director || in_array(strtolower($context->role_level ?? ''), ['ceo', 'admin']);

        $callQuery = CustomerCalling::with([
            'customer.bookings.emiPlan', 
            'customer.bookings.bookingEmis', 
            'customer.bookings.project', 
            'customer.bookings.phase', 
            'employee'
        ]);

        if (!$isAdmin) {
            $callQuery->whereIn('employee_id', $employeeIdsToSearch);
        } elseif ($request->filled('telecaller_id')) {
            $callQuery->where('employee_id', $request->telecaller_id);
        }

        if ($request->filled('call_status')) {
            if ($request->call_status !== 'All' && $request->call_status !== 'Any Status') {
                $callQuery->where('call_status', $request->call_status);
            }
        } else {
            $callQuery->whereIn('call_status', ['Pending', 'Follow Up']);
        }

        if ($request->filled('created_at')) $callQuery->whereDate('created_at', $request->created_at);
        if ($request->filled('called_at')) $callQuery->whereDate('called_at', $request->called_at);
        if ($request->filled('follow_up_date')) $callQuery->whereDate('next_followup_date', $request->follow_up_date);

        if ($request->filled('company_id') || $request->filled('branch_id') || $request->filled('project_id') || $request->filled('phase_id')) {
            $callQuery->whereHas('customer.bookings', function($q) use ($request) {
                if ($request->filled('company_id')) $q->where('company_id', $request->company_id);
                if ($request->filled('branch_id')) {
                    if (in_array($request->branch_id, ['HO', 'HO_ALL', 'null'])) $q->whereNull('branch_id');
                    else $q->where('branch_id', $request->branch_id);
                }
                if ($request->filled('project_id')) $q->where('project_id', $request->project_id);
                if ($request->filled('phase_id')) $q->where('phase_id', $request->phase_id);
            });
        }

        $customerCallings = $callQuery->orderBy('id', 'desc')->get();

        $customers = collect();
        $processedCustomerIds = [];
        $employeeSummary = []; 

        $currMonth = date('m');
        $currYear = date('Y');

        $nextMonthDate = \Carbon\Carbon::now()->addMonth();
        $nextMonth = $nextMonthDate->format('m');
        $nextYear = $nextMonthDate->format('Y');

        foreach ($customerCallings as $call) {
            if (!in_array($call->customer_id, $processedCustomerIds)) {
                $customer = $call->customer;
                
                if ($customer) {
                    $totalPaid = 0; $totalLeft = 0;
                    $emiThisMonth = 0; $emiPaidThisMonth = 0; $emiLeftThisMonth = 0;
                    $emiNextMonth = 0; 
                    $totalEmis = 0; $paidEmis = 0; $leftEmis = 0;
                    
                    $allBookings = []; 

                    foreach($customer->bookings as $booking) {
                        
                        $bookingEmisList = []; 
                        $statusStr = strtolower($booking->status ?? 'pending');
                        // 🔥 NAYA LOGIC: Check if booking is confirmed
                        $isConfirmed = in_array($statusStr, ['confirm', 'confirmed']);

                        foreach($booking->bookingEmis as $emi) {
                            $eDate = $emi->emi_date ? \Carbon\Carbon::parse($emi->emi_date) : null;
                            
                            // 🔥 DASHBOARD CALCULATIONS (Only if Confirmed) 🔥
                            if ($isConfirmed) {
                                $totalPaid += $emi->amount_paid;
                                $totalLeft += $emi->amount_left;
                                $totalEmis++;

                                if (in_array(strtolower($emi->status), ['paid', 'success'])) {
                                    $paidEmis++;
                                } else {
                                    $leftEmis++;
                                }

                                if ($eDate) {
                                    if ($eDate->format('m') == $currMonth && $eDate->format('Y') == $currYear) {
                                        $emiThisMonth += ($emi->amount_paid + $emi->amount_left);
                                        $emiPaidThisMonth += $emi->amount_paid;
                                        $emiLeftThisMonth += $emi->amount_left;
                                    }
                                    if ($eDate->format('m') == $nextMonth && $eDate->format('Y') == $nextYear) {
                                        $emiNextMonth += ($emi->amount_paid + $emi->amount_left);
                                    }
                                }
                            }

                            // 🔥 MODAL LIST CALCULATIONS (Always added to array for history) 🔥
                            $bookingEmisList[] = [
                                'date' => $eDate ? $eDate->format('d/m/Y') : 'N/A',
                                'amount_paid' => $emi->amount_paid,
                                'amount_left' => $emi->amount_left,
                                'status' => $emi->status ?? 'Pending'
                            ];
                        }

                        // 🔥 MODAL BOOKING ROW (Always added for history) 🔥
                        $projName = $booking->project ? ($booking->project->project_name ?? $booking->project->name) : 'N/A';
                        $phaseName = $booking->phase ? ($booking->phase->phase_name ?? $booking->phase->name) : 'N/A';
                        $bDate = $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y') : \Carbon\Carbon::parse($booking->created_at)->format('d/m/Y');
                        
                        $allBookings[] = [
                            'booking_id' => $booking->booking_id ?? $booking->id,
                            'passbook_no' => $booking->passbook_no,
                            'date' => $bDate,
                            'project' => $projName,
                            'phase' => $phaseName,
                            'status' => $booking->status ?? 'Pending',
                            'emi_count' => count($bookingEmisList),
                            'emi_list' => $bookingEmisList 
                        ];
                    }
                    
                    $customer->financials = [
                        'total_paid' => $totalPaid,
                        'total_left' => $totalLeft,
                        'emi_this_month' => $emiThisMonth,
                        'emi_paid_this_month' => $emiPaidThisMonth,
                        'emi_left_this_month' => $emiLeftThisMonth,
                        'emi_next_month' => $emiNextMonth,
                        'total_emis' => $totalEmis,
                        'paid_emis' => $paidEmis,
                        'left_emis' => $leftEmis,
                        'all_bookings' => $allBookings 
                    ];
                    
                    $call->unsetRelation('customer'); 
                    $customer->latest_call = $call; 
                    $customers->push($customer);
                    $processedCustomerIds[] = $call->customer_id;

                    $empName = $call->employee ? ($call->employee->full_name ?? $call->employee->name) : 'Unknown Telecaller';
                    if (!isset($employeeSummary[$empName])) { $employeeSummary[$empName] = ['total' => 0, 'breakdown' => []]; }
                    $employeeSummary[$empName]['total']++;
                    $status = $call->call_status ?? 'Pending';
                    if (!isset($employeeSummary[$empName]['breakdown'][$status])) { $employeeSummary[$empName]['breakdown'][$status] = 0; }
                    $employeeSummary[$empName]['breakdown'][$status]++;
                }
            }
        }

        return response()->json([
            'status' => 'success', 
            'data' => $customers,
            'employee_summary' => $employeeSummary 
        ]);
    }

   // ========================================================
    // 3. Submit Call Log, Smart Escalation & Payment Dates
    // ========================================================
    public function submitCallLog(Request $request)
    {
        // 1. Strict Validation
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'call_status' => 'required|string',
            'followup_status' => 'nullable|string',
            'payment_commitment_date' => 'nullable|date',
            'remarks' => 'required|string',
        ]);

        $context = $this->getGlobalContext();
        $user = auth()->user();
        
        DB::beginTransaction();
        try {
            // --- FILE UPLOAD LOGIC ---
            $finalProofs = [];
            if ($request->has('retained_proofs')) {
                $retained = json_decode($request->retained_proofs, true);
                if (is_array($retained)) {
                    $finalProofs = $retained;
                }
            }

            if ($request->hasFile('proof_files')) {
                foreach ($request->file('proof_files') as $file) {
                    $mediaRecord = $this->mediaConverter->uploadAndConvert($file);
                    if ($mediaRecord) {
                        $finalProofs[] = $mediaRecord->file_path;
                    } else {
                        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path('uploads/call_proofs'), $filename);
                        $finalProofs[] = 'uploads/call_proofs/' . $filename;
                    }
                }
            }
            $proofPathToSave = count($finalProofs) > 0 ? json_encode($finalProofs) : null;

            // --- FIND LATEST CALL HISTORY ---
            $searchIds = [$user->id, $context->profile_id];
            $currentDate = date('Y-m-d');

            $latestCall = CustomerCalling::where('customer_id', $request->customer_id)
                ->whereIn('employee_id', $searchIds)
                ->orderBy('id', 'desc')
                ->first();

            // 🔥 SUPERVISOR ESCALATION & COUNTER LOGIC 🔥
            $noAnswerCount = 0;
            $isEscalated = false;

            if ($latestCall && $latestCall->call_status !== 'Pending') {
                $noAnswerCount = $latestCall->no_answer_count ?? 0;
            }

            // Client Rule: 3 consecutive No Answer
            if ($request->call_status === 'No Answer') {
                $noAnswerCount++;
            } elseif ($request->call_status === 'Connected Call') {
                $noAnswerCount = 0; // Agar call connect ho gayi to counter wapas zero
            }

            // Agar 3 baar lagatar No Answer aaye to Supervisor ke liye flag TRUE ho jayega
            if ($noAnswerCount >= 3) {
                $isEscalated = true;
            }

            // --- PREPARE DATA ---
            $callData = [
                'call_status' => $request->call_status,
                'followup_status' => $request->followup_status,
                'payment_commitment_date' => $request->payment_commitment_date,
                'no_answer_count' => $noAnswerCount,
                'is_escalated' => $isEscalated,
                'remarks' => $request->remarks,
                'next_followup_date' => $request->next_followup_date,
                'call_duration' => $request->call_duration,
                'call_time' => $request->call_time ?? date('H:i:s'),
                'called_at' => $currentDate,
                'proof_file_path' => $proofPathToSave,
            ];

            // Update or Create
            if ($latestCall && ($latestCall->call_status === 'Pending' || $latestCall->called_at === $currentDate)) {
                $latestCall->update($callData);
            } else {
                $callData['customer_id'] = $request->customer_id;
                $callData['employee_id'] = $user->id;
                CustomerCalling::create($callData);
            }

            DB::commit();

            // Frontend ko response bhejte waqt Alert bhejna agar limit cross hui ho
            $msg = 'Interaction logged successfully.';
            if ($isEscalated) {
                $msg .= ' ⚠️ ALERT: 3 consecutive No-Answers detected. Supervisor has been notified!';
            }

            return response()->json(['status' => 'success', 'message' => $msg, 'is_escalated' => $isEscalated]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function printReport(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user() ?? auth('sanctum')->user();
        $isAdmin = false;
        
        if ($context) {
            $isAdmin = $context->is_god || $context->is_director || in_array(strtolower($context->role_level ?? ''), ['ceo', 'admin', 'developer']);
        } elseif ($user) {
            $isAdmin = (class_basename($user) === 'Admin' || class_basename($user) === 'User' || $user->role === 'developer' || $user->role === 'admin');
        }

        $empForHeader = null;
        if ($request->filled('telecaller_id')) {
            $empForHeader = \App\Models\Employee::with(['company', 'branch', 'department'])->find($request->telecaller_id);
        } else {
            if (class_basename($user) === 'Employee') {
                $empForHeader = \App\Models\Employee::with(['company', 'branch', 'department'])->find($user->id);
            }
        }

        $company = $empForHeader ? $empForHeader->company : \App\Models\Company::first();
        $branch = $empForHeader ? $empForHeader->branch : null;

        $callQuery = CustomerCalling::with(['customer', 'employee']);

        if ($request->filled('telecaller_id')) {
            $callQuery->where('employee_id', $request->telecaller_id);
        }
        
        if ($request->filled('call_status') && $request->call_status !== 'Any Status' && $request->call_status !== 'All') {
            $callQuery->where('call_status', $request->call_status);
        }
        
        if ($request->filled('created_at')) $callQuery->whereDate('created_at', $request->created_at);
        if ($request->filled('called_at')) $callQuery->whereDate('called_at', $request->called_at);
        if ($request->filled('follow_up_date')) $callQuery->whereDate('next_followup_date', $request->follow_up_date);

        if ($request->filled('company_id') || $request->filled('branch_id') || $request->filled('project_id') || $request->filled('phase_id')) {
            $callQuery->whereHas('customer.bookings', function($q) use ($request) {
                if ($request->filled('company_id')) $q->where('company_id', $request->company_id);
                if ($request->filled('branch_id')) {
                    if (in_array($request->branch_id, ['HO', 'HO_ALL', 'null'])) $q->whereNull('branch_id');
                    else $q->where('branch_id', $request->branch_id);
                }
                if ($request->filled('project_id')) $q->where('project_id', $request->project_id);
                if ($request->filled('phase_id')) $q->where('phase_id', $request->phase_id);
            });
        }

        $calls = $callQuery->orderBy('called_at', 'desc')->get();

        return view('employee.print_customer_calling_report', compact('calls', 'request', 'company', 'branch', 'empForHeader'));
    }


    // ========================================================
    // 5. MANAGEMENT & SUPERVISOR DASHBOARD (Step 4)
    // ========================================================
    public function getSupervisorDashboard(Request $request)
    {
        $context = $this->getGlobalContext();
        
        // Security check: Sirf Admin, CEO ya Director isko dekh sake
        $isAdmin = $context->is_god || $context->is_director || in_array(strtolower($context->role_level ?? ''), ['ceo', 'admin']);
        if (!$isAdmin) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access. Management only.'], 403);
        }

        // 1. 🚨 ESCALATED CALLS (3 Consecutive No-Answers)
        $escalatedCalls = CustomerCalling::with(['customer', 'employee'])
            ->where('is_escalated', true)
            ->where('call_status', 'No Answer') // Current status should still be No Answer
            ->orderBy('called_at', 'desc')
            ->get()
            ->unique('customer_id') // Ek customer ek hi baar dikhe
            ->values();

        // 2. 🏛️ REGISTRY & DOCUMENTS PENDING
        $registryPending = CustomerCalling::with(['customer', 'employee'])
            ->whereIn('followup_status', [
                'Registry Requested', 
                'Registry Scheduled', 
                'Documents Pending',
                'Allotment Letter Pending',
                'Agreement for Sale Pending'
            ])
            ->orderBy('called_at', 'desc')
            ->get()
            ->unique('customer_id')
            ->values();

        // 3. ⚠️ CANCELLATION & REFUNDS (Approval Workflow)
        $approvalsPending = CustomerCalling::with(['customer', 'employee'])
            ->whereIn('followup_status', [
                'Cancellation Requested', 
                'Refund Under Process',
                'Customer Complaint',
                'Payment Dispute',
                'Legal Notice Issued',
                'Case Under Legal Review'
            ])
            ->orderBy('called_at', 'desc')
            ->get()
            ->unique('customer_id')
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'escalated' => $escalatedCalls,
                'registry' => $registryPending,
                'approvals' => $approvalsPending
            ]
        ]);
    }



}