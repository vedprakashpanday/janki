<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DailyTelecallerReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public $summaryText;
    public $pdfAttachments;
    public $date;

    public function __construct($summaryText, $pdfAttachments, $date)
    {
        $this->summaryText = $summaryText;
        $this->pdfAttachments = $pdfAttachments; // Array of PDFs with filename and data
        $this->date = $date;
    }

    public function build()
    {
        $mail = $this->subject('Daily Telecalling Performance Report - ' . $this->date)
                     ->view('admin.emails.daily_report_body'); // Email text view

        // PDFs attach loop
        foreach ($this->pdfAttachments as $attachment) {
            $mail->attachData($attachment['data'], $attachment['filename'], [
                'mime' => 'application/pdf',
            ]);
        }

        return $mail;
    }
}