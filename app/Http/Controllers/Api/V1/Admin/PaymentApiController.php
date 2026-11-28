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

           $userPerms = $context->permissions ?? [];
        $canRestore = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher')
            || in_array('recp_restore', $userPerms)
            || in_array('recp_dir_restore', $userPerms)
            || in_array('receipt_voucher_restore', $userPerms);

        $query = ($canRestore ? \App\Models\ReceiptVoucher::withTrashed() : \App\Models\ReceiptVoucher::query())
            ->with([
                'booking:id,passbook_no,customer_id,status',
                'booking.customer:id,customer_name,customer_code',
                'customer:id,customer_name,customer_code',
            ]);

        // Admin ya Privileged user ko sabka dikhega; baaki ko apna created_by (ya jahan wo signatory hon)
        $hasFullAccess = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher');

        if (!$hasFullAccess) {
            $query->where(function ($q) use ($context) {
                $q->where('created_by', $context->profile_id)
                  ->orWhere('auth_signatory_id', $context->profile_id);
            });
        }

        // Daily vs Directory Filter
        if ($request->view_type === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        // 🔥 Company & Branch Filter 🔥
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);

            if ($request->filled('branch_id')) {
                if ($request->branch_id === 'HO') {
                    $query->whereNull('branch_id');
                } else {
                    $query->where('branch_id', $request->branch_id);
                }
            }
        }
        

        // Total count sirf ek baar
        $totalData = (clone $query)->count();

        // 🔥 FIX 2: Desktop (search.value) aur Mobile (mobile_search) dono ke liye unified search
        $rawSearch = is_array($request->input('search'))
            ? $request->input('search.value')
            : $request->input('mobile_search');

        $search = trim((string) $rawSearch);
        $hasSearch = $search !== '';

        if ($hasSearch) {
            // Agar user "Adm: 12" ya "Adm 12" type kare to numeric part bhi match ho
            $admSearch = trim(preg_replace('/^adm\s*:?\s*/i', '', $search));

            $query->where(function ($q) use ($search) {
                $q->where('receipt_no', 'LIKE', "%{$search}%")
                  ->orWhere('admission_no', 'LIKE', "%{$search}%")
                  ->orWhere('passbook_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'LIKE', "%{$search}%")
                         ->orWhere('customer_id', 'LIKE', "%{$search}%")
                         ->orWhere('customer_code', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('booking.customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'LIKE', "%{$search}%")
                         ->orWhere('customer_id', 'LIKE', "%{$search}%")
                         ->orWhere('customer_code', 'LIKE', "%{$search}%");
                  });
            });
            $totalFiltered = (clone $query)->count();
        } else {
            $totalFiltered = $totalData;
        }

        // 🔥 Receipt No. (agar > 0) warna Admission No. (agar > 0) wise DESC, phir Created_at DESC 🔥
        $query->orderByRaw("
            CASE 
                WHEN receipt_no IS NOT NULL AND CAST(receipt_no AS UNSIGNED) > 0 THEN CAST(receipt_no AS UNSIGNED)
                WHEN admission_no IS NOT NULL AND CAST(admission_no AS UNSIGNED) > 0 THEN CAST(admission_no AS UNSIGNED)
                ELSE 0
            END DESC
        ")
        ->orderBy('created_at', 'desc')
        ->orderBy('id', 'desc');

        // Mobile Load More
        if ($request->is_mobile == 'true') {
            $page = $request->input('page', 1);
            $limit = 10;
            $offset = ($page - 1) * $limit;
            $data = $query->offset($offset)->limit($limit + 1)->get();

            $hasMore = $data->count() > $limit;
            if ($hasMore) {
                $data->pop();
            }
           $this->attachCreatedByNames($data);
            return response()->json(['status' => 'success', 'data' => $data, 'has_more' => $hasMore]);
        }

        // Desktop DataTables
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }
        $data = $query->get();
        $this->attachCreatedByNames($data);

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $data
        ]);
    }

    private function attachCreatedByNames($collection)
    {
        $ids = $collection->pluck('created_by')->filter()->unique()->values()->toArray();
        if (empty($ids)) return;

        $names = [];
        foreach (DB::table('adm_regist')->whereIn('member_id', $ids)->pluck('full_name', 'member_id') as $k => $v) {
            $names[$k] = $v;
        }
        foreach (DB::table('directors')->whereIn('director_id', $ids)->pluck('full_name', 'director_id') as $k => $v) {
            $names[$k] = $names[$k] ?? $v;
        }
        foreach (DB::table('super_admins')->whereIn('ceo_id', $ids)->pluck('full_name', 'ceo_id') as $k => $v) {
            $names[$k] = $names[$k] ?? $v;
        }

        foreach ($collection as $row) {
            $id = $row->created_by;
            $row->created_by_display = !empty($id)
                ? (isset($names[$id]) ? "{$names[$id]} ({$id})" : $id)
                : '-';
        }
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

  

    // ==========================================
    // CANCEL RECEIPT
    // ==========================================
    public function cancelReceipt($id)
    {
        $context = $this->getGlobalContext();
        $voucher = \App\Models\ReceiptVoucher::findOrFail($id);

       $hasFullAccess = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher');

        if (!$hasFullAccess && $voucher->created_by !== $context->profile_id && $voucher->auth_signatory_id !== $context->profile_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            // Revert EMI Logic
            if (!in_array($voucher->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                $this->revertEmiAmount($voucher->booking_id, $voucher->amount);
            }

            $voucher->update(['status' => 'cancelled']);
            $this->revertPassbookIfNoActiveReceipts($voucher->customer_id, $voucher->booking_id);
            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Receipt Cancelled & EMIs Reverted!']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to cancel receipt.'], 500);
        }
    }

    // ==========================================
    // DELETE RECEIPT
    // ==========================================
    public function destroy($id)
    {
        $voucher = \App\Models\ReceiptVoucher::findOrFail($id);
        
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            // Revert EMI Logic
            if (!in_array($voucher->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                $this->revertEmiAmount($voucher->booking_id, $voucher->amount);
            }

            $voucher->delete(); // Soft Delete
            $this->revertPassbookIfNoActiveReceipts($voucher->customer_id, $voucher->booking_id);
            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Receipt deleted & EMIs Reverted.']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to delete receipt.'], 500);
        }
    }

    // ==========================================
    // BULK DELETE
    // ==========================================
    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $vouchers = \App\Models\ReceiptVoucher::whereIn('id', $request->ids)->get();
            foreach ($vouchers as $voucher) {
                if (!in_array($voucher->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                    $this->revertEmiAmount($voucher->booking_id, $voucher->amount);
                }
                $voucher->delete();
            }

            // Har affected customer/booking ke liye ek baar passbook revert check karein
                $checkedPairs = [];
                foreach ($vouchers as $voucher) {
                    $key = ($voucher->customer_id ?? 0) . '_' . ($voucher->booking_id ?? 0);
                    if (!isset($checkedPairs[$key])) {
                        $this->revertPassbookIfNoActiveReceipts($voucher->customer_id, $voucher->booking_id);
                        $checkedPairs[$key] = true;
                    }
                }

            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected receipts deleted & EMIs Reverted!']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to perform bulk delete.'], 500);
        }
    }

    // ==========================================
    // BULK PERMANENT DELETE (Admin / Privileged Only)
    // ==========================================
    public function bulkForceDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        $hasAdminPower = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher');

        if (!$hasAdminPower) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admin or Privileged users can permanently delete receipts.'], 403);
        }

        $request->validate(['ids' => 'required|array']);

        DB::beginTransaction();
        try {
            $vouchers = \App\Models\ReceiptVoucher::withTrashed()->whereIn('id', $request->ids)->get();
            $checkedPairs = [];

            foreach ($vouchers as $voucher) {
                // Agar pehle se soft-deleted ya cancelled nahi tha, toh EMI revert karein
                if (!$voucher->trashed() && $voucher->status !== 'cancelled') {
                    if ($voucher->booking_id && !in_array($voucher->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                        $this->revertEmiAmount($voucher->booking_id, $voucher->amount);
                    }
                }

                $key = ($voucher->customer_id ?? 0) . '_' . ($voucher->booking_id ?? 0);
                $checkedPairs[$key] = ['customer_id' => $voucher->customer_id, 'booking_id' => $voucher->booking_id];

                $voucher->forceDelete(); // Database se permanently delete
            }

            foreach ($checkedPairs as $pair) {
                $this->revertPassbookIfNoActiveReceipts($pair['customer_id'], $pair['booking_id']);
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Selected receipts permanently deleted from database!']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

     public function restore($id)
    {
        $context = $this->getGlobalContext();
        $voucher = ReceiptVoucher::withTrashed()->findOrFail($id);

        $hasFullAccess = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher');

        if (!$hasFullAccess && $voucher->created_by !== $context->profile_id && $voucher->auth_signatory_id !== $context->profile_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Scope!'], 403);
        }

        if (!$voucher->trashed() && $voucher->status !== 'cancelled') {
            return response()->json(['status' => 'error', 'message' => 'Receipt is already active.']);
        }

        DB::beginTransaction();
        try {
            // 1. Soft-delete hatayein aur status active karein
            if ($voucher->trashed()) {
                $voucher->restore();
            }
            $voucher->update(['status' => 'active']);

            // 2. EMI wapas apply karein (Admission/Penalty/Offer chhod kar)
            if ($voucher->booking_id && !in_array($voucher->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                $this->applyEmiAmount($voucher->booking_id, (float) $voucher->amount);
            }

            // 3. Passbook & Customer ID wapas sync karein
            if (!empty($voucher->passbook_no)) {
                if ($voucher->booking_id) {
                    DB::table('bookings')
                        ->where('id', $voucher->booking_id)
                        ->update(['passbook_no' => $voucher->passbook_no]);
                }
                $this->syncCustomerIdWithPassbook(
                    $voucher->company_id,
                    $voucher->passbook_no,
                    $voucher->customer_id,
                    $voucher->booking_id
                );
            }

            // 4. Booking status check (agar pending thi aur ab total >= 1100 ho gaya)
            if ($voucher->booking_id) {
                $booking = \App\Models\Booking::with('bookingUnits.propertyUnit')->find($voucher->booking_id);
                if ($booking && $booking->status === 'pending') {
                    $totalPaidNow = DB::table('receipt_vouchers')
                        ->where('booking_id', $booking->id)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->sum('amount');

                    if ($totalPaidNow >= 1100) {
                        $booking->update(['status' => 'confirmed']);
                        foreach ($booking->bookingUnits as $bu) {
                            if ($bu->propertyUnit) {
                                $bu->propertyUnit->update(['availability_status' => 'booked']);
                            }
                        }
                    }
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Receipt Restored & All Records Synced!']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function applyEmiAmount($bookingId, $amountToApply)
    {
        if ($amountToApply <= 0) return;

        $pendingEmis = \App\Models\BookingEmi::where('booking_id', $bookingId)
            ->whereIn('status', ['pending', 'partial'])
            ->orderBy('installment_no', 'asc')
            ->get();

        foreach ($pendingEmis as $emi) {
            if ($amountToApply <= 0) break;
            $fillable = (float) $emi->amount_left;

            if ($amountToApply >= $fillable) {
                $emi->update([
                    'amount_paid'       => (float) $emi->amount_paid + $fillable,
                    'amount_left'       => 0,
                    'status'            => 'paid',
                    'total_amount_paid' => DB::raw("total_amount_paid + $fillable"),
                    'total_amount_left' => DB::raw("GREATEST(0, total_amount_left - $fillable)"),
                ]);
                $amountToApply -= $fillable;
            } else {
                $emi->update([
                    'amount_paid'       => (float) $emi->amount_paid + $amountToApply,
                    'amount_left'       => (float) $emi->amount_left - $amountToApply,
                    'status'            => 'partial',
                    'total_amount_paid' => DB::raw("total_amount_paid + $amountToApply"),
                    'total_amount_left' => DB::raw("GREATEST(0, total_amount_left - $amountToApply)"),
                ]);
                $amountToApply = 0;
            }
        }
    }

    // Helper: Export aur Print List dono ke liye common scoped query
    private function getExportPrintQuery(Request $request)
    {
        if ($request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token) auth()->setUser($token->tokenable);
        }

        $context = $this->getGlobalContext();
        if (!$context) abort(401, 'Unauthorized Access.');

       $query = ReceiptVoucher::with([
            'company:id,company_name',
            'branch:id,branch_name',
            'booking:id,passbook_no,customer_id',
            'booking.customer:id,customer_name,customer_code',
            'customer:id,customer_name,customer_code',
        ])->whereNull('deleted_at');

        $hasFullAccess = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher');

        if (!$hasFullAccess) {
            $query->where('created_by', $context->profile_id);
        }

        if ($request->view_type === 'daily') {
            $query->whereDate('created_at', now()->toDateString());
        }

        // 🔥 Company & Branch Filter (Export & Print ke liye) 🔥
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);

            if ($request->filled('branch_id')) {
                if ($request->branch_id === 'HO') {
                    $query->whereNull('branch_id');
                } else {
                    $query->where('branch_id', $request->branch_id);
                }
            }
        }

        $query->orderByRaw("
            CASE 
                WHEN receipt_no IS NOT NULL AND CAST(receipt_no AS UNSIGNED) > 0 THEN CAST(receipt_no AS UNSIGNED)
                WHEN admission_no IS NOT NULL AND CAST(admission_no AS UNSIGNED) > 0 THEN CAST(admission_no AS UNSIGNED)
                ELSE 0
            END DESC
        ")
        ->orderBy('created_at', 'desc')
        ->orderBy('id', 'desc');

        $rows = $query->get();
        $this->attachCreatedByNames($rows);

        return [$rows, $context];
    }

    public function exportExcel(Request $request)
    {
        [$rows, $context] = $this->getExportPrintQuery($request);

        $fileName = 'receipt_vouchers_' . ($request->view_type === 'daily' ? 'today_' : 'all_') . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            // UTF-8 BOM taaki Excel me ₹ aur Hindi/special chars sahi dikhein
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'Company Name',
                'Branch',
                'Date',
                'Receipt No',
                'Type',
                'Passbook No',
                'Amount',
                'Customer Name',
                'Customer Code',
                'Created By',
            ]);

            foreach ($rows as $r) {
                $compName   = $r->company->company_name ?? '-';
                $branchName = $r->branch ? $r->branch->branch_name : 'Head Office';
                $recNo = ($r->receipt_no && $r->receipt_no != 0)
                    ? $r->receipt_no
                    : ($r->admission_no ? 'Adm: ' . $r->admission_no : '-');

                $pb = $r->passbook_no ?: ($r->booking->passbook_no ?? '-');
                $cName = $r->customer->customer_name ?? ($r->booking->customer->customer_name ?? '-');
                $cCode = $r->customer->customer_code ?? ($r->booking->customer->customer_code ?? '-');

                fputcsv($file, [
                    $compName,
                    $branchName,
                    $r->created_at ? Carbon::parse($r->created_at)->format('d/m/Y') : '-',
                    $recNo,
                    strtoupper((string) ($r->receipt_type ?? '-')),
                    $pb,
                    number_format((float) $r->amount, 2, '.', ''),
                    $cName,
                    $cCode,
                    $r->created_by_display ?? '-',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function printList(Request $request)
    {
        [$rows, $context] = $this->getExportPrintQuery($request);

        $selectedCompId   = $request->filled('company_id') ? $request->company_id : ($context->company_id ?? 1);
        $company          = \App\Models\Company::find($selectedCompId) ?? \App\Models\Company::first();
        $branch           = ($request->filled('branch_id') && $request->branch_id !== 'HO')
            ? \App\Models\Branch::find($request->branch_id)
            : (!empty($context->branch_id) && !$request->filled('company_id') ? \App\Models\Branch::find($context->branch_id) : null);
        $viewType = $request->view_type ?? 'directory';

        return view('admin.payments.print-list', compact('rows', 'company', 'branch', 'viewType'));
    }


        public function store(Request $request)
        {
            $context = $this->getGlobalContext();
            $request->validate([
                'company_id'          => 'required',
                'customer_id'         => 'required', // 🔥 Ab customer_id required hai
                'booking_id'          => 'nullable', // 🔥 booking_id optional hai
                'amount'              => 'required|numeric|min:1',
                'receipt_date'        => 'required|date',
                'payment_mode'        => 'required|string',
                'auth_signatory_id'   => 'required',
                'project_id'          => 'nullable|integer',
                'phase_id'            => 'nullable|integer',
                'manual_receipt_no'   => 'nullable|integer',
                'manual_admission_no' => 'nullable|integer',
                'sender_bank'         => 'nullable|string'
            ]);

            $userPerms = $context->permissions ?? [];
            $hasDirect = $context->is_god
                || in_array('recp_add_direct', $userPerms)
                || in_array('receipt_voucher_add_direct', $userPerms)
                || in_array('recp_dir_add_direct', $userPerms);

            $status = $hasDirect ? 'active' : 'pending';

            DB::beginTransaction();
            try {
                $booking = $request->booking_id
                    ? \App\Models\Booking::with('bookingUnits.propertyUnit')->findOrFail($request->booking_id)
                    : null;

                $customer = \App\Models\Customer::findOrFail($request->customer_id);

                $companyId = $booking ? $booking->company_id : $customer->company_id;
                $branchId  = $booking ? $booking->branch_id  : $customer->branch_id;

                $effectiveAmount = (float) $request->amount;
                $originalAmountForEmi = $effectiveAmount;

            // Passbook check (Booking se ya purani direct receipt se)
                $existingPassbook = $booking
                    ? $booking->passbook_no
                    : DB::table('receipt_vouchers')->where('customer_id', $customer->id)->whereNull('booking_id')->whereNull('deleted_at')->where('status', '!=', 'cancelled')->whereNotNull('passbook_no')->where('passbook_no', '!=', '')->value('passbook_no');

                $requestedPassbook = trim((string) $request->passbook_no);
                $passbookNo = $existingPassbook;

                // Agar naya passbook diya hai YA purana change kiya hai
                if (!empty($requestedPassbook) && $requestedPassbook !== $existingPassbook) {
                    // Uniqueness check (current booking/customer ko chhod kar)
                    $existsBkg = DB::table('bookings')
                        ->where('company_id', $companyId)
                        ->where('passbook_no', $requestedPassbook)
                        ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                        ->when($booking, fn($q) => $q->where('id', '!=', $booking->id))
                        ->exists();

                    $existsRec = DB::table('receipt_vouchers')
                        ->where('company_id', $companyId)
                        ->where('passbook_no', $requestedPassbook)
                        ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                        ->when($booking, fn($q) => $q->where(fn($sq) => $sq->where('booking_id', '!=', $booking->id)->orWhereNull('booking_id')))
                        ->when(!$booking, fn($q) => $q->where('customer_id', '!=', $customer->id))
                        ->exists();

                    if ($existsBkg || $existsRec) {
                        DB::rollBack();
                        return response()->json(['status' => 'error', 'message' => 'This Passbook No is already taken.']);
                    }

                    $passbookNo = $requestedPassbook;

                    // 🔥 Sirf isi booking_id (ya direct customer) ke saare receipts aur booking ka passbook_no update karein 🔥
                    if ($booking) {
                        $booking->update(['passbook_no' => $passbookNo]);
                        DB::table('receipt_vouchers')
                            ->where('booking_id', $booking->id)
                            ->whereNull('deleted_at')
                            ->update(['passbook_no' => $passbookNo]);
                    } else {
                        DB::table('receipt_vouchers')
                            ->where('customer_id', $customer->id)
                            ->whereNull('booking_id')
                            ->whereNull('deleted_at')
                            ->update(['passbook_no' => $passbookNo]);
                    }

                    // 🔥 Passbook hai toh customer_id hamesha CompCode-Passbook par sync hoga 🔥
                if (!empty($passbookNo)) {
                    $this->syncCustomerIdWithPassbook($companyId, $passbookNo, $customer->id, $booking ? $booking->id : null);
                }
                }

                $dbNextReceiptNo   = $this->generateNextNumber($companyId, $branchId, 'receipt_no');
                $dbNextAdmissionNo = $this->generateNextNumber($companyId, $branchId, 'admission_no');

                $currentReceiptNo   = $request->manual_receipt_no ?: $dbNextReceiptNo;
                $currentAdmissionNo = $request->manual_admission_no ?: $dbNextAdmissionNo;

                $baseReceiptData = [
                    'company_id'           => $companyId,
                    'branch_id'            => $branchId,
                    'booking_id'           => $booking ? $booking->id : null,
                    'customer_id'          => $customer->id, // 🔥 Hamesha save hoga
                    'receipt_date'         => $request->receipt_date,
                    'passbook_no'          => $passbookNo,
                    'payment_mode'         => $request->payment_mode,
                    'sender_bank'          => $request->sender_bank,
                    'chq_no'               => $request->chq_no,
                    'chq_date'             => $request->chq_date,
                    'project_id'           => $booking ? ($booking->project_id ?? null) : $request->project_id,
                    'phase_id'             => $booking ? ($booking->phase_id ?? null) : $request->phase_id,
                    'is_direct'            => $booking ? 0 : 1,
                    'bank_name'            => $request->bank_name,
                    'auth_signatory_id'    => $request->auth_signatory_id,
                    'managing_director_id' => null,
                    'status'               => $status,
                    'created_by'           => $request->has('created_by') && $request->created_by ? $request->created_by : $context->profile_id,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ];

                $generatedReceiptIds = [];

                // 1. Penalty (Sirf Booking hone par)
                if ($booking) {
                    $pendingPenalties = DB::table('emi_penalties')->where('booking_id', $booking->id)->where('status', 'pending')->get();
                    $dbTotalPenalty = $pendingPenalties->sum('penalty_amount');
                    $customPenalty = $request->has('custom_penalty_amount') ? (float) $request->custom_penalty_amount : $dbTotalPenalty;

                    if ($customPenalty > 0 && $effectiveAmount > 0) {
                        $penaltyDeducted = min($effectiveAmount, $customPenalty);
                        $effectiveAmount -= $penaltyDeducted;
                        $originalAmountForEmi -= $penaltyDeducted;

                        $generatedReceiptIds[] = DB::table('receipt_vouchers')->insertGetId(array_merge($baseReceiptData, [
                            'receipt_no'   => 0,
                            'admission_no' => null,
                            'receipt_type' => 'Penalty',
                            'amount'       => $penaltyDeducted
                        ]));
                        DB::table('emi_penalties')->where('booking_id', $booking->id)->where('status', 'pending')->update(['status' => 'paid', 'penalty_amount' => 0]);
                    }
                }

                // 2. MAIN SPLITS
                if ($effectiveAmount > 0) {
                    $paidQuery = DB::table('receipt_vouchers')->whereNull('deleted_at')->where('status', '!=', 'cancelled');
                    if ($booking) {
                        $paidQuery->where('booking_id', $booking->id);
                    } else {
                        $paidQuery->where('customer_id', $customer->id)->whereNull('booking_id');
                    }

                    $totalPaidPrincipal = (clone $paidQuery)->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])->sum('amount');
                    $hasAdmission       = (clone $paidQuery)->where('receipt_type', 'Admission')->exists();

                    // A. ADMISSION CHUNK (₹1,100)
                    if (!$hasAdmission && $effectiveAmount > 0) {
                        $admFill = min($effectiveAmount, 1100);
                        $generatedReceiptIds[] = DB::table('receipt_vouchers')->insertGetId(array_merge($baseReceiptData, [
                            'receipt_no'   => 0,
                            'admission_no' => $currentAdmissionNo,
                            'receipt_type' => 'Admission',
                            'amount'       => $admFill
                        ]));
                        $effectiveAmount -= $admFill;
                        $originalAmountForEmi -= $admFill;
                    }

                    // B. PAYMENT CHUNK
                    if ($effectiveAmount > 0) {
                        $currentPaid = $totalPaidPrincipal;
                        $filledTypes = [];
                        $tempAmount = $effectiveAmount;

                        if ($booking) {
                            $allotmentCap = max(0, ($booking->net_payable * 0.25) - 16100);
                            $buckets = [
                                ['type' => 'Enrollment', 'cap' => 15000],
                                ['type' => 'Allotment', 'cap' => $allotmentCap]
                            ];
                        } else {
                            // Direct Customer (No net_payable yet): Enrollment ₹15,000, baaki sab Allotment
                            $buckets = [
                                ['type' => 'Enrollment', 'cap' => 15000]
                            ];
                        }

                        foreach ($buckets as $bucket) {
                            if ($tempAmount <= 0) break;
                            $alreadyFilled = min($currentPaid, $bucket['cap']);
                            $spaceLeft = $bucket['cap'] - $alreadyFilled;
                            $currentPaid -= $alreadyFilled;

                            if ($spaceLeft > 0) {
                                $fillAmount = min($tempAmount, $spaceLeft);
                                $filledTypes[] = $bucket['type'];
                                $tempAmount -= $fillAmount;
                            }
                        }

                        if ($tempAmount > 0) {
                            $filledTypes[] = $booking ? 'Premium' : 'Allotment';
                        }

                        $combinedType = implode(' + ', $filledTypes);

                        $generatedReceiptIds[] = DB::table('receipt_vouchers')->insertGetId(array_merge($baseReceiptData, [
                            'receipt_no'   => $currentReceiptNo,
                            'admission_no' => null,
                            'receipt_type' => $combinedType,
                            'amount'       => $effectiveAmount
                        ]));
                    }
                }

                // 3. Offers & EMI Adjustment (Sirf Booking hone par)
                if ($booking) {
                    if ($request->apply_offer == '1' && $request->offer_amount > 0) {
                        $generatedReceiptIds[] = DB::table('receipt_vouchers')->insertGetId(array_merge($baseReceiptData, [
                            'receipt_no'   => 0,
                            'admission_no' => null,
                            'receipt_type' => 'Offer',
                            'amount'       => $request->offer_amount,
                        ]));
                        $originalAmountForEmi += $request->offer_amount;
                    }

                    if ($originalAmountForEmi > 0) {
                        $pendingEmis = \App\Models\BookingEmi::where('booking_id', $booking->id)->whereIn('status', ['pending', 'partial'])->orderBy('installment_no', 'asc')->get();
                        $amountToDeduct = $originalAmountForEmi;
                        foreach ($pendingEmis as $emi) {
                            if ($amountToDeduct <= 0) break;
                            $fillableAmount = $emi->amount_left;
                            if ($amountToDeduct >= $fillableAmount) {
                                $emi->update(['amount_paid' => $emi->amount_paid + $fillableAmount, 'amount_left' => 0, 'status' => 'paid', 'total_amount_paid' => DB::raw("total_amount_paid + $fillableAmount"), 'total_amount_left' => DB::raw("total_amount_left - $fillableAmount")]);
                                $amountToDeduct -= $fillableAmount;
                            } else {
                                $emi->update(['amount_paid' => $emi->amount_paid + $amountToDeduct, 'amount_left' => $emi->amount_left - $amountToDeduct, 'status' => 'partial', 'total_amount_paid' => DB::raw("total_amount_paid + $amountToDeduct"), 'total_amount_left' => DB::raw("total_amount_left - $amountToDeduct")]);
                                $amountToDeduct = 0;
                            }
                        }
                    }

                    $totalPaidNow = DB::table('receipt_vouchers')->where('booking_id', $booking->id)->whereNull('deleted_at')->where('status', '!=', 'cancelled')->sum('amount');
                    if ($booking->status === 'pending' && $totalPaidNow >= 1100) {
                        $booking->update(['status' => 'confirmed']);
                        foreach ($booking->bookingUnits as $bu) {
                            if ($bu->propertyUnit) $bu->propertyUnit->update(['availability_status' => 'booked']);
                        }
                    }
                }

                DB::commit();

                if (!empty($generatedReceiptIds)) {
                    \App\Jobs\SendReceiptNotificationJob::dispatch($booking ? $booking->id : null, $generatedReceiptIds);
                }

                return response()->json(['status' => 'success', 'message' => 'Payment Collected Successfully!']);
            } catch (\Throwable $e) {
                DB::rollBack();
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
    // EMI REVERT HELPER FUNCTION
    // ==========================================
    private function revertEmiAmount($bookingId, $amountToRevert)
    {
        if ($amountToRevert <= 0) return;

        // Aakhiri bhari hui EMI se wapas paisa nikalenge (Reverse Order)
        $paidEmis = \App\Models\BookingEmi::where('booking_id', $bookingId)
            ->whereIn('status', ['paid', 'partial'])
            ->orderBy('installment_no', 'desc')
            ->get();

        foreach ($paidEmis as $emi) {
            if ($amountToRevert <= 0) break;

            $paidAmountInThisEmi = (float) $emi->amount_paid;

            if ($amountToRevert >= $paidAmountInThisEmi) {
                // Poori EMI wapas pending me jayegi
                $emi->update([
                    'amount_paid' => 0,
                    'amount_left' => (float) $emi->emi_amount,
                    'status' => 'pending',
                ]);
                
                // Keep the total calculation raw logic separate but updated
                \Illuminate\Support\Facades\DB::table('booking_emis')
                    ->where('id', $emi->id)
                    ->update([
                        'total_amount_paid' => \Illuminate\Support\Facades\DB::raw("GREATEST(0, total_amount_paid - $paidAmountInThisEmi)"),
                        'total_amount_left' => \Illuminate\Support\Facades\DB::raw("total_amount_left + $paidAmountInThisEmi"),
                    ]);

                $amountToRevert -= $paidAmountInThisEmi;
            } else {
                // Partial revert hoga
                $emi->update([
                    'amount_paid' => (float) $emi->amount_paid - $amountToRevert,
                    'amount_left' => (float) $emi->amount_left + $amountToRevert,
                    'status' => 'partial',
                ]);
                
                \Illuminate\Support\Facades\DB::table('booking_emis')
                    ->where('id', $emi->id)
                    ->update([
                        'total_amount_paid' => \Illuminate\Support\Facades\DB::raw("GREATEST(0, total_amount_paid - $amountToRevert)"),
                        'total_amount_left' => \Illuminate\Support\Facades\DB::raw("total_amount_left + $amountToRevert"),
                    ]);

                $amountToRevert = 0;
            }
        }
    }
    
    // ==========================================
    // BOOKING DETAILS & EMI MATH ENGINE
    // ==========================================
 public function getBookingDetails($id)
{
    try {
        // ==========================================
        // CASE 1: DIRECT CUSTOMER (Bina Booking Ke)
        // ==========================================
        if (str_starts_with((string)$id, 'CUST_')) {
            $customerId = (int) str_replace('CUST_', '', $id);
            $customer = \App\Models\Customer::findOrFail($customerId);

            $totalPaidAll = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('customer_id', $customerId)->whereNull('booking_id')
                ->whereNotIn('receipt_type', ['Penalty', 'Offer'])
                ->sum('amount');

            $totalPaidPrincipal = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('customer_id', $customerId)->whereNull('booking_id')
                ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
                ->sum('amount');

            $hasAdmission = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('customer_id', $customerId)->where('receipt_type', 'Admission')
                ->exists();

            $currentPassbook = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('customer_id', $customerId)
                ->whereNotNull('passbook_no')->where('passbook_no', '!=', '')
                ->value('passbook_no');

            $maxReceiptNo = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('company_id', $customer->company_id)->where('branch_id', $customer->branch_id)
                ->where('receipt_type', '!=', 'Admission')
                ->max(DB::raw('CAST(receipt_no AS UNSIGNED)')) ?? 0;

            $maxAdmissionNo = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('company_id', $customer->company_id)->where('branch_id', $customer->branch_id)
                ->where('receipt_type', 'Admission')
                ->max(DB::raw('CAST(admission_no AS UNSIGNED)')) ?? 0;

               

            return response()->json([
                'status' => 'success',
                'data' => [
                    'has_booking'            => false,
                    'booking_id'             => null,
                    'customer_id'            => $customer->id,
                    'plot_details'           => 'N/A',
                    'phase_name'             => 'N/A',
                    'net_payable'            => 0,
                    'total_paid_all'         => $totalPaidAll,
                    'total_paid_principal'   => $totalPaidPrincipal,
                    'balance'                => 0,
                    'has_admission'          => $hasAdmission,
                    'pending_penalty'        => 0,
                    'unclaimed_offer'        => 0,
                    'suggested_receipt_no'   => $maxReceiptNo + 1,
                    'suggested_admission_no' => $maxAdmissionNo + 1,
                    'current_passbook_no'    => $currentPassbook,
                    'is_first_payment'       => ($totalPaidAll == 0),
                    'downpayment_amount'     => 0,
                   
                    'emis'                   => []
                ]
            ]);
        }

        // ==========================================
        // CASE 2: EXISTING BOOKING FLOW
        // ==========================================
        $booking_id = (int) str_replace('BKG_', '', (string)$id);
        $booking = \App\Models\Booking::with(['customer', 'phase', 'bookingUnits.propertyUnit', 'emiPlan', 'bookingEmis'])->findOrFail($booking_id);

        $totalPaidAll = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
            ->where('booking_id', $booking_id)
            ->whereNotIn('receipt_type', ['Penalty', 'Offer'])
            ->sum('amount');

        $totalPaidPrincipal = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
            ->where('booking_id', $booking_id)
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->sum('amount');

        $netPayable = $booking->net_payable;
        $balance = $netPayable - $totalPaidPrincipal;

        $hasAdmission = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
            ->where('booking_id', $booking_id)->where('receipt_type', 'Admission')
            ->exists();

        $pendingPenalty = DB::table('emi_penalties')
            ->where('booking_id', $booking_id)->where('status', 'pending')->sum('penalty_amount');

        $unclaimedOffer = 0;
        try {
            $specificUnclaimed = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('booking_offers')) {
                $specificUnclaimed = DB::table('booking_offers')
                    ->where('booking_id', $booking_id)->where('is_applied', false)->sum('offer_amount');
            }
            $liveGlobalOfferAmount = 0;
            $today = Carbon::today()->toDateString();
            if (\Illuminate\Support\Facades\Schema::hasTable('offer_rules')) {
                $activeOffers = DB::table('offer_rules')
                    ->where('status', 'active')
                    ->whereDate('valid_from', '<=', $today)
                    ->whereDate('valid_to', '>=', $today)->get();
                foreach ($activeOffers ?? [] as $offer) {
                    $type = strtoupper($offer->discount_type ?? 'FLAT');
                    $value = (float)($offer->discount_value ?? 0);
                    $liveGlobalOfferAmount += ($type === 'PERCENT' || $type === 'PERCENTAGE') ? ($netPayable * $value) / 100 : $value;
                }
            }
            $claimedOfferAmount = DB::table('receipt_vouchers')
                ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
                ->where('booking_id', $booking_id)->where('receipt_type', 'Offer')->sum('amount');
            $unclaimedOffer = $specificUnclaimed + max(0, $liveGlobalOfferAmount - $claimedOfferAmount);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Offer Error: " . $e->getMessage());
        }

        $plotNames = [];
        foreach ($booking->bookingUnits ?? [] as $bu) {
            if ($bu && $bu->propertyUnit) $plotNames[] = $bu->propertyUnit->unit_number;
        }
        $plotString = !empty($plotNames) ? implode(', ', $plotNames) : 'N/A';

        $maxReceiptNo = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
            ->where('company_id', $booking->company_id)->where('branch_id', $booking->branch_id)
            ->where('receipt_type', '!=', 'Admission')
            ->max(DB::raw('CAST(receipt_no AS UNSIGNED)')) ?? 0;

        $maxAdmissionNo = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')->where('status', '!=', 'cancelled')
            ->where('company_id', $booking->company_id)->where('branch_id', $booking->branch_id)
            ->where('receipt_type', 'Admission')
            ->max(DB::raw('CAST(admission_no AS UNSIGNED)')) ?? 0;

            // 🔥 YAHAN HONA CHAHIYE (CASE 2 me, jahan $booking defined hai) 🔥
        $hasExistingReceipts = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($booking) {
                $q->where('booking_id', $booking->id)
                  ->orWhere(function ($sq) use ($booking) {
                      $sq->where('customer_id', $booking->customer_id)
                         ->whereNull('booking_id');
                  });
            })
            ->exists();

        return response()->json([
            'status' => 'success',
            'data' => [
                'has_booking'            => true,
                'booking_id'             => $booking->id,
                'customer_id'            => $booking->customer_id,
                'plot_details'           => $plotString,
                'phase_name'             => $booking->phase ? $booking->phase->phase_name : 'N/A',
                'net_payable'            => $netPayable,
                'total_paid_all'         => $totalPaidAll,
                'total_paid_principal'   => $totalPaidPrincipal,
                'balance'                => $balance,
                'has_admission'          => $hasAdmission,
                'pending_penalty'        => $pendingPenalty,
                'unclaimed_offer'        => $unclaimedOffer,
                'suggested_receipt_no'   => $maxReceiptNo + 1,
                'suggested_admission_no' => $maxAdmissionNo + 1,
                'current_passbook_no'    => $booking->passbook_no,
                'is_first_payment'       => ($totalPaidAll == 0),
                'has_existing_receipts'  => $hasExistingReceipts,
                'downpayment_amount'     => $booking->downpayment_amount ?? 0,
                'emis'                   => $booking->bookingEmis,
            ]
        ]);
    } catch (\Throwable $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

 public function getPendingCustomers(\Illuminate\Http\Request $request)
{
                $companyId = $request->company_id;
                $branchId  = $request->branch_id;
                $search    = trim((string) $request->q);

                // 1. Active Bookings (Limit 20) — customer_code add kiya
                $bookingQuery = \App\Models\Booking::with('customer:id,customer_name,customer_id,customer_code')
                    ->where('status', '!=', 'cancelled');

                if ($companyId) $bookingQuery->where('company_id', $companyId);
                if ($branchId) {
                    $bookingQuery->where('branch_id', $branchId);
                } else {
                    $bookingQuery->whereNull('branch_id');
                }

                if ($search !== '') {
                    $bookingQuery->where(function ($q) use ($search) {
                        $q->where('passbook_no', 'LIKE', "%{$search}%")
                        ->orWhere('booking_number', 'LIKE', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('customer_name', 'LIKE', "%{$search}%")
                                ->orWhere('customer_id', 'LIKE', "%{$search}%")
                                ->orWhere('customer_code', 'LIKE', "%{$search}%");
                        });
                    });
                }

                $bookings = $bookingQuery->latest()->limit(20)->get();
                $bookedCustomerIds = $bookings->pluck('customer_id')->unique()->toArray();

                // 2. Direct Customers (Limit 20, jinpe active booking nahi hai)
                $custQuery = \App\Models\Customer::where('status', 'active')
                    ->whereNotIn('id', $bookedCustomerIds);

                if ($companyId) $custQuery->where('company_id', $companyId);
                if ($branchId) {
                    $custQuery->where('branch_id', $branchId);
                } else {
                    $custQuery->whereNull('branch_id');
                }

                if ($search !== '') {
                    $custQuery->where(function ($q) use ($search) {
                        $q->where('customer_name', 'LIKE', "%{$search}%")
                        ->orWhere('customer_id', 'LIKE', "%{$search}%")
                        ->orWhere('customer_code', 'LIKE', "%{$search}%")
                        ->orWhereIn('id', function ($sub) use ($search) {
                            $sub->select('customer_id')
                                ->from('receipt_vouchers')
                                ->where('passbook_no', 'LIKE', "%{$search}%")
                                ->whereNull('deleted_at')
                                ->where('status', '!=', 'cancelled')
                                ->whereNotNull('customer_id');
                        });
                    });
                }

                $directCustomers = $custQuery->latest()->limit(20)->get();

                $list = [];

                foreach ($bookings as $b) {
                    $cName = $b->customer->customer_name ?? 'Unknown Customer';
                    $cCode = $b->customer->customer_code ?? ($b->customer->customer_id ?? 'N/A');
                    $list[] = [
                        'id'          => 'BKG_' . $b->id,
                        'text'        => "{$cName} ({$cCode}) [Booked]",
                        'booking_id'  => $b->id,
                        'customer_id' => $b->customer_id,
                    ];
                }

                foreach ($directCustomers as $c) {
                    $cCode = $c->customer_code ?? ($c->customer_id ?? 'N/A');
                    $list[] = [
                        'id'          => 'CUST_' . $c->id,
                        'text'        => "{$c->customer_name} ({$cCode}) [Direct]",
                        'booking_id'  => null,
                        'customer_id' => $c->id,
                    ];
                }

                return response()->json([
                    'status' => 'success',
                    'data'   => array_slice($list, 0, 20)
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

        // 🔥 Direct receipt ke liye 'project' aur 'phase' relations add kiye 🔥
        $receipt = \App\Models\ReceiptVoucher::with([
            'company',
            'branch',
            'customer',
            'project',
            'phase',
            'booking.customer',
            'booking.phase',
            'booking.project',
            'booking.bookingUnits.propertyUnit',
        ])->findOrFail($id);

        $hasFullAccess = $context->is_god
            || $this->hasModuleAdminPower($context, 'recp')
            || $this->hasModuleAdminPower($context, 'recp_dir')
            || $this->hasModuleAdminPower($context, 'receipt_voucher');

        if (!$hasFullAccess && $receipt->created_by !== $context->profile_id && $receipt->auth_signatory_id !== $context->profile_id) {
            return abort(403, 'Unauthorized Document Access.');
        }

        // Original voucher fetch
       $receipt = \App\Models\ReceiptVoucher::with(['company', 'branch', 'customer', 'booking.customer', 'booking.phase', 'booking.project', 'booking.bookingUnits.propertyUnit'])->findOrFail($id);

        if (!$context->is_god && $receipt->auth_signatory_id !== $context->profile_id) {
            return abort(403, 'Unauthorized Document Access.');
        }

        // Grouping logic (booking_id null ho toh customer_id se group karega)
        if ($receipt->receipt_no && $receipt->receipt_no != 0) {
            $groupQuery = \App\Models\ReceiptVoucher::where('company_id', $receipt->company_id)
                ->where('receipt_no', $receipt->receipt_no)
                ->whereDate('created_at', \Carbon\Carbon::parse($receipt->created_at)->toDateString())
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled');

            if ($receipt->booking_id) {
                $groupQuery->where('booking_id', $receipt->booking_id);
            } else {
                $groupQuery->where('customer_id', $receipt->customer_id)->whereNull('booking_id');
            }

            $groupedReceipts = $groupQuery->get();
            $receipt->amount = $groupedReceipts->sum('amount');
            $receipt->receipt_type = implode(' + ', $groupedReceipts->pluck('receipt_type')->unique()->toArray());
        }
            // Show Plot sirf tab jab booking ho aur >= 10% paid ho
        $showPlotPassbook = false;
        if ($receipt->booking_id && $receipt->booking) {
            $totalPaidTillNow = \App\Models\ReceiptVoucher::where('booking_id', $receipt->booking_id)
                ->where('id', '<=', $receipt->id)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->sum('amount');
            $netPayable = $receipt->booking->net_payable ?? 0;
            $showPlotPassbook = ($netPayable > 0 && $totalPaidTillNow >= ($netPayable * 0.10));
        }

        $mdName = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $receipt->managing_director_id)->value('full_name') ?: \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $receipt->managing_director_id)->value('full_name') ?: 'Managing Director';
        
        $authName = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $receipt->auth_signatory_id)->value('full_name') ?: \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $receipt->auth_signatory_id)->value('full_name') ?: \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $receipt->auth_signatory_id)->value('full_name') ?: 'Authorised Signatory';

        return view('admin.payments.print', compact('receipt', 'showPlotPassbook', 'mdName', 'authName'));
    }

  public function getPassbookData($passbook_no)
    {
        try {
            $booking = \App\Models\Booking::with([
                'customer',
                'phase',
                'bookingUnits.propertyUnit',
                'emiPlan',
                'bookingEmis' => fn($q) => $q->orderBy('installment_no', 'asc'),
            ])
                ->where('passbook_no', $passbook_no)
                ->where('status', '!=', 'cancelled')
                ->first();

            if ($booking) {
                $receipts = \App\Models\ReceiptVoucher::where('booking_id', $booking->id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('receipt_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                $netPayable = (float) ($booking->net_payable ?? 0);
                // 🔥 Admission, Penalty aur Offer exclude karke Principal Paid nikala 🔥
                $totalPaid  = (float) $receipts->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])->sum('amount');
                $balance    = max(0, $netPayable - $totalPaid);
                $emis       = $booking->bookingEmis ?? [];
            } else {
                // Direct customer fallback (bina booking ke passbook)
                $receipts = \App\Models\ReceiptVoucher::where('passbook_no', $passbook_no)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('receipt_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                if ($receipts->isEmpty()) {
                    return response()->json(['status' => 'error', 'message' => 'Passbook not found or no active receipts.']);
                }

                $netPayable = 0;
                $totalPaid  = (float) $receipts->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])->sum('amount');
                $balance    = 0;
                $emis       = [];
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'passbook_no' => $passbook_no,
                    'booking'     => $booking,
                    'financials'  => [
                        'net_payable' => $netPayable,
                        'total_paid'  => $totalPaid,
                        'balance'     => $balance,
                    ],
                    'receipts'    => $receipts,
                    'emis'        => $emis,
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

public function getFormDependencies(Request $request)
    {
        try {
            $context = $this->getGlobalContext();
            $companyId = $request->company_id;
            $branchId = in_array($request->branch_id, ['HO', 'null', '', null], true) ? null : $request->branch_id;
            
            $initiators = [];
            
            // Admin ko sirf wo employees dikhenge jo hierarchy table me 'base_person_id' bane hain
            if ($context->is_god) {
                $mappings = \Illuminate\Support\Facades\DB::table('voucher_signatory_hierarchies')
                    ->where('module', 'receipt_voucher')
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId)
                    ->whereIn('base_role', ['prepared_by', 'approved_by']) // 🔥 FIX: Consider both roles
                    ->select('base_person_id')
                    ->distinct()
                    ->get();
                    
                foreach ($mappings as $map) {
                    $name = $this->getPersonName($map->base_person_id);
                    $initiators[] = ['id' => $map->base_person_id, 'display' => $name . ' (' . $map->base_person_id . ')'];
                }
            }

            $profileName = $this->getPersonName($context->profile_id);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'is_god' => $context->is_god,
                    'profile_id' => $context->profile_id,
                    'profile_name' => $profileName,
                    'initiators' => $initiators
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    
    // Helper used for fetching names across roles
    private function getPersonName($id)
    {
        $name = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $id)->value('full_name');
        if ($name) return $name;
        $name = \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $id)->value('full_name');
        if ($name) return $name;
        $name = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $id)->value('full_name');
        return $name ?: $id; 
    }

    public function getSignatoryForEmployee(Request $request) 
    {
        $empId = $request->employee_id; 
        $companyId = $request->company_id;
        $branchId = in_array($request->branch_id, ['HO', 'null', '', null], true) ? null : $request->branch_id;
        
        $mappings = \Illuminate\Support\Facades\DB::table('voucher_signatory_hierarchies')
                    ->where('module', 'receipt_voucher')
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId)
                    ->where('base_person_id', $empId)
                    // 🔥 FIX: Check both base roles, kyunki receipt me 'approved_by' aur debit me 'prepared_by' use hota hai
                    ->whereIn('base_role', ['prepared_by', 'approved_by']) 
                    ->get();

        $authSignatory = null;

        foreach ($mappings as $map) {
            if (strtoupper($map->target_role) === 'AUTHORIZED SIGNATORY' || $map->target_role === 'authorized_signatory') {
                $targetId = $map->target_person_id;
                $name = $this->getPersonName($targetId);
                $authSignatory = ['id' => $targetId, 'name' => $name . ' (' . $targetId . ')'];
                break; // Hame sirf Checker / Auth Signatory chahiye
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'mapped_auth_signatory' => $authSignatory
            ]
        ]);
    }

 
  public function sendCashOtp(Request $request)
{
    $authSignatoryId = $request->auth_signatory_id;
    $amount = $request->amount;
    $companyId = $request->company_id;
    $customerId = $request->customer_id;

    if (!$customerId) {
        return response()->json(['status' => 'error', 'message' => 'Customer not selected.']);
    }

    $email = DB::table('adm_regist')->where('member_id', $authSignatoryId)->value('email');
    $signatoryName = DB::table('adm_regist')->where('member_id', $authSignatoryId)->value('full_name');

    if (!$email) {
        $email = DB::table('super_admins')->where('ceo_id', $authSignatoryId)->value('email');
        $signatoryName = DB::table('super_admins')->where('ceo_id', $authSignatoryId)->value('full_name');
    }

    if (!$email) return response()->json(['status' => 'error', 'message' => 'Signatory email not found. Cannot process Cash.']);

    $companyName = \App\Models\Company::where('id', $companyId)->value('company_name') ?? 'Our Company';
    $otp = rand(100000, 999999);

    // 🔥 FIX: Cache me store kiya (15 mins expiry) — bina booking_id ke bhi chalega 🔥
    \Illuminate\Support\Facades\Cache::put("cash_otp_cust_{$customerId}", $otp, now()->addMinutes(15));

    try {
        // Mail::to($email)->send(new CashPaymentOtpMail($otp, $companyName, $signatoryName, $amount));
       return response()->json([
    'status'  => 'success',
    'message' => 'OTP sent successfully to mapped Official ID.',
    'otp'     => $otp // 🔥 Temporary: purani entries ke liye screen par dikhega
        ]);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("OTP Mail Error: " . $e->getMessage());
                return response()->json(['status' => 'error', 'message' => 'Failed to send OTP email. Please check SMTP settings.']);
            }
}

public function verifyCashOtp(Request $request)
{
    $customerId = $request->customer_id;
    $otp = $request->otp;

    $cachedOtp = \Illuminate\Support\Facades\Cache::get("cash_otp_cust_{$customerId}");

    if ($cachedOtp && $cachedOtp == $otp) {
        \Illuminate\Support\Facades\Cache::forget("cash_otp_cust_{$customerId}");
        return response()->json(['status' => 'success']);
    }

    return response()->json(['status' => 'error', 'message' => 'Invalid or Expired OTP']);
}

    // ==========================================
    // SMART OFFERS FETCH ENGINE
    // ==========================================
    public function getActiveGlobalOffers()
    {
        try {
            $today = \Carbon\Carbon::today()->toDateString();
            
            // Offers table se active aur valid date wala offer nikalna
            $offer = \Illuminate\Support\Facades\DB::table('offers')
                ->where('status', 'active')
                ->whereDate('date_from', '<=', $today)
                ->whereDate('date_to', '>=', $today)
                ->first();

            if ($offer) {
                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'offer_id' => $offer->id,
                        'offer_name' => $offer->offer_name,
                        'offer_code' => $offer->offer_code,
                        'offer_amount' => $offer->offer_amount
                    ]
                ]);
            }

            return response()->json(['status' => 'error', 'message' => 'No active offers found']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

   // 1. Fetch Single Data
    public function show($id)
    {
        $voucher = \App\Models\ReceiptVoucher::with(['company', 'customer', 'booking.customer'])->findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $voucher]);
    }

    // 2. Update Details
    public function updateReceipt(Request $request, $id)
    {
        $request->validate([
            'amount'       => 'required|numeric|min:0',
            'receipt_date' => 'required|date',
            'payment_mode' => 'required|string',
            'receipt_no'   => 'nullable|integer',
            'admission_no' => 'nullable|integer',
            'passbook_no'  => 'nullable|string',
            'sender_bank'  => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $voucher = \App\Models\ReceiptVoucher::findOrFail($id);
            $oldPassbook = trim((string) $voucher->passbook_no);
            $newPassbook = trim((string) $request->passbook_no);

            // Agar naya passbook_no dala hai YA purana change kiya hai
            if ($newPassbook !== '' && $newPassbook !== $oldPassbook) {
                $companyId = $voucher->company_id;

                // 1. Uniqueness check (current booking/customer ko chhod kar)
                $existsBkg = DB::table('bookings')
                    ->where('company_id', $companyId)
                    ->where('passbook_no', $newPassbook)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->when($voucher->booking_id, fn($q) => $q->where('id', '!=', $voucher->booking_id))
                    ->exists();

                $existsRec = DB::table('receipt_vouchers')
                    ->where('company_id', $companyId)
                    ->where('passbook_no', $newPassbook)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->when($voucher->booking_id, fn($q) => $q->where(fn($sq) => $sq->where('booking_id', '!=', $voucher->booking_id)->orWhereNull('booking_id')))
                    ->when(!$voucher->booking_id, fn($q) => $q->where('customer_id', '!=', $voucher->customer_id))
                    ->exists();

                if ($existsBkg || $existsRec) {
                    DB::rollBack();
                    return response()->json(['status' => 'error', 'message' => 'This Passbook No. already exists for this company.'], 422);
                }

                // 2. Sirf isi booking (ya direct customer) ke saare receipts & booking sync karein
                if ($voucher->booking_id) {
                    DB::table('bookings')
                        ->where('id', $voucher->booking_id)
                        ->update(['passbook_no' => $newPassbook]);

                    DB::table('receipt_vouchers')
                        ->where('booking_id', $voucher->booking_id)
                        ->whereNull('deleted_at')
                        ->update(['passbook_no' => $newPassbook]);
                } elseif ($voucher->customer_id) {
                    DB::table('receipt_vouchers')
                        ->where('customer_id', $voucher->customer_id)
                        ->whereNull('booking_id')
                        ->whereNull('deleted_at')
                        ->update(['passbook_no' => $newPassbook]);
                }

                
            }

            $finalPassbook = $newPassbook !== '' ? $newPassbook : $oldPassbook;

            // 🔥 Passbook hai toh customer_id hamesha sync hoga (chahe edit me passbook change kiya ho ya nahi) 🔥
            if ($finalPassbook !== '') {
                $this->syncCustomerIdWithPassbook($voucher->company_id, $finalPassbook, $voucher->customer_id, $voucher->booking_id);
            }

            // 4. Current receipt update karein
            $voucher->update([
                'amount'       => $request->amount,
                'receipt_no'   => $request->receipt_no,
                'admission_no' => $request->admission_no,
                'passbook_no'  => $newPassbook !== '' ? $newPassbook : $voucher->passbook_no,
                'receipt_date' => $request->receipt_date,
                'payment_mode' => $request->payment_mode,
                'sender_bank'  => $request->sender_bank,
                'bank_name'    => $request->bank_name,
                'chq_no'       => $request->chq_no,
                'chq_date'     => $request->chq_date,
            ]);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Receipt Details Updated Successfully!']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

   public function checkUniqueField(Request $request)
    {
        $companyId  = $request->company_id;
        $field      = $request->field;
        $value      = trim((string) $request->value);
        $bookingId  = $request->booking_id;
        $customerId = $request->customer_id;

        if (!$companyId || !$value || !in_array($field, ['admission_no', 'receipt_no', 'passbook_no'])) {
            return response()->json(['exists' => false]);
        }

        $recQuery = DB::table('receipt_vouchers')
            ->where('company_id', $companyId)
            ->where($field, $value)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled');

        if ($field === 'passbook_no') {
            if ($bookingId) {
                $recQuery->where(fn($q) => $q->where('booking_id', '!=', $bookingId)->orWhereNull('booking_id'));
            } elseif ($customerId) {
                $recQuery->where('customer_id', '!=', $customerId);
            }
        }

        $exists = $recQuery->exists();

        if (!$exists && $field === 'passbook_no') {
            $bkgQuery = DB::table('bookings')
                ->where('company_id', $companyId)
                ->where('passbook_no', $value)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled');

            if ($bookingId) {
                $bkgQuery->where('id', '!=', $bookingId);
            }
            $exists = $bkgQuery->exists();
        }

        return response()->json(['exists' => $exists]);
    }


private function revertPassbookIfNoActiveReceipts($customerId, $bookingId = null)
    {
        // 1. Agar booking_id hai aur us booking ki koi active receipt with passbook nahi bachi -> booking ka passbook_no null karein
        if ($bookingId) {
            $hasActiveBookingPassbook = DB::table('receipt_vouchers')
                ->where('booking_id', $bookingId)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->exists();

            if (!$hasActiveBookingPassbook) {
                DB::table('bookings')->where('id', $bookingId)->update(['passbook_no' => null]);
            }
        }

        // 2. Agar customer ki koi bhi active receipt with passbook nahi bachi -> customer_id wapas -REG/ karein
        if ($customerId) {
            $hasAnyActivePassbook = DB::table('receipt_vouchers')
                ->where('customer_id', $customerId)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->exists();

            if (!$hasAnyActivePassbook) {
                $customer = \App\Models\Customer::find($customerId);
                if ($customer && !str_contains($customer->customer_id, '-REG/')) {
                    $company = \App\Models\Company::find($customer->company_id);
                    $compCode = $company ? $company->company_code : explode('-', $customer->customer_id)[0];

                    // Highest -REG/ sequence nikal kar naya REG ID banayein
                    $regIds = \App\Models\Customer::withTrashed()
                        ->where('company_id', $customer->company_id)
                        ->where('customer_id', 'LIKE', "{$compCode}-REG/%")
                        ->pluck('customer_id');

                    $maxSeq = 0;
                    foreach ($regIds as $rid) {
                        if (preg_match('/(\d+)$/', $rid, $m)) {
                            $num = (int) $m[1];
                            if ($num > $maxSeq) $maxSeq = $num;
                        }
                    }

                    $oldCustId = $customer->customer_id;
                    $newRegId  = "{$compCode}-REG/" . str_pad($maxSeq + 1, 3, '0', STR_PAD_LEFT);

                    DB::table('customers')->where('id', $customer->id)->update(['customer_id' => $newRegId]);
                    DB::table('customer_records')->where('customer_id', $oldCustId)->update(['customer_id' => $newRegId]);
                }
            }
        }
    }

private function syncCustomerIdWithPassbook($companyId, $passbookNo, $customerId = null, $bookingId = null)
    {
        $passbookNo = trim((string) $passbookNo);
        if ($passbookNo === '') return;

        // Agar receipt par customer_id null hai, toh booking se nikaalein
        if (!$customerId && $bookingId) {
            $customerId = DB::table('bookings')->where('id', $bookingId)->value('customer_id');
        }
        if (!$customerId) return;

        $customer = \App\Models\Customer::find($customerId);
        if (!$customer) return;

        $company   = \App\Models\Company::find($companyId ?: $customer->company_id);
        $compCode  = $company ? $company->company_code : explode('-', (string) $customer->customer_id)[0];
        $newCustId = $compCode . '-' . $passbookNo;
        $oldCustId = (string) $customer->customer_id;

        if ($oldCustId !== $newCustId) {
            DB::table('customers')->where('id', $customer->id)->update(['customer_id' => $newCustId]);
            if ($oldCustId !== '') {
                DB::table('customer_records')->where('customer_id', $oldCustId)->update(['customer_id' => $newCustId]);
            }
        }
    }

}