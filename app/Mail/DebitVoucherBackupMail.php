<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DebitVoucherBackupMail extends Mailable
{
    use Queueable, SerializesModels;

    public $voucher;
    public $action;
    public $actorName;
    public $company;
    public $branch;
    public $ledgerName;
    public $pdfPath;
    public $extraAttachments;
    public $hasProofs;

    public function __construct($voucher, string $action, string $actorName, $company, $branch, string $ledgerName, string $pdfPath, array $extraAttachments = [], bool $hasProofs = false)
    {
        $this->voucher          = $voucher;
        $this->action           = $action;
        $this->actorName        = $actorName;
        $this->company          = $company;
        $this->branch           = $branch;
        $this->ledgerName       = $ledgerName;
        $this->pdfPath          = $pdfPath;
        $this->extraAttachments = $extraAttachments;
        $this->hasProofs        = $hasProofs;
    }

    public function build()
    {
        $safeDvNo = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $this->voucher->dv_no);

        $mail = $this->subject('Debit Voucher - ' . $this->voucher->dv_no)
            ->view('emails.debit_voucher_backup');

        // 1. Office Copy PDF (with embedded image proofs)
        if ($this->pdfPath && file_exists($this->pdfPath)) {
            $mail->attach($this->pdfPath, [
                'as'   => "Debit_Voucher_{$safeDvNo}_Office_Copy.pdf",
                'mime' => 'application/pdf',
            ]);
        }

        // 2. Non-image attached proofs (PDF / DOCX / XLSX etc.)
        foreach ($this->extraAttachments as $filePath) {
            if (file_exists($filePath)) {
                $mail->attach($filePath);
            }
        }

        return $mail;
    }
}
