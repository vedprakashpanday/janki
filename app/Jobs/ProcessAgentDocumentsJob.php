<?php

namespace App\Jobs;

use App\Models\Agent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProcessAgentDocumentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $agentId;
    public array $stagedFiles;

    public function __construct(int $agentId, array $stagedFiles)
    {
        $this->agentId = $agentId;
        $this->stagedFiles = $stagedFiles;
    }

    public function handle(): void
    {
        $agent = Agent::withTrashed()->find($this->agentId);
        if (!$agent || empty($this->stagedFiles)) {
            return;
        }

        $destDir = public_path('uploads/agents');
        if (!File::exists($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }

        $updates = [];

        foreach ($this->stagedFiles as $field => $tempPath) {
            if (!File::exists($tempPath)) {
                continue;
            }

            try {
                $ext = strtolower(pathinfo($tempPath, PATHINFO_EXTENSION));
                $finalName = time() . '_' . uniqid() . '.' . $ext;
                $finalPath = $destDir . DIRECTORY_SEPARATOR . $finalName;

                // Agar image hai aur GD/Intervention available hai to light compress karein, warna direct move
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && class_exists(\Intervention\Image\Facades\Image::class)) {
                    \Intervention\Image\Facades\Image::make($tempPath)
                        ->orientate()
                        ->resize(1200, null, function ($constraint) {
                            $constraint->aspectRatio();
                            $constraint->upsize();
                        })
                        ->save($finalPath, 75);
                    @unlink($tempPath);
                } else {
                    File::move($tempPath, $finalPath);
                }

                $updates[$field] = 'uploads/agents/' . $finalName;
            } catch (\Throwable $e) {
                Log::error("ProcessAgentDocumentsJob failed for Agent #{$this->agentId} ({$field}): " . $e->getMessage());
            }
        }

        if (!empty($updates)) {
            $agent->update($updates);
        }
    }
}