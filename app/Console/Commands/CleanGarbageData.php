<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GarbageCleanerSetting;
use Illuminate\Support\Facades\Mail;
use App\Mail\GarbageCollectionReport;
use Carbon\Carbon;

class CleanGarbageData extends Command
{
    protected $signature = 'garbage:clean';
    protected $description = 'Permanently deletes soft-deleted records based on garbage collection settings';

    public function handle()
    {
        $settings = GarbageCleanerSetting::where('retention_period', '!=', 'never')->get();
        $report = [];

        foreach ($settings as $setting) {
            if (!class_exists($setting->model_class)) continue;

            $days = $this->getDaysFromPeriod($setting->retention_period);
            $thresholdDate = Carbon::now()->subDays($days)->endOfDay();
            
            $model = new $setting->model_class;
            
            // Fetch records that have been soft-deleted past the threshold
            $recordsToDelete = $model->onlyTrashed()->where('deleted_at', '<=', $thresholdDate)->get();
            $count = $recordsToDelete->count();

            if ($count > 0) {
                foreach ($recordsToDelete as $record) {
                    $record->forceDelete();
                }
                $report[] = [
                    'table' => $setting->table_name,
                    'deleted_count' => $count
                ];
            }
        }

        // Dispatch Email if any deletions occurred
        if (count($report) > 0) {
            $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
            Mail::to($developerEmails)->send(new GarbageCollectionReport($report));
            $this->info('Garbage collected and report sent.');
        } else {
            $this->info('No garbage to collect today.');
        }
    }

    private function getDaysFromPeriod($period)
    {
        return match($period) {
            'daily' => 1,
            'weekly' => 7,
            'half_monthly' => 15,
            'monthly' => 30,
            'half_yearly' => 180,
            'yearly' => 365,
            default => 0,
        };
    }
}