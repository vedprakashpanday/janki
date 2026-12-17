<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BoardLoginOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $fullName;
    public string $roleLabel;
    public string $otp;

    public function __construct(string $fullName, string $roleLabel, string $otp)
    {
        $this->fullName  = $fullName;
        $this->roleLabel = $roleLabel;
        $this->otp       = $otp;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->roleLabel} Portal Login OTP - Janki Villa ERP",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.board_login_otp',
        );
    }
}
