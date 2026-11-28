<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BookingConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $pdfContent;
    public $isUpdate; // 🔥 NAYA: Pata chalega ki fresh hai ya update

    public function __construct($booking, $pdfContent, $isUpdate = false)
    {
        $this->booking = $booking;
        $this->pdfContent = $pdfContent;
        $this->isUpdate = $isUpdate;
    }

    public function build()
    {
        // Ye condition waisi ki waisi hi rahegi
        $actionText = $this->isUpdate ? 'Updated' : ($this->booking->status === 'confirmed' ? 'Confirmed' : 'Requested (Locked)');
        
        // NAYA LOGIC: Agar passbook_no DB me maujood hai toh wo dikhega, warna booking number
        $identifier = !empty($this->booking->passbook_no) 
            ? 'Passbook No. - ' . $this->booking->passbook_no 
            : $this->booking->booking_number;
        
        return $this->subject('Booking ' . $actionText . ' - ' . $identifier)
                    ->view('emails.booking_mail')
                    ->attachData($this->pdfContent, $this->booking->booking_number . '_Receipt.pdf', [
                        'mime' => 'application/pdf',
                    ]);
    }
}