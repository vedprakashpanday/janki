<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\Api\V1\Employee\TelecallingController;
use Illuminate\Http\Request;

class SendDailyTelecallerReportCommand extends Command
{
    // Terminal me chalane ke liye command ka naam
    protected $signature = 'report:send-ceo-summary';

    protected $description = 'Automatically send daily telecalling summary and PDFs to CEO email';

    public function handle()
    {
        // CEO ka email yahan hardcode kar sakte hain ya Database/Config se la sakte hain
       $ceoEmail = 'abdeveloperspl@gmail.com'; // Apna ya CEO ka actual email daalein
        //$ceoEmail = 'ved526543@gmail.com';

        $request = new Request([
            'email_to' => $ceoEmail,
            'date' => now()->format('d-m-Y')
        ]);

        // Controller ka object banakar wahi email wala function call kar rahe hain
        $controller = new TelecallingController();
        $controller->sendDailyReportEmail($request);

        $this->info('Daily telecaller report successfully sent to CEO!');
    }
}