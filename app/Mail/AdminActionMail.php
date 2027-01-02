<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminActionMail extends Mailable
{
    use Queueable, SerializesModels;

    public $actionName;
    public $userEmail;
    public $approveUrl;
    public $rejectUrl;
    public $otp;

    public function __construct($actionName, $userEmail, $approveUrl = null, $rejectUrl = null, $otp = null)
    {
        $this->actionName = $actionName;
        $this->userEmail  = $userEmail;
        $this->approveUrl = $approveUrl;
        $this->rejectUrl  = $rejectUrl;
        $this->otp        = $otp;
    }

    public function build()
    {
        $prefix = (!empty($this->approveUrl) || !empty($this->rejectUrl))
            ? 'Action Required: '
            : 'Security Alert: ';

        return $this->subject($prefix . $this->actionName)
            ->view('emails.admin_action');
    }
}
