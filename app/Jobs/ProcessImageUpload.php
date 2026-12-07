<?php

namespace App\Jobs;

use App\Models\Report;
use App\Support\Uploads;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessImageUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private Report $report,
        private array $imagePaths
    ) {}

    public function handle(): void
    {
        foreach ($this->imagePaths as $path) {
            if (! Uploads::exists($path)) {
                continue;
            }

            // On a local disk the file can be rewritten in place; object
            // storage has no local path, so those files are left untouched.
            $fullPath = Uploads::localPath($path);

            if ($fullPath !== null && file_exists($fullPath)) {
                // Image optimization logic here
                // Example: resize to multiple sizes
            }
        }
    }
}
