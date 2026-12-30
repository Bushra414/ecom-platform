<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

trait StreamsPrivateDocuments
{
    /**
     * Stream an uploaded document (image or PDF) inline from local or public storage.
     */
    protected function streamStoredDocument(?string $key): BinaryFileResponse
    {
        if (empty($key) || str_contains($key, '..') || preg_match('/^(?:https?:)?\/\//i', $key)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if ($disk->exists($key)) {
            $fullPath = $disk->path($key);
            $mime = $disk->mimeType($key) ?: 'application/octet-stream';

            return response()->file($fullPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline',
            ]);
        }

        abort(404);
    }
}
