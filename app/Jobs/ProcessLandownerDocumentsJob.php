<?php

namespace App\Jobs;

use App\Models\Landowner;
use App\Services\MediaConverterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProcessLandownerDocumentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $landownerId;
    public array $stagedFiles;

    public function __construct(int $landownerId, array $stagedFiles)
    {
        $this->landownerId = $landownerId;
        $this->stagedFiles = $stagedFiles;
    }

    public function handle(MediaConverterService $converter): void
    {
        $landowner = Landowner::withTrashed()->find($this->landownerId);
        if (!$landowner || empty($this->stagedFiles)) {
            return;
        }

        $targetFolder = 'uploads/landowners';
        $fullDir = public_path($targetFolder);
        if (!File::exists($fullDir)) {
            File::makeDirectory($fullDir, 0775, true, true);
        } else {
            @chmod($fullDir, 0775);
        }

        $updates = [];

        foreach ($this->stagedFiles as $field => $tempPath) {
            try {
                $savedPath = $converter->convertFromPath($tempPath, $targetFolder);
                if ($savedPath) {
                    $updates[$field] = $savedPath;
                }
            } catch (\Throwable $e) {
                Log::error("ProcessLandownerDocumentsJob failed for Landowner #{$this->landownerId} ({$field}): " . $e->getMessage());
            }
        }

        if (!empty($updates)) {
            $landowner->update($updates);
        }
    }
}
