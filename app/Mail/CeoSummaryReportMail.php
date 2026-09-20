<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CeoSummaryReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public $pdfContent;

    public function __construct($pdfContent)
    {
        $this->pdfContent = $pdfContent;
    }

    public function build()
    {
        return $this->subject('Daily Summary Report - ' . date('d M Y'))
                    ->view('emails.ceo_report_template') // ईमेल के अंदर का सिंपल टेक्स्ट मैसेज
                    ->attachData($this->pdfContent, 'Daily_Summary_Report_'.date('d_m_Y').'.pdf', [
                        'mime' => 'application/pdf',
                    ]);
    }
}