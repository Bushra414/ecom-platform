<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class ProductImageResolver
{
    /**
     * Resolve any image reference to a valid browser-accessible URL.
     */
    public static function resolve(?string $pathOrUrl, ?string $fallback = null): string
    {
        if (empty($pathOrUrl)) {
            return $fallback ?? self::defaultPlaceholder();
        }

        $trimmed = trim($pathOrUrl);

        // 0. Unwrap accidental storage/ or /storage/ prefix prepended to absolute URLs (e.g. Storage::url(http://...))
        if (preg_match('#^/?storage/(https?://.+)#i', $trimmed, $matches)) {
            return $matches[1];
        }

        // 1. Absolute URLs (http://, https://, protocol-relative //)
        if (preg_match('/^(?:https?:)?\/\//i', $trimmed)) {
            return $trimmed;
        }

        // 2. Data URLs (base64 encoded images)
        if (str_starts_with($trimmed, 'data:image/')) {
            return $trimmed;
        }

        // 3. Already pointing to storage/ or /storage/
        if (str_starts_with($trimmed, 'storage/')) {
            return asset($trimmed);
        }
        if (str_starts_with($trimmed, '/storage/')) {
            return asset(ltrim($trimmed, '/'));
        }

        // 4. Stored on Laravel public disk (storage/app/public/...)
        try {
            if (Storage::disk('public')->exists($trimmed)) {
                return Storage::disk('public')->url($trimmed);
            }
        } catch (\Throwable) {
            // Fall through safely if storage driver encounters permission or configuration issues
        }

        // 5. Existing direct public file
        if (file_exists(public_path($trimmed))) {
            return asset($trimmed);
        }

        // 6. Check if file exists on local (private) disk and copy to public disk for web serving
        try {
            if (Storage::disk('local')->exists($trimmed)) {
                $content = Storage::disk('local')->get($trimmed);
                if ($content !== null) {
                    Storage::disk('public')->put($trimmed, $content);

                    return Storage::disk('public')->url($trimmed);
                }
            }
        } catch (\Throwable) {
            // Fall through safely
        }

        // 7. If path starts with listings/ or stores/, attempt standard public storage url
        if (str_starts_with($trimmed, 'listings/') || str_starts_with($trimmed, 'stores/')) {
            return Storage::disk('public')->url($trimmed);
        }

        return $fallback ?? self::defaultPlaceholder();
    }

    /**
     * Clean SVG placeholder matching Shaabyati brand palette (#0E1B2E and #E89725).
     */
    public static function defaultPlaceholder(): string
    {
        return 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200"><rect width="200" height="200" fill="%230E1B2E"/><circle cx="100" cy="100" r="45" fill="%23132238" stroke="%231e3557" stroke-width="2"/><path d="M75 115 L92 92 L105 106 L118 88 L135 115 Z" fill="%23E89725" opacity="0.8"/><circle cx="90" cy="80" r="8" fill="%23FEA619"/></svg>';
    }
}
