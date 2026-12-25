<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait ResolvesUploadUrls
{
    /**
     * Get the URL of an uploaded file on the public disk.
     *
     * Object storage stays private, so its URLs are signed. Signing from the start of the day keeps
     * each URL stable between renders, which lets browsers reuse the image they already have.
     */
    protected function uploadUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk('public');

        if (config('filesystems.disks.public.driver') === 's3') {
            return $disk->temporaryUrl($path, today()->addDays(2), ['start_time' => today()]);
        }

        return $disk->exists($path) ? $disk->url($path) : null;
    }
}
