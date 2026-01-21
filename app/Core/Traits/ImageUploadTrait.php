<?php

namespace App\Core\Traits;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;

trait ImageUploadTrait
{
    /**
     * Upload image to storage
     *
     * @param UploadedFile $file
     * @param string $directory
     * @param string $disk
     * @return string|null
     */
    protected function uploadImage(UploadedFile $file, string $directory = 'uploads', string $disk = 'public'): ?string
    {
        try {
            if (!$file->isValid()) {
                Log::warning('Invalid file uploaded: ' . $file->getErrorMessage());
                return null;
            }

            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs($directory, $filename, $disk);

            return $path;
        } catch (\Exception $e) {
            Log::error('Image upload error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Upload multiple images
     *
     * @param array $files
     * @param string $directory
     * @param string $disk
     * @return array
     */
    protected function uploadMultipleImages(array $files, string $directory = 'uploads', string $disk = 'public'): array
    {
        $paths = [];

        foreach ($files as $file) {
            $path = $this->uploadImage($file, $directory, $disk);
            if ($path) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * Delete image from storage
     *
     * @param string $path
     * @param string $disk
     * @return bool
     */
    protected function deleteImage(string $path, string $disk = 'public'): bool
    {
        try {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->delete($path);
            }
            return false;
        } catch (\Exception $e) {
            Log::error('Image delete error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get image URL
     *
     * @param string $path
     * @param string $disk
     * @return string|null
     */
    protected function getImageUrl(string $path, string $disk = 'public'): ?string
    {
        try {
            if (!$path) {
                return null;
            }

            if (Storage::disk($disk)->exists($path)) {
                if ($disk === 'public') {
                    return asset('storage/' . $path);
                }
                // For other disks, return the storage URL
                return '/storage/' . $path;
            }
            return null;
        } catch (\Exception $e) {
            Log::error('Get image URL error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update image - delete old and upload new
     *
     * @param UploadedFile $newFile
     * @param string $oldPath
     * @param string $directory
     * @param string $disk
     * @return string|null
     */
    protected function updateImage(UploadedFile $newFile, ?string $oldPath = null, string $directory = 'uploads', string $disk = 'public'): ?string
    {
        // Delete old image if exists
        if ($oldPath) {
            $this->deleteImage($oldPath, $disk);
        }

        // Upload new image
        return $this->uploadImage($newFile, $directory, $disk);
    }
}
