<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CustomerCallingService;
use Carbon\Carbon;

class ProcessCallingQueue extends Command
{
    // Command ka naam jo server par chalega
    protected $signature = 'calling:process-queue';

    // Command ka description
    protected $description = 'Process daily rollovers, mid-month assignments, and block completed customers';

    protected $callingService;

    public function __construct(CustomerCallingService $callingService)
    {
        parent::__construct();
        $this->callingService = $callingService;
    }

    public function handle()
    {
        $this->info('Starting Customer Calling Queue Processing...');

        // 1. Permanent Block Cleanup
        $this->callingService->blockCompletedOrCancelled();
        $this->info('Cleanup of Completed/Cancelled bookings done.');

        // 2. Mid-Month Check (Agar aaj 15 tareekh ya uske baad ka pehla din hai)
        $todayDay = Carbon::today()->day;
        if ($todayDay >= 16) {
            // Aap isko condition de sakte ho ki mahine me sirf ek baar chale ya daily 16 ke baad check kare
            $this->callingService->processMidMonthAssignments();
            $this->info('Mid-month assignments processed.');
        }

        // 3. Daily Rollover (Raat ko bache hue calls ko kal ke liye assign karna)
        $rolloverCount = $this->callingService->processDailyRollover();
        $this->info("Successfully rolled over {$rolloverCount} calls for tomorrow.");

        $this->info('Queue Processing Completed!');
        return 0;
    }
}