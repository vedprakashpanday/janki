<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Models\Booking;
use App\Models\ReceiptVoucher;

class SendReceiptNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $bookingId;
    protected $receiptIds;

    // Booking ID aur newly generated receipt IDs ko pass karenge
    public function __construct($bookingId, array $receiptIds)
    {
        $this->bookingId = $bookingId;
        $this->receiptIds = $receiptIds;
    }

    public function handle()
{
    $booking = \App\Models\Booking::with(['customer', 'company'])->find($this->bookingId);
    if (!$booking) return;

    $receipts = \App\Models\ReceiptVoucher::whereIn('id', $this->receiptIds)->get();
    if ($receipts->isEmpty()) return;

    $receiptDetailsText = "";
    $totalAmountPaid = 0;

    foreach ($receipts as $r) {
        $num = $r->receipt_type === 'Admission' ? $r->admission_no : $r->receipt_no;
        $receiptDetailsText .= "- Type: {$r->receipt_type} | No: {$num} | Amount: Rs. {$r->amount} | Mode: {$r->payment_mode}\n";
        $totalAmountPaid += $r->amount;
    }

    $customerEmail = $booking->customer->customer_email;
    $ceoEmail = 'ved526543@gmail.com';

    $emailBody = "Dear {$booking->customer->customer_name},\n\n"
               . "We have successfully received your payment of Rs. {$totalAmountPaid} for booking ({$booking->booking_number}).\n\n"
               . "Generated Vouchers Breakdown:\n"
               . "----------------------------------------\n"
               . "{$receiptDetailsText}\n"
               . "----------------------------------------\n"
               . "Thank you for banking with {$booking->company->company_name}.\n\n"
               . "Warm Regards,\nManagement Team";

    \Illuminate\Support\Facades\Mail::raw($emailBody, function ($message) use ($customerEmail, $ceoEmail, $booking) {
        if (!empty($customerEmail)) {
            $message->to($customerEmail)->cc($ceoEmail);
        } else {
            $message->to($ceoEmail);
        }
        $message->subject('Payment Receipt Generated - Booking #' . $booking->booking_number);
    });
}
}