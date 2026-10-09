<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CashPaymentOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $otp;
    public $companyName;
    public $signatoryName;
    public $amount;

    public function __construct($otp, $companyName, $signatoryName, $amount)
    {
        $this->otp = $otp;
        $this->companyName = $companyName;
        $this->signatoryName = $signatoryName;
        $this->amount = $amount;
    }

    public function build()
    {
        return $this->subject($this->companyName . ' - Cash Payment Approval Required')
                    ->view('emails.cash_otp');
    }
}