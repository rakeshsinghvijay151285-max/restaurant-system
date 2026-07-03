<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

/**
 * Image Upload Service
 *
 * Handles image uploads to configured disk (local or S3).
 * Uses Laravel Filesystem; set FILESYSTEM_DISK=s3 and AWS_* for S3.
 * Stores under folders like restaurants/, menu-items/, avatars/ for organization.
 */
class ImageUploadService
{
    protected string $disk;

    public function __construct()
    {
        $this->disk = config('filesystems.default');
    }

    /**
     * Upload image and return stored path (S3 key or relative path).
     *
     * @param  UploadedFile  $file  Validated image file
     * @param  string  $folder  e.g. 'restaurants', 'menu-items', 'avatars'
     * @param  string|null  $oldPath  Previous path to delete (optional)
     * @return string Stored path/key
     */
    public function upload(UploadedFile $file, string $folder = 'uploads', ?string $oldPath = null): string
    {
        $this->deleteIfExists($oldPath);

        $name = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $folder.'/'.date('Y/m/d').'/'.$name;

        Storage::disk($this->disk)->put($path, file_get_contents($file->getRealPath()), 'public');

        return $path;
    }

    /**
     * Get full URL for a stored path (works for S3 with bucket URL).
     */
    public function url(string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        return Storage::disk($this->disk)->url($path);
    }

    /**
     * Delete file at path if it exists.
     */
    public function deleteIfExists(?string $path): void
    {
        if ($path && Storage::disk($this->disk)->exists($path)) {
            Storage::disk($this->disk)->delete($path);
        }
    }
}
