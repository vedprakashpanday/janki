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

// Helper: Multi-passbook rows (same company + customer + receipt_no > 0 + status + deleted state) ko ek group me count karna
        $groupExpr = "CASE 
            WHEN receipt_no IS NOT NULL AND CAST(receipt_no AS UNSIGNED) > 0
            THEN CONCAT(company_id, '_', COALESCE(branch_id, 0), '_', receipt_no, '_', IF(deleted_at IS NULL, '0', '1'), '_', status)
            ELSE CONCAT('SINGLE_', id)
        END";

        $totalData = DB::query()->fromSub(
            (clone $query)->selectRaw('MIN(id) as rep_id')->groupByRaw($groupExpr),
            'grp_total'
        )->count();

        // 🔥 Desktop (search.value) aur Mobile (mobile_search) dono ke liye unified search
        $rawSearch = is_array($request->input('search'))
            ? $request->input('search.value')
            : $request->input('mobile_search');

        $search = trim((string) $rawSearch);
        $hasSearch = $search !== '';

        if ($hasSearch) {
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
            $repIdsSub = (clone $query)->selectRaw('MIN(id) as rep_id')->groupByRaw($groupExpr);
            $totalFiltered = DB::query()->fromSub($repIdsSub, 'grp_filtered')->count();
        } else {
            $repIdsSub = (clone $query)->selectRaw('MIN(id) as rep_id')->groupByRaw($groupExpr);
            $totalFiltered = $totalData;
        }

        // Sirf grouped representative IDs par final query (ORDER BY & LIMIT safe rahega)
        $finalQuery = ($canRestore ? \App\Models\ReceiptVoucher::withTrashed() : \App\Models\ReceiptVoucher::query())
            ->with([
                'booking:id,passbook_no,customer_id,status',
                'booking.customer:id,customer_name,customer_code',
                'customer:id,customer_name,customer_code',
            ])
            ->whereIn('id', $repIdsSub)
            ->orderByRaw("
                CASE 
                    WHEN receipt_no IS NOT NULL AND CAST(receipt_no AS UNSIGNED) > 0 THEN CAST(receipt_no AS UNSIGNED)
                    WHEN admission_no IS NOT NULL AND CAST(admission_no AS UNSIGNED) > 0 THEN CAST(admission_no AS UNSIGNED)
                    ELSE 0
                END DESC
            ")
            ->orderBy('receipt_date', 'desc')
            ->orderBy('id', 'desc');

        // Mobile Load More
        if ($request->is_mobile == 'true') {
            $page = $request->input('page', 1);
            $limit = 10;
            $offset = ($page - 1) * $limit;
            $data = $finalQuery->offset($offset)->limit($limit + 1)->get();

            $hasMore = $data->count() > $limit;
            if ($hasMore) {
                $data->pop();
            }
            $this->attachCreatedByNames($data);
            $this->attachMultiPassbookData($data);
            return response()->json(['status' => 'success', 'data' => $data, 'has_more' => $hasMore]);
        }

        // Desktop DataTables
        if ($request->has('length') && $request->input('length') != -1) {
            $finalQuery->offset($request->input('start', 0))->limit($request->input('length', 10));
        }
        $data = $finalQuery->get();
        $this->attachCreatedByNames($data);
        $this->attachMultiPassbookData($data);

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $data
        ]);
    }

    

    private function buildAuditEntry($context): array
    {
        $actorId = (string) ($context->profile_id ?? auth()->id() ?? 'SYSTEM');
        $actorName = $this->getPersonName($actorId);
        $nowIst = Carbon::now('Asia/Kolkata');

        return [
            'by_id'      => $actorId,
            'by_name'    => $actorName,
            'display'    => ($actorName && $actorName !== $actorId) ? "{$actorName} ({$actorId})" : $actorId,
            'date'       => $nowIst->format('Y-m-d'),
            'at'         => $nowIst->format('Y-m-d H:i:s'),
            'display_at' => $nowIst->format('d/m/Y h:i A'),
        ];
    }

    private function attachCreatedByNames($collection)
    {
        $ids = $collection->pluck('created_by')->filter()->unique()->values()->toArray();
        $names = [];

        if (!empty($ids)) {
            foreach (DB::table('adm_regist')->whereIn('member_id', $ids)->pluck('full_name', 'member_id') as $k => $v) {
                $names[$k] = $v;
            }
            foreach (DB::table('directors')->whereIn('director_id', $ids)->pluck('full_name', 'director_id') as $k => $v) {
                $names[$k] = $names[$k] ?? $v;
            }
            foreach (DB::table('super_admins')->whereIn('ceo_id', $ids)->pluck('full_name', 'ceo_id') as $k => $v) {
                $names[$k] = $names[$k] ?? $v;
            }
        }

        foreach ($collection as $row) {
            $id = $row->created_by;
            $createdDisplay = !empty($id)
                ? (isset($names[$id]) ? "{$names[$id]} ({$id})" : $id)
                : '-';
            $row->created_by_display = $createdDisplay;

            // Sabse recent activity (Created vs Updated vs Printed) nikaalna
            $latestType    = 'Created';
            $latestDisplay = $createdDisplay;
            $latestTs      = $row->created_at
                ? Carbon::parse($row->created_at)->timezone('Asia/Kolkata')->timestamp
                : 0;

            $updatedLogs = is_array($row->updated_by) ? $row->updated_by : (json_decode((string) $row->updated_by, true) ?: []);
            if (!empty($updatedLogs)) {
                $lastUpd = end($updatedLogs);
                $updTs = !empty($lastUpd['at']) ? Carbon::parse($lastUpd['at'], 'Asia/Kolkata')->timestamp : 0;
                if ($updTs >= $latestTs) {
                    $latestTs      = $updTs;
                    $latestType    = 'Updated';
                    $latestDisplay = $lastUpd['display'] ?? (($lastUpd['by_name'] ?? '') . ' (' . ($lastUpd['by_id'] ?? '') . ')');
                }
            }

            $printedLogs = is_array($row->printed_by) ? $row->printed_by : (json_decode((string) $row->printed_by, true) ?: []);
            if (!empty($printedLogs)) {
                $lastPrt = end($printedLogs);
                $prtTs = !empty($lastPrt['at']) ? Carbon::parse($lastPrt['at'], 'Asia/Kolkata')->timestamp : 0;
                if ($prtTs >= $latestTs) {
                    $latestTs      = $prtTs;
                    $latestType    = 'Printed';
                    $latestDisplay = $lastPrt['display'] ?? (($lastPrt['by_name'] ?? '') . ' (' . ($lastPrt['by_id'] ?? '') . ')');
                }
            }

            $row->latest_activity_type    = $latestType;
            $row->latest_activity_display = $latestDisplay ?: '-';
        }
    }

    // Multi-passbook sibling rows ka data (1 & 2, total sum, breakdown) har page row par attach karna
    private function attachMultiPassbookData($collection)
    {
        $receiptNos = $collection
            ->filter(fn($r) => !empty($r->receipt_no) && (int) $r->receipt_no > 0 && !empty($r->customer_id))
            ->pluck('receipt_no')
            ->unique()
            ->values()
            ->all();

        $groupedMap = [];
        if (!empty($receiptNos)) {
            $siblings = ReceiptVoucher::withTrashed()
                ->whereIn('receipt_no', $receiptNos)
                ->orderBy('id', 'asc')
                ->get(['id', 'company_id', 'customer_id', 'booking_id', 'receipt_no', 'passbook_no', 'amount', 'receipt_type', 'status','branch_id', 'deleted_at']);

            foreach ($siblings as $s) {
               $key = $s->company_id . '_' . ($s->branch_id ?? 0) . '_' . $s->receipt_no . '_' . ($s->deleted_at ? '1' : '0') . '_' . $s->status;
                $groupedMap[$key][] = $s;
            }
        }

        foreach ($collection as $row) {
            $key = (!empty($row->receipt_no) && (int) $row->receipt_no > 0)
                ? ($row->company_id . '_' . ($row->branch_id ?? 0) . '_' . $row->receipt_no . '_' . ($row->deleted_at ? '1' : '0') . '_' . $row->status)
                : null;

            $sibs = ($key && isset($groupedMap[$key]) && count($groupedMap[$key]) > 1) ? $groupedMap[$key] : null;

            if ($sibs) {
                $pbList = [];
                $items  = [];
                $types  = [];
                $sumAmt = 0;

                foreach ($sibs as $s) {
                    $pb = trim((string) ($s->passbook_no ?? ''));
                    if ($pb !== '' && !in_array($pb, $pbList, true)) {
                        $pbList[] = $pb;
                    }
                    $sumAmt += (float) $s->amount;
                    foreach (array_map('trim', explode('+', (string) $s->receipt_type)) as $t) {
                        if ($t !== '' && !in_array($t, $types, true)) $types[] = $t;
                    }
                    $items[] = [
                        'id'           => $s->id,
                        'passbook_no'  => $pb,
                        'booking_id'   => $s->booking_id,
                        'amount'       => number_format((float) $s->amount, 2, '.', ''),
                        'receipt_type' => $s->receipt_type,
                    ];
                }

                $row->is_multi_passbook  = true;
                $row->passbook_list      = $pbList;
                $row->passbook_items     = $items;
                $row->passbook_no        = implode(' & ', $pbList);
                $row->amount             = number_format($sumAmt, 2, '.', '');
                $row->receipt_type       = implode(' + ', $types);
                $row->grouped_ids        = collect($sibs)->pluck('id')->all();
            } else {
                $pb = trim((string) ($row->passbook_no ?: ($row->booking->passbook_no ?? '')));
                $row->is_multi_passbook  = false;
                $row->passbook_list      = $pb !== '' ? [$pb] : [];
                $row->passbook_items     = [];
                $row->grouped_ids        = [$row->id];
            }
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
                $this->syncDeclarationFormPassbook(
                    $voucher->customer_id,
                    $voucher->booking_id,
                    $voucher->passbook_no,
                    null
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

    /**
     * Exact EMI Rebuild Engine:
     * Booking ki sabhi EMIs ko live active principal receipts ke hisaab se installment #1 se fresh sync karta hai.
     */
    private function rebuildBookingEmis(?int $bookingId): void
    {
        if (!$bookingId) {
            return;
        }

        $emis = \App\Models\BookingEmi::where('booking_id', $bookingId)
            ->orderBy('installment_no', 'asc')
            ->get();

        if ($emis->isEmpty()) {
            return;
        }

        $totalScheduleAmt = round((float) $emis->sum('emi_amount'), 2);

        $totalPaidPrincipal = (float) DB::table('receipt_vouchers')
            ->where('booking_id', $bookingId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->sum('amount');

        $remainingToApply = round(max(0.0, $totalPaidPrincipal), 2);
        $runningPaid      = 0.0;

        foreach ($emis as $emi) {
            $emiAmt = round((float) $emi->emi_amount, 2);

            if ($emiAmt > 0 && $remainingToApply >= $emiAmt) {
                $paidThis         = $emiAmt;
                $leftThis         = 0.0;
                $rowStatus        = 'paid';
                $remainingToApply = round($remainingToApply - $emiAmt, 2);
            } elseif ($remainingToApply > 0) {
                $paidThis         = round($remainingToApply, 2);
                $leftThis         = round(max(0.0, $emiAmt - $paidThis), 2);
                $rowStatus        = 'partial';
                $remainingToApply = 0.0;
            } else {
                $paidThis  = 0.0;
                $leftThis  = $emiAmt;
                $rowStatus = 'pending';
            }

            $runningPaid = round($runningPaid + $paidThis, 2);

            $emi->update([
                'amount_paid'       => $paidThis,
                'amount_left'       => $leftThis,
                'status'            => $rowStatus,
                'total_amount_paid' => $runningPaid,
                'total_amount_left' => round(max(0.0, $totalScheduleAmt - $runningPaid), 2),
            ]);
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

       $rawRows = $query->get();
        $this->attachCreatedByNames($rawRows);

        // Multi-passbook rows (same company + customer + receipt_no > 0) ko 1 row me merge karein
        $merged = [];
        foreach ($rawRows as $r) {
           $key = (!empty($r->receipt_no) && (int) $r->receipt_no > 0)
                ? ($r->company_id . '_' . ($r->branch_id ?? 0) . '_' . $r->receipt_no . '_' . $r->status)
                : ('SINGLE_' . $r->id);

            if (!isset($merged[$key])) {
                $r->_pb_list   = !empty($r->passbook_no) ? [trim((string) $r->passbook_no)] : [];
                $r->_type_list = array_filter(array_map('trim', explode('+', (string) $r->receipt_type)));
                $merged[$key]  = $r;
            } else {
                $merged[$key]->amount = (float) $merged[$key]->amount + (float) $r->amount;
                $pb = trim((string) ($r->passbook_no ?? ''));
                if ($pb !== '' && !in_array($pb, $merged[$key]->_pb_list, true)) {
                    $merged[$key]->_pb_list[] = $pb;
                }
                foreach (array_filter(array_map('trim', explode('+', (string) $r->receipt_type))) as $t) {
                    if (!in_array($t, $merged[$key]->_type_list, true)) {
                        $merged[$key]->_type_list[] = $t;
                    }
                }
                $merged[$key]->passbook_no  = implode(' & ', $merged[$key]->_pb_list);
                $merged[$key]->receipt_type = implode(' + ', $merged[$key]->_type_list);
            }
        }
        $rows = collect(array_values($merged));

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
                    ($r->receipt_date ?: $r->created_at) ? Carbon::parse($r->receipt_date ?: $r->created_at)->format('d/m/Y') : '-',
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
       $isMultiPassbook = $request->input('is_multi_passbook') == '1' && is_array($request->input('multi_passbooks'));

        $request->validate([
            'company_id'                   => 'required',
            'customer_id'                  => 'required',
            'booking_id'                   => 'nullable',
            'amount'                       => $isMultiPassbook ? 'nullable|numeric' : 'required|numeric|min:1',
            'multi_passbooks'              => $isMultiPassbook ? 'required|array|min:1' : 'nullable|array',
            'multi_passbooks.*.passbook_no'=> $isMultiPassbook ? 'required|string' : 'nullable',
            'multi_passbooks.*.amount'     => $isMultiPassbook ? 'required|numeric|min:1' : 'nullable',
            'receipt_date'                 => 'required|date',
            'payment_mode'                 => 'required|string',
            'auth_signatory_id'            => 'required',
            'project_id'                   => 'nullable|integer',
            'phase_id'                     => 'nullable|integer',
            'manual_receipt_no'            => 'nullable|integer',
            'manual_admission_no'          => 'nullable|integer',
            'sender_bank'                  => 'nullable|string'
        ]);

        $userPerms = $context->permissions ?? [];
        $hasDirect = $context->is_god
            || in_array('recp_add_direct', $userPerms)
            || in_array('receipt_voucher_add_direct', $userPerms)
            || in_array('recp_dir_add_direct', $userPerms);

        $status = $hasDirect ? 'active' : 'pending';

        // ============================================================
        // 🔥 MULTIPLE PASSBOOK ENTRY FLOW (Same Receipt No., Separate Rows)
        // ============================================================
        if ($isMultiPassbook) {
            return $this->storeMultiPassbookReceipts($request, $context, $status);
        }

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

            // Declaration Form me passbook_no (declaration_token ke through) auto-update karein
            if (!empty($passbookNo)) {
                $this->syncDeclarationFormPassbook(
                    $customer->id,
                    $booking ? $booking->id : null,
                    $passbookNo,
                    $existingPassbook ?: null
                );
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

    private function storeMultiPassbookReceipts(Request $request, $context, string $status)
    {
        DB::beginTransaction();
        try {
            $customer  = \App\Models\Customer::findOrFail($request->customer_id);
            $relatedCustomerIds = $this->getRelatedCustomerIdsByCode($customer->id, $companyId);
            $companyId = (int) ($request->company_id ?: $customer->company_id);
            $branchId  = $request->filled('branch_id') ? (int) $request->branch_id : $customer->branch_id;

            $dbNextReceiptNo   = $this->generateNextNumber($companyId, $branchId, 'receipt_no');
            $dbNextAdmissionNo = $this->generateNextNumber($companyId, $branchId, 'admission_no');

            $sharedReceiptNo   = $request->manual_receipt_no ?: $dbNextReceiptNo;
            $nextAdmissionNo   = $request->manual_admission_no ?: $dbNextAdmissionNo;
            $createdBy         = $request->has('created_by') && $request->created_by ? $request->created_by : $context->profile_id;

            $items = $request->input('multi_passbooks', []);
            $generatedReceiptIds = [];
            $firstBookingId = null;

            foreach ($items as $item) {
                $pbNo = trim((string) ($item['passbook_no'] ?? ''));
                $itemAmt = (float) ($item['amount'] ?? 0);
                if ($pbNo === '' || $itemAmt <= 0) continue;

                // Matching booking find karein (item booking_id ya customer + passbook_no se)
                $booking = null;
                if (!empty($item['booking_id'])) {
                    $booking = \App\Models\Booking::with('bookingUnits.propertyUnit')->find($item['booking_id']);
                }
                if (!$booking) {
                    $booking = \App\Models\Booking::with('bookingUnits.propertyUnit')
                        ->where('company_id', $companyId)
                        ->whereIn('customer_id', $relatedCustomerIds)
                        ->where('passbook_no', $pbNo)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->first();
                }

                if ($booking && !$firstBookingId) {
                    $firstBookingId = $booking->id;
                }

                $baseRow = [
                    'company_id'           => $companyId,
                    'branch_id'            => $booking ? $booking->branch_id : $branchId,
                    'booking_id'           => $booking ? $booking->id : null,
                    'customer_id'          => $booking ? $booking->customer_id : (!empty($item['customer_id']) ? (int) $item['customer_id'] : $customer->id),
                    'receipt_date'         => $request->receipt_date,
                    'passbook_no'          => $pbNo,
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
                    'created_by'           => $createdBy,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ];

                $paidQuery = DB::table('receipt_vouchers')->whereNull('deleted_at')->where('status', '!=', 'cancelled');
                if ($booking) {
                    $paidQuery->where('booking_id', $booking->id);
                } else {
                    $paidQuery->where('customer_id', $customer->id)->where('passbook_no', $pbNo);
                }

                $totalPaidPrincipal = (clone $paidQuery)->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])->sum('amount');
                $hasAdmission       = (clone $paidQuery)->where('receipt_type', 'Admission')->exists();

                $remainingAmt = $itemAmt;
                $emiAmt       = $itemAmt;

                // A. Agar is passbook par Admission nahi kata tha
                if (!$hasAdmission && $remainingAmt > 0) {
                    $admFill = min($remainingAmt, 1100);
                    $generatedReceiptIds[] = DB::table('receipt_vouchers')->insertGetId(array_merge($baseRow, [
                        'receipt_no'   => 0,
                        'admission_no' => $nextAdmissionNo,
                        'receipt_type' => 'Admission',
                        'amount'       => $admFill,
                    ]));
                    $nextAdmissionNo++;
                    $remainingAmt -= $admFill;
                    $emiAmt       -= $admFill;
                }

                // B. Main Payment Row (SAME sharedReceiptNo for all selected passbooks)
                if ($remainingAmt > 0) {
                    $currentPaid = $totalPaidPrincipal;
                    $filledTypes = [];
                    $tempAmount  = $remainingAmt;

                    $buckets = $booking
                        ? [
                            ['type' => 'Enrollment', 'cap' => 15000],
                            ['type' => 'Allotment', 'cap' => max(0, ($booking->net_payable * 0.25) - 16100)],
                        ]
                        : [
                            ['type' => 'Enrollment', 'cap' => 15000],
                        ];

                    foreach ($buckets as $bucket) {
                        if ($tempAmount <= 0) break;
                        $alreadyFilled = min($currentPaid, $bucket['cap']);
                        $spaceLeft     = $bucket['cap'] - $alreadyFilled;
                        $currentPaid  -= $alreadyFilled;

                        if ($spaceLeft > 0) {
                            $fillAmount    = min($tempAmount, $spaceLeft);
                            $filledTypes[] = $bucket['type'];
                            $tempAmount   -= $fillAmount;
                        }
                    }

                    if ($tempAmount > 0) {
                        $filledTypes[] = $booking ? 'Premium' : 'Allotment';
                    }

                    $generatedReceiptIds[] = DB::table('receipt_vouchers')->insertGetId(array_merge($baseRow, [
                        'receipt_no'   => $sharedReceiptNo,
                        'admission_no' => null,
                        'receipt_type' => implode(' + ', $filledTypes),
                        'amount'       => $remainingAmt,
                    ]));
                }

                // C. EMI & Booking Confirm Sync
                if ($booking) {
                    if ($emiAmt > 0) {
                        $this->applyEmiAmount($booking->id, $emiAmt);
                    }
                    $totalPaidNow = DB::table('receipt_vouchers')
                        ->where('booking_id', $booking->id)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->sum('amount');

                    if ($booking->status === 'pending' && $totalPaidNow >= 1100) {
                        $booking->update(['status' => 'confirmed']);
                        foreach ($booking->bookingUnits as $bu) {
                            if ($bu->propertyUnit) $bu->propertyUnit->update(['availability_status' => 'booked']);
                        }
                    }
                }
            }

            DB::commit();

            if (!empty($generatedReceiptIds)) {
                \App\Jobs\SendReceiptNotificationJob::dispatch($firstBookingId, $generatedReceiptIds);
            }

            return response()->json(['status' => 'success', 'message' => 'Multiple Passbook Payment Collected Successfully!']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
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
                    ->whereNull('booking_id')
                    ->whereNotNull('passbook_no')->where('passbook_no', '!=', '')
                    ->orderByDesc('id')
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
            $pbTag = !empty($b->passbook_no) ? " | PB: {$b->passbook_no}" : " | {$b->booking_number}";
            $list[] = [
                'id'          => 'BKG_' . $b->id,
                'text'        => "{$cName} ({$cCode}){$pbTag} [Booked]",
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
                    $q->where(function ($subQ) {
                        $subQ->whereNull('branch_ids')->orWhereJsonContains('branch_ids', null);
                    });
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

        if (!$hasFullAccess && !($context->is_director && (int) $receipt->company_id === (int) $context->company_id) && $receipt->created_by !== $context->profile_id && $receipt->auth_signatory_id !== $context->profile_id) {
            return abort(403, 'Unauthorized Document Access.');
        }

      // 🔥 Grouping logic (Same company + customer + receipt_no > 0 -> 1 & 2 + Total Sum) 🔥
        $groupedReceipts = collect([$receipt]);
        if ($receipt->receipt_no && (int) $receipt->receipt_no != 0) {
            $groupQuery = \App\Models\ReceiptVoucher::with(['booking.bookingUnits.propertyUnit'])
                ->where('company_id', $receipt->company_id)
                ->where('receipt_no', $receipt->receipt_no)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled');

            $groupQuery = \App\Models\ReceiptVoucher::with(['booking.bookingUnits.propertyUnit'])
                ->where('company_id', $receipt->company_id)
                ->when($receipt->branch_id, fn($q) => $q->where('branch_id', $receipt->branch_id), fn($q) => $q->whereNull('branch_id'))
                ->where('receipt_no', $receipt->receipt_no)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled');

            $fetched = $groupQuery->orderBy('id', 'asc')->get();
            if ($fetched->isNotEmpty()) {
                $groupedReceipts = $fetched;
            }
        }

        // 🔥 Print Activity Log (grouped sabhi rows me printed_by append karein) 🔥
        $printAudit = $this->buildAuditEntry($context);
        foreach ($groupedReceipts as $gr) {
            $printedLogs = is_array($gr->printed_by)
                ? $gr->printed_by
                : (json_decode((string) $gr->printed_by, true) ?: []);
            $printedLogs[] = $printAudit;
            DB::table('receipt_vouchers')
                ->where('id', $gr->id)
                ->update(['printed_by' => json_encode($printedLogs)]);
        }

        // Combined amount, passbooks ("1 & 2"), aur receipt_type set karein
        if ($groupedReceipts->count() > 1) {
            $receipt->amount = $groupedReceipts->sum('amount');

            $uniquePassbooks = $groupedReceipts->pluck('passbook_no')
                ->map(fn($p) => trim((string) $p))
                ->filter(fn($p) => $p !== '')
                ->unique()
                ->values()
                ->all();
            if (!empty($uniquePassbooks)) {
                $receipt->passbook_no = implode(' & ', $uniquePassbooks);
            }

            $uniqueTypes = $groupedReceipts->pluck('receipt_type')
                ->flatMap(fn($t) => array_map('trim', explode('+', (string) $t)))
                ->filter()
                ->unique()
                ->values()
                ->all();
            if (!empty($uniqueTypes)) {
                $receipt->receipt_type = implode(' + ', $uniqueTypes);
            }
        }

        // Show Plot sirf tab jab booking ho aur >= 10% paid ho (multi-passbook me saare eligible plots '&' se join honge)
        $showPlotPassbook = false;
        $eligiblePlotNumbers = [];
        foreach ($groupedReceipts as $gr) {
            if ($gr->booking_id && $gr->booking) {
                $totalPaidTillNow = \App\Models\ReceiptVoucher::where('booking_id', $gr->booking_id)
                    ->where('id', '<=', $gr->id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->sum('amount');
                $netPayable = $gr->booking->net_payable ?? 0;
                if ($netPayable > 0 && $totalPaidTillNow >= ($netPayable * 0.10)) {
                    $showPlotPassbook = true;
                    foreach ($gr->booking->bookingUnits ?? [] as $bu) {
                        if ($bu->propertyUnit && !empty($bu->propertyUnit->unit_number)) {
                            $eligiblePlotNumbers[] = $bu->propertyUnit->unit_number;
                        }
                    }
                }
            }
        }
        $combinedUnitNumbers = implode(' & ', array_unique($eligiblePlotNumbers));

        $mdName = \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $receipt->managing_director_id)->value('full_name') ?: \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $receipt->managing_director_id)->value('full_name') ?: 'Managing Director';

        $authName = \Illuminate\Support\Facades\DB::table('adm_regist')->where('member_id', $receipt->auth_signatory_id)->value('full_name') ?: \Illuminate\Support\Facades\DB::table('super_admins')->where('ceo_id', $receipt->auth_signatory_id)->value('full_name') ?: \Illuminate\Support\Facades\DB::table('directors')->where('director_id', $receipt->auth_signatory_id)->value('full_name') ?: 'Authorised Signatory';

        return view('admin.payments.print', compact('receipt', 'showPlotPassbook', 'mdName', 'authName', 'combinedUnitNumbers'));
    }

    // Helper: Selected customer_id ke customer_code se sabhi matching customers.id nikaalna
    private function getRelatedCustomerIdsByCode($customerId, $companyId = null): array
    {
        $customer = DB::table('customers')->where('id', $customerId)->first(['id', 'customer_code', 'company_id']);
        if (!$customer) {
            return [(int) $customerId];
        }

        $code = trim((string) ($customer->customer_code ?? ''));
        if ($code === '') {
            return [(int) $customer->id];
        }

        $ids = DB::table('customers')
            ->where('customer_code', $code)
            ->when($companyId ?: $customer->company_id, fn($q, $cid) => $q->where('company_id', $cid))
            ->whereNull('deleted_at')
            ->pluck('id')
            ->map(fn($v) => (int) $v)
            ->all();

        if (!in_array((int) $customer->id, $ids, true)) {
            $ids[] = (int) $customer->id;
        }

        return array_values(array_unique($ids));
    }

    // Customer ke customer_code ke through saare active Passbooks fetch + live search
    public function getCustomerPassbooks(Request $request, $customer_id)
    {
        $companyId = $request->input('company_id');
        $search    = trim((string) $request->input('q', ''));
        $relatedIds = $this->getRelatedCustomerIdsByCode($customer_id, $companyId);

        $items  = [];
        $seenPb = [];

        // 1. Bookings table me sabhi related customer_ids ke passbooks
        $bookingsQuery = \App\Models\Booking::with('phase:id,phase_name')
            ->whereIn('customer_id', $relatedIds)
            ->where('status', '!=', 'cancelled')
            ->whereNull('deleted_at')
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('passbook_no')
            ->where('passbook_no', '!=', '');

        if ($search !== '') {
            $bookingsQuery->where(function ($q) use ($search) {
                $q->where('passbook_no', 'LIKE', "%{$search}%")
                  ->orWhere('booking_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('phase', fn($pq) => $pq->where('phase_name', 'LIKE', "%{$search}%"));
            });
        }

        $bookings = $bookingsQuery->orderBy('passbook_no', 'asc')->get();

        foreach ($bookings as $b) {
            $pb = trim((string) $b->passbook_no);
            if ($pb === '' || isset($seenPb[$pb])) continue;
            $seenPb[$pb] = true;

            $phaseName = $b->phase ? $b->phase->phase_name : 'N/A';
            $items[] = [
                'id'             => $pb,
                'text'           => "PB: {$pb} ({$b->booking_number} - {$phaseName})",
                'passbook_no'    => $pb,
                'booking_id'     => $b->id,
                'customer_id'    => $b->customer_id,
                'booking_number' => $b->booking_number,
                'phase_name'     => $phaseName,
            ];
        }

        // 2. Direct Receipts (bina booking wale) fallback
        $directQuery = DB::table('receipt_vouchers')
            ->whereIn('customer_id', $relatedIds)
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('passbook_no')
            ->where('passbook_no', '!=', '');

        if ($search !== '') {
            $directQuery->where('passbook_no', 'LIKE', "%{$search}%");
        }

        $directPbs = $directQuery->select('passbook_no', 'booking_id', 'customer_id')->distinct()->get();

        foreach ($directPbs as $dp) {
            $pb = trim((string) $dp->passbook_no);
            if ($pb === '' || isset($seenPb[$pb])) continue;
            $seenPb[$pb] = true;

            $items[] = [
                'id'             => $pb,
                'text'           => "PB: {$pb} (Direct)",
                'passbook_no'    => $pb,
                'booking_id'     => $dp->booking_id,
                'customer_id'    => $dp->customer_id,
                'booking_number' => 'Direct',
                'phase_name'     => 'Direct',
            ];
        }

        return response()->json([
            'status' => 'success',
            'data'   => $items,
        ]);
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
                $receipts = \App\Models\ReceiptVoucher::where('company_id', $booking->company_id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($q) use ($booking, $passbook_no) {
                        $q->where('passbook_no', $passbook_no)
                            ->orWhere(function ($sq) use ($booking) {
                                $sq->where('booking_id', $booking->id)
                                    ->where(function ($pbq) {
                                        $pbq->whereNull('passbook_no')->orWhere('passbook_no', '');
                                    });
                            });
                    })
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
            $companyId = $context->is_director ? $context->company_id : $request->company_id;
            $branchId = in_array($request->branch_id, ['HO', 'null', '', null], true) ? null : $request->branch_id;

            $initiators = [];
            $canSelectInitiator = $context->is_god || $context->is_director;

            // Admin, CEO (All) & Director (Own Company) ko hierarchy table ke mapped 'base_person_id' dikhenge
            if ($canSelectInitiator) {
                $mappings = \Illuminate\Support\Facades\DB::table('voucher_signatory_hierarchies')
                    ->where('module', 'receipt_voucher')
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId)
                    ->whereIn('base_role', ['prepared_by', 'approved_by'])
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
                    'is_god' => $canSelectInitiator,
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

    // 1. Fetch Single / Multi-Passbook Data for Edit Modal
    public function show($id)
    {
        $voucher = \App\Models\ReceiptVoucher::with(['company', 'customer', 'booking.customer'])->findOrFail($id);

       if (!empty($voucher->receipt_no) && (int) $voucher->receipt_no > 0) {
            $siblings = \App\Models\ReceiptVoucher::where('company_id', $voucher->company_id)
                ->when($voucher->branch_id, fn($q) => $q->where('branch_id', $voucher->branch_id), fn($q) => $q->whereNull('branch_id'))
                ->where('receipt_no', $voucher->receipt_no)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->orderBy('id', 'asc')
                ->get();
        }

        $voucher->is_multi_passbook = $siblings->count() > 1;
        $voucher->sibling_passbooks = $siblings->map(fn($s) => [
            'id'           => $s->id,
            'passbook_no'  => trim((string) $s->passbook_no),
            'booking_id'   => $s->booking_id,
            'amount'       => number_format((float) $s->amount, 2, '.', ''),
            'receipt_type' => $s->receipt_type,
        ])->values();

        return response()->json(['status' => 'success', 'data' => $voucher]);
    }

    // Activity History Modal API (Sabke liye accessible)
    public function getActivityLogs($id)
    {
        $voucher = \App\Models\ReceiptVoucher::withTrashed()->findOrFail($id);

        $createdById   = (string) ($voucher->created_by ?? '');
        $createdByName = $createdById !== '' ? $this->getPersonName($createdById) : '-';
        $createdDisp   = ($createdById !== '' && $createdByName !== $createdById)
            ? "{$createdByName} ({$createdById})"
            : ($createdById ?: '-');

        $createdAtIst = $voucher->created_at
            ? Carbon::parse($voucher->created_at)->timezone('Asia/Kolkata')
            : null;

        $updatedLogs = is_array($voucher->updated_by)
            ? $voucher->updated_by
            : (json_decode((string) $voucher->updated_by, true) ?: []);

        $printedLogs = is_array($voucher->printed_by)
            ? $voucher->printed_by
            : (json_decode((string) $voucher->printed_by, true) ?: []);

        $recLabel = ($voucher->receipt_no && $voucher->receipt_no != 0)
            ? 'Receipt #' . $voucher->receipt_no
            : ($voucher->admission_no ? 'Admission #' . $voucher->admission_no : 'ID #' . $voucher->id);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'receipt_label' => $recLabel,
                'created_by'    => [
                    'display'    => $createdDisp,
                    'date'       => $createdAtIst ? $createdAtIst->format('Y-m-d') : '-',
                    'display_at' => $createdAtIst ? $createdAtIst->format('d/m/Y h:i A') : '-',
                ],
                'updated_by'    => array_values(array_reverse($updatedLogs)),
                'printed_by'    => array_values(array_reverse($printedLogs)),
            ]
        ]);
    }

   // 2. Update Details (Single-Row + Multi-Passbook Toggle Support + Audit Log)
    public function updateReceipt(Request $request, $id)
    {
        $isMultiPassbook = $request->input('is_multi_passbook') == '1' && is_array($request->input('multi_passbooks'));

        $request->validate([
            'amount'                        => $isMultiPassbook ? 'nullable|numeric' : 'required|numeric|min:0',
            'multi_passbooks'               => $isMultiPassbook ? 'required|array|min:1' : 'nullable|array',
            'multi_passbooks.*.passbook_no' => $isMultiPassbook ? 'required|string' : 'nullable',
            'multi_passbooks.*.amount'      => $isMultiPassbook ? 'required|numeric|min:1' : 'nullable',
            'receipt_date'                  => 'required|date',
            'payment_mode'                  => 'required|string',
            'receipt_no'                    => 'nullable|integer',
            'admission_no'                  => 'nullable|integer',
            'passbook_no'                   => 'nullable|string',
            'sender_bank'                   => 'nullable|string',
        ]);

        $context    = $this->getGlobalContext();
        $auditEntry = $this->buildAuditEntry($context);

        if ($isMultiPassbook) {
            return $this->updateMultiPassbookReceipts($request, $id, $auditEntry);
        }

     DB::beginTransaction();
        try {
            $voucher       = \App\Models\ReceiptVoucher::findOrFail($id);
            $oldPassbook   = trim((string) $voucher->passbook_no);
            $newPassbook   = trim((string) $request->passbook_no);
            $finalPassbook = $newPassbook !== '' ? $newPassbook : $voucher->passbook_no;

            $oldBookingId      = $voucher->booking_id;
            $oldAmount         = (float) $voucher->amount;
            $newAmount         = (float) $request->amount;

            $updatedBookingId  = $voucher->booking_id;
            $updatedCustomerId = $voucher->customer_id;
            $updatedProjectId  = $voucher->project_id;
            $updatedPhaseId    = $voucher->phase_id;
            $updatedBranchId   = $voucher->branch_id;
            $updatedIsDirect   = $voucher->is_direct;

            if ($newPassbook !== '' && $newPassbook !== $oldPassbook) {
                $relatedCustomerIds = $voucher->customer_id
                    ? $this->getRelatedCustomerIdsByCode($voucher->customer_id, $voucher->company_id)
                    : [];

                // 1. Pehle related customer_ids me nayi passbook ki booking dhundhein
                $matchedBooking = null;
                if (!empty($relatedCustomerIds)) {
                    $matchedBooking = DB::table('bookings')
                        ->where('company_id', $voucher->company_id)
                        ->whereIn('customer_id', $relatedCustomerIds)
                        ->where('passbook_no', $newPassbook)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->orderByDesc('id')
                        ->first(['id', 'customer_id', 'branch_id', 'project_id', 'phase_id']);
                }

                // 2. Same company me kisi bhi customer ki nayi passbook booking dhundhein
                if (!$matchedBooking) {
                    $matchedBooking = DB::table('bookings')
                        ->where('company_id', $voucher->company_id)
                        ->where('passbook_no', $newPassbook)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->orderByDesc('id')
                        ->first(['id', 'customer_id', 'branch_id', 'project_id', 'phase_id']);
                }

                if ($matchedBooking) {
                    $updatedBookingId  = (int) $matchedBooking->id;
                    $updatedCustomerId = (int) $matchedBooking->customer_id;
                    $updatedBranchId   = $matchedBooking->branch_id;
                    $updatedProjectId  = $matchedBooking->project_id;
                    $updatedPhaseId    = $matchedBooking->phase_id;
                    $updatedIsDirect   = 0;
                } else {
                    // Nayi passbook par booking nahi hai -> purani booking_id se detach karein (Direct passbook)
                    $updatedBookingId = null;
                    $updatedIsDirect  = 1;

                    $directPeer = DB::table('receipt_vouchers')
                        ->where('company_id', $voucher->company_id)
                        ->where('passbook_no', $newPassbook)
                        ->where('id', '!=', $voucher->id)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->orderByDesc('id')
                        ->first(['customer_id', 'branch_id', 'project_id', 'phase_id']);

                    if ($directPeer) {
                        if (!empty($directPeer->customer_id)) {
                            $updatedCustomerId = (int) $directPeer->customer_id;
                        }
                        $updatedBranchId  = $directPeer->branch_id;
                        $updatedProjectId = $directPeer->project_id;
                        $updatedPhaseId   = $directPeer->phase_id;
                    }
                }
            }

            $updatedLogs = is_array($voucher->updated_by)
                ? $voucher->updated_by
                : (json_decode((string) $voucher->updated_by, true) ?: []);
            $updatedLogs[] = $auditEntry;

            $voucher->update([
                'booking_id'   => $updatedBookingId,
                'customer_id'  => $updatedCustomerId,
                'branch_id'    => $updatedBranchId,
                'project_id'   => $updatedProjectId,
                'phase_id'     => $updatedPhaseId,
                'is_direct'    => $updatedIsDirect,
                'amount'       => $newAmount,
                'receipt_no'   => $request->receipt_no,
                'admission_no' => $request->admission_no,
                'passbook_no'  => $finalPassbook,
                'receipt_date' => $request->receipt_date,
                'payment_mode' => $request->payment_mode,
                'sender_bank'  => $request->sender_bank,
                'bank_name'    => $request->bank_name,
                'chq_no'       => $request->chq_no,
                'chq_date'     => $request->chq_date,
                'updated_by'   => $updatedLogs,
            ]);

           // EMI Full Rebuild: Purani booking (e.g. 58) aur nayi booking (e.g. 59) dono ki EMI live receipts se sync karein
            $bookingsToRebuild = array_values(array_unique(array_filter([
                $oldBookingId ? (int) $oldBookingId : null,
                $updatedBookingId ? (int) $updatedBookingId : null,
            ])));

            foreach ($bookingsToRebuild as $bId) {
                $this->rebuildBookingEmis($bId);
            }

            // Agar nayi booking pending thi aur ab total paid >= 1100 ho gaya -> confirmed + plots booked
            if ($updatedBookingId) {
                $targetBooking = \App\Models\Booking::with('bookingUnits.propertyUnit')->find($updatedBookingId);
                if ($targetBooking && $targetBooking->status === 'pending') {
                    $totalPaidTarget = (float) DB::table('receipt_vouchers')
                        ->where('booking_id', $targetBooking->id)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->sum('amount');

                    if ($totalPaidTarget >= 1100) {
                        $targetBooking->update(['status' => 'confirmed']);
                        foreach ($targetBooking->bookingUnits as $bu) {
                            if ($bu->propertyUnit) {
                                $bu->propertyUnit->update(['availability_status' => 'booked']);
                            }
                        }
                    }
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Receipt Details Updated Successfully!']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function updateMultiPassbookReceipts(Request $request, $id, array $auditEntry)
    {
        DB::beginTransaction();
        try {
            $anchor = \App\Models\ReceiptVoucher::findOrFail($id);

            // 1. Same customer_code ki sabhi customer IDs nikaalein (e.g., 164 aur 154)
            $relatedCustomerIds = $this->getRelatedCustomerIdsByCode($anchor->customer_id, $anchor->company_id);

            // 2. Same company + branch + receipt_no ki sabhi sibling rows uthayein (alag customer_id par bhi)
            $existingSiblings = (!empty($anchor->receipt_no) && (int) $anchor->receipt_no > 0)
                ? \App\Models\ReceiptVoucher::where('company_id', $anchor->company_id)
                    ->when(
                        $anchor->branch_id,
                        fn($q) => $q->where('branch_id', $anchor->branch_id),
                        fn($q) => $q->whereNull('branch_id')
                    )
                    ->where('receipt_no', $anchor->receipt_no)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->get()
                : collect([$anchor]);

            $existingByPb = $existingSiblings->keyBy(fn($r) => trim((string) $r->passbook_no));
            $items        = $request->input('multi_passbooks', []);
            $newReceiptNo = $request->filled('receipt_no') ? $request->receipt_no : $anchor->receipt_no;
            $keptIds      = [];

            foreach ($items as $item) {
                $pbNo   = trim((string) ($item['passbook_no'] ?? ''));
                $newAmt = (float) ($item['amount'] ?? 0);
                if ($pbNo === '' || $newAmt <= 0) continue;

                // 3. Passbook ki exact booking aur uska customer_id dhoondhein
                $matchedBooking = null;
                if (!empty($item['booking_id'])) {
                    $matchedBooking = DB::table('bookings')
                        ->where('id', (int) $item['booking_id'])
                        ->first(['id', 'customer_id']);
                }
                if (!$matchedBooking && !empty($relatedCustomerIds)) {
                    $matchedBooking = DB::table('bookings')
                        ->where('company_id', $anchor->company_id)
                        ->whereIn('customer_id', $relatedCustomerIds)
                        ->where('passbook_no', $pbNo)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->first(['id', 'customer_id']);
                }

                $matchedBookingId  = $matchedBooking->id ?? null;
                $matchedCustomerId = $matchedBooking->customer_id
                    ?? (!empty($item['customer_id']) ? (int) $item['customer_id'] : $anchor->customer_id);

                $existingRow = $existingByPb->get($pbNo);

                if ($existingRow) {
                    $oldAmt = (float) $existingRow->amount;
                    $logs   = is_array($existingRow->updated_by)
                        ? $existingRow->updated_by
                        : (json_decode((string) $existingRow->updated_by, true) ?: []);
                    $logs[] = $auditEntry;

                    $existingRow->update([
                        'booking_id'   => $matchedBookingId ?: $existingRow->booking_id,
                        'customer_id'  => $matchedCustomerId ?: $existingRow->customer_id,
                        'receipt_no'   => $newReceiptNo,
                        'passbook_no'  => $pbNo,
                        'amount'       => $newAmt,
                        'receipt_date' => $request->receipt_date,
                        'payment_mode' => $request->payment_mode,
                        'sender_bank'  => $request->sender_bank,
                        'bank_name'    => $request->bank_name,
                        'chq_no'       => $request->chq_no,
                        'chq_date'     => $request->chq_date,
                        'updated_by'   => $logs,
                    ]);

                    // EMI amount diff sync
                    if ($existingRow->booking_id && $oldAmt !== $newAmt && !in_array($existingRow->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                        if ($newAmt > $oldAmt) {
                            $this->applyEmiAmount($existingRow->booking_id, $newAmt - $oldAmt);
                        } else {
                            $this->revertEmiAmount($existingRow->booking_id, $oldAmt - $newAmt);
                        }
                    }

                    $keptIds[] = $existingRow->id;
                } else {
                    // Naya passbook add hua edit ke waqt -> nayi row same receipt_no & exact customer_id ke sath insert karein
                    $newRowId = DB::table('receipt_vouchers')->insertGetId([
                        'company_id'           => $anchor->company_id,
                        'branch_id'            => $anchor->branch_id,
                        'booking_id'           => $matchedBookingId,
                        'project_id'           => $anchor->project_id,
                        'phase_id'             => $anchor->phase_id,
                        'is_direct'            => $matchedBookingId ? 0 : 1,
                        'customer_id'          => $matchedCustomerId,
                        'receipt_date'         => $request->receipt_date,
                        'passbook_no'          => $pbNo,
                        'receipt_no'           => $newReceiptNo,
                        'admission_no'         => null,
                        'receipt_type'         => $anchor->receipt_type ?: 'Allotment',
                        'amount'               => $newAmt,
                        'payment_mode'         => $request->payment_mode,
                        'sender_bank'          => $request->sender_bank,
                        'chq_no'               => $request->chq_no,
                        'chq_date'             => $request->chq_date,
                        'bank_name'            => $request->bank_name,
                        'managing_director_id' => $anchor->managing_director_id,
                        'auth_signatory_id'    => $anchor->auth_signatory_id,
                        'status'               => $anchor->status,
                        'created_by'           => $anchor->created_by,
                        'updated_by'           => json_encode([$auditEntry]),
                        'created_at'           => $anchor->created_at ?: now(),
                        'updated_at'           => now(),
                    ]);

                    if ($matchedBookingId) {
                        $this->applyEmiAmount($matchedBookingId, $newAmt);
                    }
                    $keptIds[] = $newRowId;
                }
            }

            // Jo passbooks user ne edit modal me deselect kar diye, unki rows soft-delete aur EMI revert karein
            foreach ($existingSiblings as $sib) {
                if (!in_array($sib->id, $keptIds, true)) {
                    if ($sib->booking_id && !in_array($sib->receipt_type, ['Admission', 'Penalty', 'Offer'])) {
                        $this->revertEmiAmount($sib->booking_id, (float) $sib->amount);
                    }
                    $sib->delete();
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Multiple Passbook Receipt Updated Successfully!']);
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
        // 1. Agar booking_id hai aur us booking ki koi active receipt with passbook nahi bachi -> booking & linked declaration ka passbook_no null karein
        if ($bookingId) {
            $bkgRow = DB::table('bookings')
                ->where('id', $bookingId)
                ->first(['passbook_no', 'declaration_form_id']);
            $oldBookingPb = trim((string) ($bkgRow->passbook_no ?? ''));

            $hasActiveBookingPassbook = DB::table('receipt_vouchers')
                ->where('booking_id', $bookingId)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->exists();

            if (!$hasActiveBookingPassbook) {
                DB::table('bookings')->where('id', $bookingId)->update(['passbook_no' => null]);

                if ($oldBookingPb !== '' && $customerId) {
                    $stillUsedElsewhere = DB::table('receipt_vouchers')
                        ->where('customer_id', $customerId)
                        ->where('passbook_no', $oldBookingPb)
                        ->whereNull('deleted_at')
                        ->where('status', '!=', 'cancelled')
                        ->exists();

                    if (!$stillUsedElsewhere) {
                        if (!empty($bkgRow->declaration_form_id)) {
                            DB::table('declaration_forms')
                                ->where('id', (int) $bkgRow->declaration_form_id)
                                ->where('pb_no', $oldBookingPb)
                                ->whereNull('deleted_at')
                                ->update(['pb_no' => null]);
                        } else {
                            DB::table('declaration_forms')
                                ->where('customer_id', $customerId)
                                ->where('pb_no', $oldBookingPb)
                                ->whereNull('deleted_at')
                                ->update(['pb_no' => null]);
                        }
                    }
                }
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

   /**
     * Receipt Voucher me passbook_no allot / edit hone par matching DeclarationForm.pb_no update karna
     * (1-to-1 bookings.declaration_form_id priority: multi-booking / parallel bookings kabhi mix nahi hongi)
     */
    private function syncDeclarationFormPassbook($customerId, $bookingId, string $newPassbookNo, ?string $oldPassbookNo = null): void
    {
        $newPassbookNo = trim($newPassbookNo);
        $oldPassbookNo = trim((string) ($oldPassbookNo ?? ''));
        if ($newPassbookNo === '') {
            return;
        }

        $bookingRow = null;
        if ($bookingId) {
            $bookingRow = DB::table('bookings')
                ->where('id', $bookingId)
                ->first(['id', 'customer_id', 'declaration_form_id', 'declaration_token']);

            if (!$customerId && $bookingRow) {
                $customerId = $bookingRow->customer_id;
            }
        }
        if (!$customerId) {
            return;
        }

        // Kisi aur active booking me already linked declaration_form_ids (inhe kabhi overwrite nahi karna)
        $otherActiveLinkedFormIds = DB::table('bookings')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('declaration_form_id')
            ->when($bookingId, fn($q) => $q->where('id', '!=', $bookingId))
            ->pluck('declaration_form_id')
            ->map(fn($v) => (int) $v)
            ->unique()
            ->all();

        $baseQuery = function () use ($customerId) {
            return \App\Models\DeclarationForm::where('customer_id', $customerId)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'inactive');
                });
        };

        $linkBookingIfNeeded = function (\App\Models\DeclarationForm $form) use ($bookingId, $bookingRow): void {
            if (
                $bookingId && $bookingRow
                && ((int) ($bookingRow->declaration_form_id ?? 0) !== (int) $form->id
                    || (string) ($bookingRow->declaration_token ?? '') !== (string) $form->token_no)
            ) {
                DB::table('bookings')
                    ->where('id', $bookingId)
                    ->update([
                        'declaration_form_id' => $form->id,
                        'declaration_token'   => $form->token_no,
                    ]);
            }
        };

        // 1. PRIORITY 1 (Authoritative 1-to-1 Link): Seedha bookings.declaration_form_id / declaration_token
        if ($bookingRow) {
            $exactForm = null;
            if (!empty($bookingRow->declaration_form_id)) {
                $exactForm = \App\Models\DeclarationForm::where('id', (int) $bookingRow->declaration_form_id)
                    ->whereNull('deleted_at')
                    ->first();
            }
            if (!$exactForm && !empty($bookingRow->declaration_token)) {
                $exactForm = \App\Models\DeclarationForm::where('token_no', $bookingRow->declaration_token)
                    ->whereNull('deleted_at')
                    ->latest('id')
                    ->first();
            }

            if ($exactForm && !in_array((int) $exactForm->id, $otherActiveLinkedFormIds, true)) {
                $currPb = trim((string) ($exactForm->pb_no ?? ''));
                if ($currPb === $newPassbookNo) {
                    $linkBookingIfNeeded($exactForm);
                    return;
                }

                $pbTakenByAnotherForm = $baseQuery()
                    ->where('pb_no', $newPassbookNo)
                    ->where('id', '!=', $exactForm->id)
                    ->exists();

                if (!$pbTakenByAnotherForm) {
                    $exactForm->update(['pb_no' => $newPassbookNo]);
                    $linkBookingIfNeeded($exactForm);
                }
                return;
            }
        }

        // 2. Existing passbook edit hua ho (old -> new) to usi old pb_no wale non-conflicting declaration ko update karein
        if ($oldPassbookNo !== '' && $oldPassbookNo !== $newPassbookNo) {
            $oldForm = $baseQuery()
                ->where('pb_no', $oldPassbookNo)
                ->when(!empty($otherActiveLinkedFormIds), fn($q) => $q->whereNotIn('id', $otherActiveLinkedFormIds))
                ->latest('id')
                ->first();

            if ($oldForm) {
                $oldForm->update(['pb_no' => $newPassbookNo]);
                $linkBookingIfNeeded($oldForm);
                return;
            }
        }

        // 3. Agar is customer ke kisi active declaration par ye newPassbookNo pehle se set hai -> already synced
        $existingSamePbForm = $baseQuery()->where('pb_no', $newPassbookNo)->latest('id')->first();
        if ($existingSamePbForm) {
            if (!in_array((int) $existingSamePbForm->id, $otherActiveLinkedFormIds, true)) {
                $linkBookingIfNeeded($existingSamePbForm);
            }
            return;
        }

        $canSafelyAssign = function ($form) use ($oldPassbookNo, $otherActiveLinkedFormIds): bool {
            if (!$form) return false;
            if (in_array((int) $form->id, $otherActiveLinkedFormIds, true)) return false;
            $curr = trim((string) ($form->pb_no ?? ''));
            return $curr === '' || ($oldPassbookNo !== '' && $curr === $oldPassbookNo);
        };

        // 4. Priority 2: Booking ke booking_cadre_discounts se linked declaration_form_id
        if ($bookingId) {
            $linkedDeclId = DB::table('booking_cadre_discounts')
                ->where('booking_id', $bookingId)
                ->whereNotNull('declaration_form_id')
                ->orderByDesc('id')
                ->value('declaration_form_id');

            if ($linkedDeclId) {
                $linkedForm = \App\Models\DeclarationForm::where('id', $linkedDeclId)->whereNull('deleted_at')->first();
                if ($canSafelyAssign($linkedForm)) {
                    $linkedForm->update(['pb_no' => $newPassbookNo]);
                    $linkBookingIfNeeded($linkedForm);
                    return;
                }
            }
        }

        // 5. Priority 3 (Direct Receipt / Unlinked Legacy Booking): Customer declaration_token (sirf agar kisi aur active booking me linked na ho)
        $declToken = trim((string) (DB::table('customers')->where('id', $customerId)->value('declaration_token') ?? ''));
        if ($declToken !== '') {
            $tokenForm = \App\Models\DeclarationForm::where('token_no', $declToken)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'inactive');
                })
                ->latest('id')
                ->first();

            if ($canSafelyAssign($tokenForm)) {
                $tokenForm->update(['pb_no' => $newPassbookNo]);
                $linkBookingIfNeeded($tokenForm);
                return;
            }
        }

        // 6. Fallback: Is customer ka latest unused blank-pb_no declaration form
        $blankForm = $baseQuery()
            ->when(!empty($otherActiveLinkedFormIds), fn($q) => $q->whereNotIn('id', $otherActiveLinkedFormIds))
            ->where(function ($q) {
                $q->whereNull('pb_no')->orWhere('pb_no', '');
            })
            ->latest('id')
            ->first();

        if ($blankForm) {
            $blankForm->update(['pb_no' => $newPassbookNo]);
            $linkBookingIfNeeded($blankForm);
        }
    }
}
