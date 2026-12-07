<?php

namespace App\Traits;

use App\Support\Uploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait UploadImageTrait
{
    /**
     * Upload image to the configured upload disk
     */
    protected function uploadImage($image, string $folder = 'images'): string
    {
        $filename = Str::random(20) . '_' . time() . '.' . $image->getClientOriginalExtension();
        $path = $image->storeAs($folder, $filename, Uploads::disk());

        return Uploads::url($path) ?? $path;
    }

    /**
     * Upload multiple images
     */
    protected function uploadImages(array $images, string $folder = 'images'): array
    {
        $paths = [];

        foreach ($images as $image) {
            $paths[] = $this->uploadImage($image, $folder);
        }

        return $paths;
    }

    /**
     * Delete image from storage
     */
    protected function deleteImage(string $path): bool
    {
        $disk = Storage::disk(Uploads::disk());

        if ($disk->exists($path)) {
            return $disk->delete($path);
        }

        return false;
    }
}
