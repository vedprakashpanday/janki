<?php

namespace App\Services;

use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\File;
use App\Models\Media;

class MediaConverterService
{
    public function uploadAndConvert($file)
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'heic'];
        $videoExtensions = ['mp4', 'mov', 'avi', 'mkv', 'webm'];
        $pdfExtensions = ['pdf'];

        if (in_array($extension, $imageExtensions)) {
            return $this->processImage($file, $originalName);
        } elseif (in_array($extension, $videoExtensions)) {
            return $this->processVideo($file, $originalName);
        } elseif (in_array($extension, $pdfExtensions)) {
            return $this->processPdf($file, $originalName);
        }

        // Any other raw file (Word, Excel)
        return $this->processRawFile($file, $originalName, $extension);
    }

    private function processImage($file, $originalName)
    {
        $fileName = time() . '_' . uniqid() . '.webp';
        $subFolder = 'uploads/images';
        $uploadPath = public_path($subFolder);

        if (!\Illuminate\Support\Facades\File::exists($uploadPath)) {
            \Illuminate\Support\Facades\File::makeDirectory($uploadPath, 0777, true);
        }

        $img = \Intervention\Image\Facades\Image::make($file->getRealPath());

        // 🔥 Aggressive Resizing: Max width 400px (Mobile aur web view ke liye enough hai)
        if ($img->width() > 400) {
            $img->resize(400, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }

        // 🔥 Aggressive Compression: Quality 35% par WebP (15KB - 20KB target)
        $img->encode('webp', 35)->save($uploadPath . '/' . $fileName);

        return $this->saveToDb($originalName, $subFolder . '/' . $fileName, 'image', 'webp', filesize($uploadPath . '/' . $fileName));
    }

    private function processPdf($file, $originalName)
    {
        $fileName = time() . '_' . uniqid() . '.pdf';
        $subFolder = 'uploads/pdfs';
        $uploadPath = public_path($subFolder);
        $tempPath = $file->getRealPath();

        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0777, true);
        }

        $destination = $uploadPath . '/' . $fileName;

        // 🔥 Ghostscript for ultra PDF compression (Targets 50kb-100kb) 🔥
        // Quality levels: /screen (lowest, good for viewing), /ebook (medium), /printer (high)
        $command = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/screen -dNOPAUSE -dQUIET -dBATCH -sOutputFile=" . escapeshellarg($destination) . " " . escapeshellarg($tempPath) . " 2>&1";
        shell_exec($command);

        // Fallback agar ghostscript server me na ho
        if (!file_exists($destination) || filesize($destination) == 0) {
            move_uploaded_file($tempPath, $destination);
        }

        return $this->saveToDb($originalName, $subFolder . '/' . $fileName, 'pdf', 'pdf', filesize($destination));
    }

    private function processVideo($file, $originalName)
    {
        $fileName = time() . '_' . uniqid() . '.mp4';
        $subFolder = 'uploads/videos';
        $uploadPath = public_path($subFolder);
        $tempPath = $file->getRealPath();

        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0777, true);
        }

        $destination = $uploadPath . '/' . $fileName;

        // FFMPEG Command for Heavy Compression (Max 3MB target)
        $command = "ffmpeg -i " . escapeshellarg($tempPath) . " -vcodec libx264 -crf 30 -preset fast -acodec aac $destination 2>&1";
        shell_exec($command);

        if (!file_exists($destination) || filesize($destination) == 0) {
            move_uploaded_file($tempPath, $destination);
        }

        return $this->saveToDb($originalName, $subFolder . '/' . $fileName, 'video', 'mp4', filesize($destination));
    }

    private function processRawFile($file, $originalName, $extension)
    {
        $fileName = time() . '_' . uniqid() . '.' . $extension;
        $subFolder = 'uploads/documents';
        $uploadPath = public_path($subFolder);

        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0777, true);
        }

        $file->move($uploadPath, $fileName);
        return $this->saveToDb($originalName, $subFolder . '/' . $fileName, 'document', $extension, filesize($uploadPath . '/' . $fileName));
    }

    private function saveToDb($name, $path, $type, $ext, $size)
    {
        $readableSize = ($size >= 1048576) ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 2) . ' KB';

        return Media::create([
            'original_name' => $name,
            'file_path' => $path,
            'file_type' => $type,
            'extension' => $ext,
            'file_size' => $readableSize,
        ]);
    }

    /**
     * Queue Jobs / Local temp file path se compress & convert karke custom folder me save karne ke liye
     */
    public function convertFromPath(string $tempPath, string $targetSubFolder = 'uploads/agents', ?string $originalName = null): ?string
    {
        if (!File::exists($tempPath)) {
            return null;
        }

        $originalName = $originalName ?? basename($tempPath);
        $extension = strtolower(pathinfo($tempPath, PATHINFO_EXTENSION));
        $uploadPath = public_path($targetSubFolder);

        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0775, true);
        }

        $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'heic'];
        $pdfExtensions = ['pdf'];

        // 1. Image -> WebP (400px, 35% quality)
        if (in_array($extension, $imageExtensions)) {
            $fileName = time() . '_' . uniqid() . '.webp';
            $destination = $uploadPath . '/' . $fileName;

            $img = Image::make($tempPath)->orientate();
            if ($img->width() > 400) {
                $img->resize(400, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }
            $img->encode('webp', 35)->save($destination);
            @unlink($tempPath);

            $relativePath = $targetSubFolder . '/' . $fileName;
            $this->saveToDb($originalName, $relativePath, 'image', 'webp', filesize($destination));
            return $relativePath;
        }

        // 2. PDF -> Ghostscript Compression
        if (in_array($extension, $pdfExtensions)) {
            $fileName = time() . '_' . uniqid() . '.pdf';
            $destination = $uploadPath . '/' . $fileName;

            $command = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/screen -dNOPAUSE -dQUIET -dBATCH -sOutputFile=" . escapeshellarg($destination) . " " . escapeshellarg($tempPath) . " 2>&1";
            shell_exec($command);

            if (!file_exists($destination) || filesize($destination) == 0) {
                File::move($tempPath, $destination);
            } else {
                @unlink($tempPath);
            }

            $relativePath = $targetSubFolder . '/' . $fileName;
            $this->saveToDb($originalName, $relativePath, 'pdf', 'pdf', filesize($destination));
            return $relativePath;
        }

        // 3. Any other file -> Direct move
        $fileName = time() . '_' . uniqid() . '.' . $extension;
        $destination = $uploadPath . '/' . $fileName;
        File::move($tempPath, $destination);

        $relativePath = $targetSubFolder . '/' . $fileName;
        $this->saveToDb($originalName, $relativePath, 'document', $extension, filesize($destination));
        return $relativePath;
    }

    /**
     * Social Media (FB/IG) & Blog ke liye JPG format (max 1080px, 80% quality) me save karne ke liye
     */
    public function uploadSocialImage($file, string $targetSubFolder = 'uploads/social_posts'): string
    {
        $originalName = $file->getClientOriginalName();
        $uploadPath = public_path($targetSubFolder);

        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0775, true);
            @chmod($uploadPath, 0775);
        }

        $fileName = time() . '_' . uniqid() . '.jpg';
        $destination = $uploadPath . '/' . $fileName;

        try {
            $img = Image::make($file->getRealPath())->orientate();

            if ($img->width() > 1080) {
                $img->resize(1080, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }

            $img->encode('jpg', 80)->save($destination);
        } catch (\Exception $e) {
            // Fallback: agar Intervention fail ho toh direct move_uploaded_file
            move_uploaded_file($file->getRealPath(), $destination);
        }

        $relativePath = $targetSubFolder . '/' . $fileName;
        $this->saveToDb($originalName, $relativePath, 'image', 'jpg', file_exists($destination) ? filesize($destination) : 0);

        return $relativePath;
    }
}
