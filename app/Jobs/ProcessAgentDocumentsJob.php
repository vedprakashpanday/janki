<?php

namespace App\Jobs;

use App\Models\Agent;
use App\Services\MediaConverterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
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

    public function handle(MediaConverterService $converter): void
    {
        $agent = Agent::withTrashed()->find($this->agentId);
        if (!$agent || empty($this->stagedFiles)) {
            return;
        }

        $updates = [];

        foreach ($this->stagedFiles as $field => $tempPath) {
            try {
                $savedPath = $converter->convertFromPath($tempPath, 'uploads/agents');
                if ($savedPath) {
                    $updates[$field] = $savedPath;
                }
            } catch (\Throwable $e) {
                Log::error("ProcessAgentDocumentsJob failed for Agent #{$this->agentId} ({$field}): " . $e->getMessage());
            }
        }

        if (!empty($updates)) {
            $agent->update($updates);
        }
    }
}
