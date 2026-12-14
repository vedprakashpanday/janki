<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Services\MediaConverterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProcessCustomerDocumentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $customerId;
    public array $stagedFiles;

    public function __construct(int $customerId, array $stagedFiles)
    {
        $this->customerId = $customerId;
        $this->stagedFiles = $stagedFiles;
    }

    public function handle(): void
    {
        $customer = Customer::withTrashed()->find($this->customerId);
        if (!$customer) {
            return;
        }

        $destDir = public_path('uploads/customers');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }

        $converter = new MediaConverterService();
        $convertibleExtensions = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'mp4', 'mov', 'avi', 'mkv', 'webm'];
        $updates = [];

        foreach ($this->stagedFiles as $field => $tempPath) {
            if (!file_exists($tempPath)) {
                continue;
            }

            try {
                $ext = strtolower(pathinfo($tempPath, PATHINFO_EXTENSION));
                $oldPath = $customer->$field;

                if (in_array($ext, $convertibleExtensions)) {
                    $uploadedFile = new UploadedFile(
                        $tempPath,
                        basename($tempPath),
                        mime_content_type($tempPath) ?: null,
                        null,
                        true
                    );

                    $media = $converter->uploadAndConvert($uploadedFile);
                    if ($media && !empty($media->file_path)) {
                        $updates[$field] = $media->file_path;
                    } else {
                        $newName = time() . '_' . uniqid() . '.' . $ext;
                        File::move($tempPath, $destDir . DIRECTORY_SEPARATOR . $newName);
                        $updates[$field] = 'uploads/customers/' . $newName;
                    }
                } else {
                    $newName = time() . '_' . uniqid() . '.' . $ext;
                    File::move($tempPath, $destDir . DIRECTORY_SEPARATOR . $newName);
                    $updates[$field] = 'uploads/customers/' . $newName;
                }

                if (!empty($oldPath) && $oldPath !== ($updates[$field] ?? '') && File::exists(public_path($oldPath))) {
                    File::delete(public_path($oldPath));
                }
            } catch (\Throwable $e) {
                Log::error("ProcessCustomerDocumentsJob error for field {$field}: " . $e->getMessage());
            } finally {
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }
            }
        }

        if (!empty($updates)) {
            $customer->update($updates);
        }
    }
}
