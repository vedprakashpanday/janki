<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ReceiptVoucher;
use Carbon\Carbon;
use App\Mail\CashPaymentOtpMail;
use Illuminate\Support\Facades\Mail;

class PaymentApiController extends Controller
{
    // ==========================================
    // 1. DATATABLES & MOBILE CARDS (DIRECTORY)
    // ==========================================
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = \App\Models\ReceiptVoucher::with(['company', 'branch', 'booking.customer', 'booking.phase']);

        // 🛡️ STRICT SCOPING: Admin sees all. Employee sees ONLY their authorized receipts.
        if (!$context->is_god) {
            $query->where('auth_signatory_id', $context->profile_id);
        }

        // 📅 DAILY vs DIRECTORY FILTER
        if ($request->view_type === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        // Only fetch non-deleted unless specified
        $query->whereNull('deleted_at');

        $totalData = $query->count();

        // 🔍 SEARCH
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function($q) use ($search) {
                $q->where('receipt_no', 'LIKE', "%{$search}%")
                  ->orWhere('passbook_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('booking.customer', function($cq) use ($search) {
                      $cq->where('customer_name', 'LIKE', "%{$search}%")
                         ->orWhere('customer_id', 'LIKE', "%{$search}%");
                  });
            });
        }
        $totalFiltered = $query->count();

        // 📱 MOBILE LOAD MORE LOGIC (Fetch 11, show 10)
        if ($request->is_mobile == 'true') {
            $page = $request->input('page', 1);
            $limit = 10;
            $offset = ($page - 1) * $limit;
            // Fetch limit + 1 to check if more data exists
            $data = $query->orderBy('id', 'desc')->offset($offset)->limit($limit + 1)->get();
            
            $hasMore = $data->count() > $limit;
            if ($hasMore) {
                $data->pop(); // Remove the 11th record before sending
            }
            return response()->json(['status' => 'success', 'data' => $data, 'has_more' => $hasMore]);
        }

        // 💻 DESKTOP DATATABLES LOGIC
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }
        $data = $query->orderBy('id', 'desc')->get();

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $data
        ]);
    }
    // ==========================================
    // 2. MAKER-CHECKER & ACTIONS
    // ==========================================
    public function approve($id)
    {
        $voucher = ReceiptVoucher::findOrFail($id);
        $voucher->update(['status' => 'active']);
        return response()->json(['status' => 'success', 'message' => 'Receipt Approved!']);
    }

    public function reject($id)
    {
        $voucher = ReceiptVoucher::findOrFail($id);
        $voucher->update(['status' => 'inactive']);
        return response()->json(['status' => 'success', 'message' => 'Receipt Rejected!']);
    }

    public function cancelReceipt($id)
    {
        $context = $this->getGlobalContext();
        $voucher = \App\Models\ReceiptVoucher::findOrFail($id);

        if (!$context->is_god && $voucher->auth_signatory_id !== $context->profile_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        $voucher->update(['status' => 'cancelled']);
        return response()->json(['status' => 'success', 'message' => 'Receipt Cancelled Successfully!']);
    }

    public function destroy($id)
    {
        $voucher = ReceiptVoucher::findOrFail($id);
        $voucher->delete(); // Soft Delete
        return response()->json(['status' => 'success', 'message' => 'Receipt moved to trash.']);
    }

    public function restore($id)
    {
        $voucher = ReceiptVoucher::onlyTrashed()->findOrFail($id);
        $voucher->restore();
        return response()->json(['status' => 'success', 'message' => 'Receipt Restored!']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        ReceiptVoucher::whereIn('id', $request->ids)->delete();
        return response()->json(['status' => 'success', 'message' => 'Selected receipts deleted!']);
    }

public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $request->validate([
            'company_id' => 'required',
            'booking_id' => 'required',
            'amount' => 'required|numeric|min:1',
            'receipt_date' => 'required|date',
            'payment_mode' => 'required|string',
        ]);

        $userPerms = method_exists(auth()->user(), 'getAllPermissions') ? auth()->user()->getAllPermissions()->pluck('name')->toArray() : [];
        $hasDirect = $context->is_god || in_array('recp_add_direct', $userPerms);
        $status = $hasDirect ? 'active' : 'pending';

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = \App\Models\Booking::findOrFail($request->booking_id);
            $effectiveAmount = $request->amount;
            $authSignatory = $request->auth_signatory_id ?? (auth()->user()->member_id ?? auth()->user()->id);

            $passbookNo = $booking->passbook_no;

           if (empty($passbookNo) && !empty($request->passbook_no)) {
                $exists = \Illuminate\Support\Facades\DB::table('bookings')->where('company_id', $booking->company_id)->where('passbook_no', $request->passbook_no)->exists();
                if($exists) return response()->json(['status' => 'error', 'message' => 'This Passbook No is already taken.']);
                $passbookNo = $request->passbook_no;
                $booking->update(['passbook_no' => $passbookNo]);
                
                // Customer ID Update Logic (-REG to -Passbook)
                $customer = \App\Models\Customer::find($booking->customer_id);
                if ($customer && str_contains($customer->customer_id, '-REG/')) {
                    $company = \App\Models\Company::find($booking->company_id);
                    $compCode = $company ? $company->company_code : explode('-', $customer->customer_id)[0];
                    $newCustId = $compCode . '-' . $passbookNo;
                    $oldCustId = $customer->customer_id;
                    
                    \Illuminate\Support\Facades\DB::table('customers')->where('id', $customer->id)->update(['customer_id' => $newCustId]);
                    \Illuminate\Support\Facades\DB::table('customer_records')->where('customer_id', $oldCustId)->update(['customer_id' => $newCustId]);
                }
            }

            // 🔥 FIFO FIX: Frontend receipt_no check is removed. We will Auto-Assign it dynamically below. 🔥

            $baseReceiptData = [
                'company_id' => $booking->company_id,
                'branch_id' => $booking->branch_id,
                'booking_id' => $booking->id,
                'receipt_date' => $request->receipt_date,
                'passbook_no' => $passbookNo,
                'payment_mode' => $request->payment_mode,
                'chq_no' => $request->chq_no,
                'chq_date' => $request->chq_date,
                'bank_name' => $request->bank_name,
                'auth_signatory_id' => $authSignatory,
                'status' => $status,
                'created_by' => $request->has('created_by') && $request->created_by ? $request->created_by : $context->profile_id,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // 🟢 THE FIX: START LIVE FIFO COUNTERS AT THE TOP 🟢
            $currentReceiptNo = $this->generateNextNumber($booking->company_id, $booking->branch_id, 'receipt_no');
            $currentAdmissionNo = $this->generateNextNumber($booking->company_id, $booking->branch_id, 'admission_no');

            // 1. DEDUCT PENALTY
            $pendingPenalties = \Illuminate\Support\Facades\DB::table('emi_penalties')
                ->where('booking_id', $booking->id)->where('status', 'pending')->get();

            foreach ($pendingPenalties ?? [] as $penalty) {
                if ($effectiveAmount <= 0) break;

                $deduct = min($effectiveAmount, $penalty->penalty_amount);
                $effectiveAmount -= $deduct;

                $newPenaltyBalance = $penalty->penalty_amount - $deduct;
                \Illuminate\Support\Facades\DB::table('emi_penalties')->where('id', $penalty->id)
                    ->update(['penalty_amount' => $newPenaltyBalance, 'status' => $newPenaltyBalance <= 0 ? 'paid' : 'pending']);

                \Illuminate\Support\Facades\DB::table('receipt_vouchers')->insert(array_merge($baseReceiptData, [
                    'receipt_no' => $currentReceiptNo++, // <--- Auto Increment FIFO
                    'admission_no' => null,
                    'receipt_type' => 'Penalty',
                    'amount' => $deduct
                ]));
            }

            // 2. PRINCIPAL WATERFALL ENGINE
            if ($effectiveAmount > 0) {
                $totalPaidPrincipal = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                    ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                    ->where('booking_id', $booking->id)->whereIn('receipt_type', ['Enrollment', 'Allotment', 'Premium'])
                    ->sum('amount');

                $hasAdmission = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                    ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                    ->where('booking_id', $booking->id)->where('receipt_type', 'Admission')->exists();

                $allotmentCap = max(0, ($booking->net_payable * 0.25) - 16100);

                $buckets = [];
                if (!$hasAdmission) $buckets[] = ['type' => 'Admission', 'cap' => 1100];
                $buckets[] = ['type' => 'Enrollment', 'cap' => 15000];
                $buckets[] = ['type' => 'Allotment', 'cap' => $allotmentCap];

                $currentPaid = $totalPaidPrincipal;

                foreach ($buckets ?? [] as $bucket) {
                    if ($effectiveAmount <= 0) break;

                    $alreadyFilled = min($currentPaid, $bucket['cap']);
                    $spaceLeft = $bucket['cap'] - $alreadyFilled;
                    $currentPaid -= $alreadyFilled; 

                   if ($spaceLeft > 0) {
                        $fillAmount = min($effectiveAmount, $spaceLeft);
                        
                        // 🔥 SQL 1048 ERROR FIX 🔥
                        $admNo = null;
                        $recNo = 0;

                        if ($bucket['type'] === 'Admission') {
                            $admNo = $currentAdmissionNo++; 
                            $recNo = 0; // Admission ka main receipt hamesha 0 hota hai DB constraint ke liye
                        } else {
                            $recNo = $currentReceiptNo++;   
                        }

                        \Illuminate\Support\Facades\DB::table('receipt_vouchers')->insert(array_merge($baseReceiptData, [
                            'receipt_no' => $recNo,
                            'admission_no' => $admNo,
                            'receipt_type' => $bucket['type'],
                            'amount' => $fillAmount
                        ]));

                        $effectiveAmount -= $fillAmount;
                    }
                }

                if ($effectiveAmount > 0) {
                    \Illuminate\Support\Facades\DB::table('receipt_vouchers')->insert(array_merge($baseReceiptData, [
                        'receipt_no' => $currentReceiptNo++,
                        'admission_no' => null,
                        'receipt_type' => 'Premium',
                        'amount' => $effectiveAmount
                    ]));
                }
            }

            // 3. OFFER CLAIM
            if ($request->apply_offer == '1' && $request->offer_amount > 0) {
                \Illuminate\Support\Facades\DB::table('receipt_vouchers')->insert(array_merge($baseReceiptData, [
                    'receipt_no' => $currentReceiptNo++,
                    'admission_no' => null,
                    'receipt_type' => 'Offer',
                    'amount' => $request->offer_amount
                ]));
            }

            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Payment Collected Successfully!']);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
private function generateNextNumber($companyId, $branchId, $column)
{
    $query = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
        ->where('company_id', $companyId);
        
    if ($branchId) {
        $query->where('branch_id', $branchId);
    } else {
        $query->whereNull('branch_id');
    }

    $max = $query->max(\Illuminate\Support\Facades\DB::raw("CAST($column AS UNSIGNED)")) ?? 0;
    return $max + 1;
}


    
// ==========================================
    // BOOKING DETAILS & EMI MATH ENGINE
    // ==========================================
   public function getBookingDetails($booking_id)
    {
        try {
            $booking = \App\Models\Booking::with(['customer', 'phase', 'bookingUnits.propertyUnit', 'emiPlan'])->findOrFail($booking_id);

            $totalPaidAll = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('booking_id', $booking_id)
                ->whereIn('receipt_type', ['Admission', 'Enrollment', 'Allotment', 'Premium'])
                ->sum('amount');

            $totalPaidPrincipal = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('booking_id', $booking_id)
                ->whereIn('receipt_type', ['Enrollment', 'Allotment', 'Premium'])
                ->sum('amount');
                
            $netPayable = $booking->net_payable;
            $balance = $netPayable - $totalPaidPrincipal;

            $hasAdmission = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('booking_id', $booking_id)
                ->where('receipt_type', 'Admission')
                ->exists();

            $pendingPenalty = \Illuminate\Support\Facades\DB::table('emi_penalties')
                ->where('booking_id', $booking_id)->where('status', 'pending')->sum('penalty_amount');
                
            $unclaimedOffer = 0; 
            try {
                $specificUnclaimed = 0;
                if (\Illuminate\Support\Facades\Schema::hasTable('booking_offers')) {
                    $specificUnclaimed = \Illuminate\Support\Facades\DB::table('booking_offers')
                        ->where('booking_id', $booking_id)->where('is_applied', false)->sum('offer_amount');
                }

                $liveGlobalOfferAmount = 0;
                $today = \Carbon\Carbon::today()->toDateString();
                
                if (\Illuminate\Support\Facades\Schema::hasTable('offer_rules')) {
                    $activeOffers = \Illuminate\Support\Facades\DB::table('offer_rules') 
                        ->where('status', 'active')
                        ->whereDate('valid_from', '<=', $today)
                        ->whereDate('valid_to', '>=', $today)
                        ->get();

                    // 🔥 FIX: ?? [] ensures it never fails even if null
                    foreach ($activeOffers ?? [] as $offer) {
                        $type = strtoupper($offer->discount_type ?? 'FLAT');
                        $value = (float)($offer->discount_value ?? 0);
                        
                        if ($type === 'PERCENT' || $type === 'PERCENTAGE') {
                            $liveGlobalOfferAmount += ($netPayable * $value) / 100;
                        } else {
                            $liveGlobalOfferAmount += $value;
                        }
                    }
                }

                $claimedOfferAmount = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                    ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                    ->where('booking_id', $booking_id)
                    ->where('receipt_type', 'Offer')
                    ->sum('amount');

                $unclaimedOffer = $specificUnclaimed + max(0, $liveGlobalOfferAmount - $claimedOfferAmount);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Offer Error: " . $e->getMessage());
            }

            $plotNames = [];
            // 🔥 FIX: Error was happening here if bookingUnits was null
            foreach ($booking->bookingUnits ?? [] as $bu) { 
                if ($bu && $bu->propertyUnit) $plotNames[] = $bu->propertyUnit->unit_number; 
            }
            $plotString = !empty($plotNames) ? implode(', ', $plotNames) : 'N/A';

            $maxReceiptNo = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('company_id', $booking->company_id)->where('branch_id', $booking->branch_id)
                ->where('receipt_type', '!=', 'Admission')
                ->max(\Illuminate\Support\Facades\DB::raw('CAST(receipt_no AS UNSIGNED)')) ?? 0;

            // 🔥 NAYA: Admission Number Series 🔥
            $maxAdmissionNo = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('company_id', $booking->company_id)->where('branch_id', $booking->branch_id)
                ->where('receipt_type', 'Admission')
                ->max(\Illuminate\Support\Facades\DB::raw('CAST(admission_no AS UNSIGNED)')) ?? 0;

            return response()->json([
                'status' => 'success',
                'data' => [
                    'booking_id' => $booking->id,
                    'plot_details' => $plotString,
                    'phase_name' => $booking->phase ? $booking->phase->phase_name : 'N/A',
                    'net_payable' => $netPayable,
                    'total_paid_all' => $totalPaidAll,
                    'total_paid_principal' => $totalPaidPrincipal,
                    'balance' => $balance,
                    'has_admission' => $hasAdmission,
                    'pending_penalty' => $pendingPenalty,
                    'unclaimed_offer' => $unclaimedOffer,
                    'suggested_receipt_no' => $maxReceiptNo + 1,
                    'suggested_admission_no' => $maxAdmissionNo + 1, // 👈 Added Here
                    'current_passbook_no' => $booking->passbook_no, 
                ]
            ]);
        } catch (\Throwable $e) { 
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]); 
        }
    }

   public function getPendingCustomers(\Illuminate\Http\Request $request)
{
    // Customer relation ko explicitly load kar rahe hain (with 'customer')
    $query = \App\Models\Booking::with('customer')
        ->where('status', '!=', 'cancelled');

    if ($request->company_id) {
        $query->where('company_id', $request->company_id);
    }
    
    if ($request->branch_id) {
        $query->where('branch_id', $request->branch_id);
    }

    return response()->json([
        'status' => 'success',
        'data' => $query->latest()->get()
    ]);
}
    public function getCadreDesignations(Request $request)
    {
        // Existing working JSON scope logic...
        $companyId = $request->company_id;
        $branchId = $request->branch_id;

        $query = \App\Models\Designation::with('department')->whereNotNull('position')->where('status', 'active');
        $query->whereHas('department', function ($q) use ($companyId, $branchId) {
            if (!empty($companyId)) {
                $q->where(function ($subQ) use ($companyId) {
                    $subQ->whereNull('company_ids')->orWhereJsonContains('company_ids', 'all')->orWhereJsonContains('company_ids', (string)$companyId)->orWhereJsonContains('company_ids', (int)$companyId);
                });
            }
            if (!empty($branchId) && $branchId !== 'null') {
                if ($branchId === 'HO' || str_starts_with($branchId, 'HO_')) {
                    $q->where(function($subQ) { $subQ->whereNull('branch_ids')->orWhereJsonContains('branch_ids', null); });
                } else {
                    $q->where(function ($subQ) use ($branchId) {
                        $subQ->whereNull('branch_ids')->orWhereJsonContains('branch_ids', 'all')->orWhereJsonContains('branch_ids', (string)$branchId)->orWhereJsonContains('branch_ids', (int)$branchId);
                    });
                }
            }
        });

        $designations = $query->orderBy('position', 'asc')->get(['id', 'designation_name', 'position', 'plot_commission', 'construction_commission']);
        return response()->json(['status' => 'success', 'data' => $designations]);
    }

    public function printPreview(Request $request, $id)
    {
        if ($request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token) auth()->setUser($token->tokenable);
        }
        $context = $this->getGlobalContext();
        if (!$context) return abort(401, 'Unauthorized Access.');

        $receipt = \App\Models\ReceiptVoucher::with(['company', 'branch', 'booking.customer', 'booking.phase', 'booking.bookingUnits.propertyUnit'])->findOrFail($id);

        if (!$context->is_god && $receipt->auth_signatory_id !== $context->profile_id) {
            return abort(403, 'Unauthorized Document Access.');
        }

        return view('admin.payments.print', compact('receipt'));
    }

    public function getPassbookData($passbook_no)
{
    try {
        $booking = \App\Models\Booking::with(['customer', 'phase', 'bookingUnits.propertyUnit', 'emiPlan'])
            ->where('passbook_no', $passbook_no)
            ->where('status', '!=', 'cancelled')
            ->first();

        if (!$booking) return response()->json(['status' => 'error', 'message' => 'Passbook not found or booking cancelled.']);

        $receipts = \App\Models\ReceiptVoucher::where('booking_id', $booking->id)
            ->whereNull('deleted_at')
            ->orderBy('id', 'desc')
            ->get();

        $totalPaid = $receipts->where('status', '!=', 'cancelled')->whereIn('receipt_type', ['Admission', 'Enrollment', 'Allotment', 'Premium'])->sum('amount');
        $totalPenaltyPaid = $receipts->where('status', '!=', 'cancelled')->where('receipt_type', 'Penalty')->sum('amount');
        $totalOfferClaimed = $receipts->where('status', '!=', 'cancelled')->where('receipt_type', 'Offer')->sum('amount');

        $pendingPenalty = \Illuminate\Support\Facades\DB::table('emi_penalties')->where('booking_id', $booking->id)->where('status', 'pending')->sum('penalty_amount');
        $unclaimedOffer = \Illuminate\Support\Facades\DB::table('booking_offers')->where('booking_id', $booking->id)->where('is_applied', false)->sum('offer_amount');

        return response()->json([
            'status' => 'success',
            'data' => [
                'booking' => $booking,
                'financials' => [
                    'net_payable' => $booking->net_payable,
                    'total_paid' => $totalPaid,
                    'balance' => max(0, $booking->net_payable - $totalPaid),
                    'total_penalty_paid' => $totalPenaltyPaid,
                    'pending_penalty' => $pendingPenalty,
                    'total_offer_claimed' => $totalOfferClaimed,
                    'unclaimed_offer' => $unclaimedOffer,
                ],
                'receipts' => $receipts
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

public function getFormDependencies(Request $request)
    {
        try {
            $context = $this->getGlobalContext();
            $companyId = $request->company_id;
            $employees = [];

            // Agar Admin/God hai, toh sab employees dikhao (Created By select karne ke liye)
            if ($context->is_god) {
                $employees = \App\Models\Employee::where('company_id', $companyId)
                                ->where('emp_status', 'active')
                                ->get(['member_id', 'id', 'full_name']);
            }

            return response()->json([
                'status' => 'success', 
                'data' => [
                    'is_god' => $context->is_god,
                    'profile_id' => $context->profile_id,
                    'employees' => $employees
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // 🔥 NAYA: Get Authorized Signatory based on Created By (Employee) 🔥
    public function getSignatoryForEmployee(Request $request) {
        $empId = $request->employee_id; 
        
        $mapping = \Illuminate\Support\Facades\DB::table('voucher_signatory_hierarchies')
                    ->where('base_person_id', $empId)
                    ->first();

        if ($mapping) {
            $targetId = $mapping->target_person_id;
            $name = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $targetId)->value('full_name');
            if(!$name) $name = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $targetId)->value('full_name');
            if(!$name) $name = \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $targetId)->value('full_name');

            return response()->json([
                'status' => 'success',
                'data' => ['id' => $targetId, 'name' => $name . ' (' . $targetId . ')']
            ]);
        }
        return response()->json(['status' => 'error', 'message' => 'No signatory mapped for this employee.']);
    }

  // 🔥 NAYA: Send Cash OTP (Database Method) 🔥
   // 🔥 NAYA: Send Cash OTP (Database Method) 🔥
    public function sendCashOtp(Request $request) {
        $authSignatoryId = $request->auth_signatory_id;
        $amount = $request->amount;
        $companyId = $request->company_id;
        $bookingId = $request->booking_id; // 🔥 NAYA: Booking ID received
        
        $email = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $authSignatoryId)->value('email');
        $signatoryName = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $authSignatoryId)->value('full_name');

        if(!$email) {
            $email = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $authSignatoryId)->value('email');
            $signatoryName = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $authSignatoryId)->value('full_name');
        }
        
        if(!$email) return response()->json(['status' => 'error', 'message' => 'Signatory email not found. Cannot process Cash.']);

        $companyName = \App\Models\Company::where('id', $companyId)->value('company_name') ?? 'Our Company';

        $otp = rand(100000, 999999);
        
        // 🔥 THE FIX: OTP ko seedha Bookings table me save kar diya 🔥
        \Illuminate\Support\Facades\DB::table('bookings')->where('id', $bookingId)->update(['cash_otp' => $otp]);

        try {
            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\CashPaymentOtpMail($otp, $companyName, $signatoryName, $amount));
            return response()->json(['status' => 'success', 'message' => "OTP sent successfully to mapped Official ID.", 'auth_signatory_id' => $authSignatoryId]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("OTP Mail Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Failed to send OTP email. Please check SMTP settings.']);
        }
    }

    // 🔥 NAYA: Verify Cash OTP (Database Method) 🔥
    public function verifyCashOtp(Request $request) {
        $bookingId = $request->booking_id; // 🔥 NAYA: Booking ID
        $otp = $request->otp;
        
        // 🔥 THE FIX: OTP database se check karo 🔥
        $booking = \Illuminate\Support\Facades\DB::table('bookings')->where('id', $bookingId)->first();

        if ($booking && $booking->cash_otp == $otp) {
            // Verify hote hi OTP mita do
            \Illuminate\Support\Facades\DB::table('bookings')->where('id', $bookingId)->update(['cash_otp' => null]);
            return response()->json(['status' => 'success']);
        }
        
        return response()->json(['status' => 'error', 'message' => 'Invalid OTP']);
    }
}