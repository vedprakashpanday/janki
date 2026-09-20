<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Models\Booking;

class SendBookingConfirmationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $bookingId;

    public function __construct($bookingId)
    {
        $this->bookingId = $bookingId;
    }

    public function handle()
{
    $booking = \App\Models\Booking::with(['customer', 'company'])->find($this->bookingId);
    if (!$booking) return;

    $customerEmail = $booking->customer->customer_email;
    $ceoEmail = 'ved526543@gmail.com'; // Ise apne actual CEO email se replace karein

    $text = "Dear {$booking->customer->customer_name},\nYour booking ({$booking->booking_number}) with {$booking->company->company_name} is confirmed. Net Payable: Rs. {$booking->net_payable}.\n\nRegards,\nManagement";

    \Illuminate\Support\Facades\Mail::raw($text, function ($message) use ($customerEmail, $ceoEmail, $booking) {
        if (!empty($customerEmail)) {
            $message->to($customerEmail)->cc($ceoEmail);
        } else {
            // Customer ka email nahi hai toh seedha CEO ko 'To' me bhejein
            $message->to($ceoEmail);
        }
        $message->subject('Booking Confirmation - ' . $booking->booking_number);
    });
}
}