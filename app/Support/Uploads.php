<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Single place that knows which disk uploads live on and how to turn a stored
 * path into a URL. Keeps controllers, services and the model free of hardcoded
 * disk names so the same code runs on a local disk and on object storage.
 */
class Uploads
{
    public static function disk(): string
    {
        return (string) config('uploads.disk', 'public');
    }

    /**
     * URL for a stored upload path. Returns null for an empty path.
     */
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        // Already a full URL (older rows, or a disk configured with a CDN URL).
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $name = self::disk();

        try {
            $disk = Storage::disk($name);

            if (in_array($name, ['local', 'public'], true)) {
                return $disk->url($path);
            }

            // Object storage: use the configured public URL when there is one,
            // otherwise sign a temporary URL for the private bucket.
            if (filled(config("filesystems.disks.{$name}.url"))) {
                return $disk->url($path);
            }

            return $disk->temporaryUrl(
                $path,
                now()->addMinutes((int) config('uploads.temporary_url_minutes', 360))
            );
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Whether the stored path exists on the upload disk.
     */
    public static function exists(string $path): bool
    {
        return Storage::disk(self::disk())->exists($path);
    }

    /**
     * Local absolute path for the stored upload, or null when the disk is not
     * local (object storage has no filesystem path).
     */
    public static function localPath(string $path): ?string
    {
        $name = self::disk();

        if (! in_array($name, ['local', 'public'], true)) {
            return null;
        }

        return Storage::disk($name)->path($path);
    }
}
