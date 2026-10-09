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
        $actionText = $this->isUpdate ? 'Updated' : ($this->booking->status === 'confirmed' ? 'Confirmed' : 'Requested (Locked)');
        
        return $this->subject('Booking ' . $actionText . ' - ' . $this->booking->booking_number)
                    ->view('emails.booking_mail')
                    ->attachData($this->pdfContent, $this->booking->booking_number . '_Receipt.pdf', [
                        'mime' => 'application/pdf',
                    ]);
    }
}