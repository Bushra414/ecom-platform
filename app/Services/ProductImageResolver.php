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
                return self::normalizeDiskUrl(Storage::disk('public')->url($trimmed));
            }
        } catch (\Throwable) {
            // Fall through safely if storage driver encounters permission or configuration issues
        }

        // 5. Existing direct public file
        if (file_exists(public_path($trimmed))) {
            return asset($trimmed);
        }

        // 6. If path starts with products/, listings/, markets/, drivers/, vehicles/, refunds/, or stores/, attempt public storage url
        if (preg_match('#^(?:products|listings|markets|drivers|vehicles|refunds|stores)/#', $trimmed)) {
            return self::normalizeDiskUrl(Storage::disk('public')->url($trimmed));
        }

        return $fallback ?? self::defaultPlaceholder();
    }

    /**
     * Resolve a specific variant ('thumbnail', 'card', 'detail', 'zoom') with graceful legacy fallback.
     *
     * @param  array<string, string>|null  $variants
     */
    public static function resolveVariant(?string $pathOrUrl, string $variant = 'card', ?array $variants = null, ?string $fallback = null): string
    {
        if (is_array($variants) && ! empty($variants[$variant])) {
            return self::resolve($variants[$variant], $fallback);
        }

        if (! empty($pathOrUrl)) {
            $trimmed = trim($pathOrUrl);
            $candidate = preg_replace(
                '#/(?:thumbnail|card|detail|zoom)\.(webp|avif|jpe?g|png)$#i',
                "/{$variant}.$1",
                $trimmed,
                1,
                $replacedCount
            );

            if ($replacedCount > 0 && is_string($candidate) && $candidate !== $trimmed) {
                try {
                    if (Storage::disk('public')->exists($candidate)) {
                        return Storage::disk('public')->url($candidate);
                    }
                } catch (\Throwable) {
                    // Fall through to primary path
                }
            }
        }

        return self::resolve($pathOrUrl, $fallback);
    }

    /**
     * Build a responsive srcset string for product detail/card images when variants exist.
     *
     * @param  array<string, string>|null  $variants
     */
    public static function resolveSrcset(?string $pathOrUrl, ?array $variants = null): string
    {
        $widths = [
            'card' => '400w',
            'detail' => '1200w',
            'zoom' => '1800w',
        ];

        $entries = [];
        foreach ($widths as $variantName => $widthDescriptor) {
            if (is_array($variants) && ! empty($variants[$variantName])) {
                $entries[] = self::resolve($variants[$variantName]).' '.$widthDescriptor;
            } elseif (! empty($pathOrUrl)) {
                $candidate = preg_replace(
                    '#/(?:thumbnail|card|detail|zoom)\.(webp|avif|jpe?g|png)$#i',
                    "/{$variantName}.$1",
                    trim($pathOrUrl),
                    1,
                    $count
                );

                if ($count > 0 && is_string($candidate)) {
                    try {
                        if (Storage::disk('public')->exists($candidate)) {
                            $entries[] = Storage::disk('public')->url($candidate).' '.$widthDescriptor;
                        }
                    } catch (\Throwable) {
                    }
                }
            }
        }

        return implode(', ', $entries);
    }

    /**
     * Clean SVG placeholder matching Shaabyati brand palette (#0E1B2E and #E89725).
     */
    public static function defaultPlaceholder(): string
    {
        return 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200"><rect width="200" height="200" fill="%230E1B2E"/><circle cx="100" cy="100" r="45" fill="%23132238" stroke="%231e3557" stroke-width="2"/><path d="M75 115 L92 92 L105 106 L118 88 L135 115 Z" fill="%23E89725" opacity="0.8"/><circle cx="90" cy="80" r="8" fill="%23FEA619"/></svg>';
    }

    private static function normalizeDiskUrl(string $url): string
    {
        if (str_starts_with($url, '/')) {
            return asset(ltrim($url, '/'));
        }

        return $url;
    }
}
