<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('task:auto-assign')->everyMinute();

// 🔥 TIMEZONE FIX: Explicitly 'Asia/Kolkata' declare karna zaroori hai
Schedule::command('task:daily-alert')->timezone('Asia/Kolkata')->dailyAt('08:00');
Schedule::command('task:evening-summary')->timezone('Asia/Kolkata')->dailyAt('18:15');

// 🔥 NAYA: Daily Telecalling & Late Report theek 18:16 par jayegi
Schedule::command('report:daily-calling')->timezone('Asia/Kolkata')->dailyAt('18:16');

Schedule::command('greetings:send-daily')->timezone('Asia/Kolkata')->dailyAt('00:00');
Schedule::command('weeklyoff:reset')->dailyAt('00:01');
Schedule::command('penalties:calculate')->daily();
Schedule::command('task:revoke-5pm')->dailyAt('17:00');
// Schedule::command('report:whatsapp-daily')->dailyAt('18:15')->timezone('Asia/Kolkata');
// // Schedule::command('report:send-ceo-summary')
//              ->timezone('Asia/Kolkata') // India timezone set karein
//              ->dailyAt('18:15');
Schedule::command('report:send-ceo-summary')->dailyAt('18:15');
Schedule::command('attendance:daily-report')->dailyAt('21:00');
Schedule::command('attendance:monthly-excel')->monthlyOn(1, '08:00');
Schedule::command('calling:process-queue')->dailyAt('23:55');
Schedule::command('calling:automation')->dailyAt('00:01');
\Illuminate\Support\Facades\Schedule::command('social:sync-comments')->everyFiveMinutes()->withoutOverlapping();
// Schedule::command('garbage:clean')->dailyAt('00:01');