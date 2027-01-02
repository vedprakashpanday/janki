<?php

namespace App\Jobs;

use App\Mail\AdminActionMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendAdminActionMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $targetEmail;
    public string $actionName;
    public string $userEmail;
    public ?string $approveUrl;
    public ?string $rejectUrl;
    public ?string $otp;
    public array $ccEmails;
    public array $bccEmails;

    public int $tries = 3;

    public function __construct(
        string $targetEmail,
        string $actionName,
        string $userEmail,
        ?string $approveUrl = null,
        ?string $rejectUrl = null,
        ?string $otp = null,
        array $ccEmails = [],
        array $bccEmails = []
    ) {
        $this->targetEmail = $targetEmail;
        $this->actionName  = $actionName;
        $this->userEmail   = $userEmail;
        $this->approveUrl  = $approveUrl;
        $this->rejectUrl   = $rejectUrl;
        $this->otp         = $otp;
        $this->ccEmails    = $ccEmails;
        $this->bccEmails   = $bccEmails;
    }

    public function handle(): void
    {
        $mailer = Mail::to($this->targetEmail);

        if (!empty($this->ccEmails)) {
            $mailer->cc($this->ccEmails);
        }

        if (!empty($this->bccEmails)) {
            $mailer->bcc($this->bccEmails);
        }

        $mailer->send(
            new AdminActionMail(
                $this->actionName,
                $this->userEmail,
                $this->approveUrl,
                $this->rejectUrl,
                $this->otp
            )
        );
    }
}
