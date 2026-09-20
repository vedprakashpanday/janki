<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Mail\CeoSummaryReportMail;
use PDF; // Barryvdh\DomPDF\Facade\Pdf (Agar aap laravel-dompdf use kar rahe hain)

class SendCeoSummaryReport extends Command
{
    protected $signature = 'report:send-ceo-summary';
    protected $description = 'Generate summary PDF and send it to CEO at 6:15 PM';

    public function handle()
    {
        // 1. Apne summary blade page ke liye zaroori data fetch karein
        $data = [
            'total_sales' => 50000,
            'new_customers' => 120,
            // Jo bhi data aapko summary.blade.php me chahiye...
        ];

        // 2. Blade file se PDF generate karein
        // Yahan 'reports.summary' aapke blade file ka path hai (resources/views/reports/summary.blade.php)
        $pdf = PDF::loadView('reports.summary', $data);

        // 3. CEO ko Mail bhejein
        $ceoEmail = 'ceo@yourcompany.com';
        Mail::to($ceoEmail)->send(new CeoSummaryReportMail($pdf->output()));

        $this->info('Daily summary report sent to CEO successfully.');
    }
}