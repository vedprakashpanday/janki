<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public $mailData;
    public $pdfData;
    public $pdfName;
    public $isSimple; // Naya variable

    public function __construct($mailData, $pdfData = null, $pdfName = null, $isSimple = false)
    {
        $this->mailData = $mailData;
        $this->pdfData = $pdfData;
        $this->pdfName = $pdfName;
        $this->isSimple = $isSimple;
    }

    public function build()
    {
        $email = $this->subject('Payment Acknowledgement - ' . $this->mailData['companyName']);

        // Check if simple email or detailed PDF email
        if ($this->isSimple) {
            $email->view('emails.customer_simple_receipt');
        } else {
            $email->view('emails.receipt_mail');
            if ($this->pdfData && $this->pdfName) {
                $email->attachData($this->pdfData, $this->pdfName, [
                    'mime' => 'application/pdf',
                ]);
            }
        }

        return $email;
    }
}