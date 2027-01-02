<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf; 



    class SendBookingConfirmationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $bookingId;
    protected $isUpdate;

    public function __construct($bookingId, $isUpdate = false)
    {
        $this->bookingId = $bookingId;
        $this->isUpdate = $isUpdate;
    }

   public function handle()
    {
        $booking = Booking::with([
            'customer', 
            'company', 
            'branch', 
            'phase', 
            'project', 
            'bookingUnits.propertyUnit.category', 
            'bookingUnits.propertyUnit.type', 
            'emiPlan'
        ])->find($this->bookingId);
        if (!$booking) return;

       $adminEmail = 'abdplgrpbackup@gmail.com'; // Office backup email

        // 🔥 NAYA FIX: Saare Customers (Primary + Co-Applicants) ki list banana 🔥
        $allCustomerIds = [$booking->customer_id];
        if (!empty($booking->co_applicant_ids)) {
            $coAppIds = is_string($booking->co_applicant_ids) ? json_decode($booking->co_applicant_ids, true) : $booking->co_applicant_ids;
            if (is_array($coAppIds)) {
                $allCustomerIds = array_merge($allCustomerIds, $coAppIds);
            }
        }
        
        $allCustomers = \App\Models\Customer::whereIn('id', $allCustomerIds)->get();

        // 🟢 PDF Generate karna DOMPDF se 🟢
        $pdf = Pdf::loadView('pdfs.booking_receipt', compact('booking'));
        $pdfContent = $pdf->output();

        // 🟢 Mailable Object 🟢
        $mailable = new \App\Mail\BookingConfirmationMail($booking, $pdfContent, $this->isUpdate);

        $sentToAtLeastOne = false;

        // TEMPORARILY PAUSED: Customer booking confirmation mail (Uncomment to resume)
        /*
        foreach ($allCustomers as $cust) {
            $customerEmail = $cust->customer_email;
            if (!empty($customerEmail)) {
                Mail::to($customerEmail)->bcc($adminEmail)->send($mailable);
                $sentToAtLeastOne = true;
            }
        }
        */

        // Agar kisi bhi customer ka email id nahi hai, toh kam se kam ek baar admin ko bhej do
        if (!$sentToAtLeastOne) {
            Mail::to($adminEmail)->send($mailable);
        }
    }

}