<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ResetWeeklyOffDays extends Command
{
    protected $signature = 'weeklyoff:reset';
    protected $description = 'Reset weekly off day to Tuesday if the end date has passed.';

    public function handle()
    {
        $today = Carbon::today()->toDateString();

        // 1. Employee Table Update
        $empUpdated = DB::table('adm_regist')
            ->whereNotNull('weekly_off_end_date')
            ->where('weekly_off_end_date', '<', $today)
            ->where('weekly_off_day', '!=', 'Tuesday')
            ->update([
                'weekly_off_day' => 'Tuesday',
                'weekly_off_start_date' => null,
                'weekly_off_end_date' => null
            ]);

        // 2. Members Table Update
        $memUpdated = DB::table('members')
            ->whereNotNull('weekly_off_end_date')
            ->where('weekly_off_end_date', '<', $today)
            ->where('weekly_off_day', '!=', 'Tuesday')
            ->update([
                'weekly_off_day' => 'Tuesday',
                'weekly_off_start_date' => null,
                'weekly_off_end_date' => null
            ]);

        $this->info("Weekly off reset successful. Employees: $empUpdated, Members: $memUpdated.");
    }
}