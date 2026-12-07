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

        // 4. Known storage prefixes resolve directly without filesystem stat() I/O
        if (preg_match('#^(?:categories|products|listings|markets|drivers|vehicles|refunds|stores)/#', $trimmed)) {
            return self::normalizeDiskUrl(Storage::disk('public')->url($trimmed));
        }

        // 5. Stored on Laravel public disk (storage/app/public/...)
        try {
            if (Storage::disk('public')->exists($trimmed)) {
                return self::normalizeDiskUrl(Storage::disk('public')->url($trimmed));
            }
        } catch (\Throwable) {
            // Fall through safely if storage driver encounters permission or configuration issues
        }

        // 6. Existing direct public file
        if (file_exists(public_path($trimmed))) {
            return asset($trimmed);
        }

        return $fallback ?? self::defaultPlaceholder();
    }

    /**
     * Resolve a category's image URL, falling back to curated local category assets by slug.
     */
    public static function resolveCategoryImage(?string $imagePath, ?string $slug = null): string
    {
        if (! empty($imagePath)) {
            $resolved = self::resolve($imagePath, '');
            if ($resolved !== '') {
                return $resolved;
            }
        }

        $slugMap = [
            'electronics' => 'images/categories/electronics.jpg',
            'mobile-phones' => 'images/categories/smartphones.jpg',
            'smartphones' => 'images/categories/smartphones.jpg',
            'televisions' => 'images/categories/tvs.svg',
            'laptops-computers' => 'images/categories/laptops.jpg',
            'gaming-consoles' => 'images/categories/electronics/gaming.jpg',
            'audio-headphones' => 'images/categories/electronics/headphones.jpg',
            'accessories' => 'images/categories/electronics/covers.jpg',
            'powerbanks' => 'images/categories/electronics/powerbanks.jpg',
            'wearables' => 'images/categories/electronics/wearables.jpg',
            'headphones' => 'images/categories/electronics/headphones.jpg',
            'data-storage' => 'images/categories/electronics/data-storage.jpg',
            'cameras' => 'images/categories/electronics/cameras.jpg',
            'tablets' => 'images/categories/electronics/tablets.jpg',
            'networking' => 'images/categories/electronics/networking.jpg',
            'printers' => 'images/categories/electronics/printers.jpg',
            'controllers' => 'images/categories/electronics/controllers.jpg',
            'covers' => 'images/categories/electronics/covers.jpg',
            'games' => 'images/categories/electronics/games.jpg',
            'home-audio' => 'images/categories/electronics/home-audio.svg',
            'monitors' => 'images/categories/electronics/monitors.svg',
            'input-devices' => 'images/categories/electronics/input-devices.svg',
            'speakers' => 'images/categories/electronics/speakers.svg',
            'receivers' => 'images/categories/electronics/receivers.svg',
            'chargers-cables' => 'images/categories/electronics/chargers-cables.svg',
            'surveillance-cameras' => 'images/categories/electronics/surveillance-cameras.svg',
            'home-appliances' => 'images/categories/home-appliances.svg',
            'refrigerators' => 'storage/categories/refrigerators.png',
            'washing-machines' => 'storage/categories/washing-machines.png',
            'air-conditioners' => 'storage/categories/air-conditioners.png',
            'vacuum-cleaners' => 'storage/categories/vacuum-cleaners.png',
            'kitchen-appliances' => 'images/categories/kitchen-gear.svg',
            'fashion-clothing' => 'images/categories/mens-fashion.svg',
            'mens-clothing' => 'images/categories/mens-fashion.svg',
            'womens-clothing' => 'images/categories/womens-fashion.svg',
            'kids-clothing' => 'images/categories/kids-clothing.svg',
            'furniture-home-decor' => 'images/categories/furniture-home-decor.jpg',
            'textiles-fabrics' => 'images/categories/textiles-fabrics.jpg',
            'automotive-parts' => 'images/categories/automotive-parts.jpg',
            'books-literature' => 'images/categories/books-literature.jpg',
            'stationery-office' => 'images/categories/stationery-office.jpg',
            'crafts-jewelry-gifts' => 'images/categories/crafts-jewelry-gifts.jpg',
            'footwear-leather' => 'images/categories/footwear-leather.jpg',
            'beauty-personal-care' => 'images/categories/beauty-personal-care.jpg',
            'tools-hardware' => 'images/categories/tools-hardware.jpg',
            'sports-outdoors' => 'images/categories/sports-outdoors.jpg',
            'baby-toys' => 'images/categories/baby-toys.jpg',
        ];

        $normalizedSlug = strtolower(trim((string) $slug));
        if ($normalizedSlug !== '' && isset($slugMap[$normalizedSlug]) && file_exists(public_path($slugMap[$normalizedSlug]))) {
            return asset($slugMap[$normalizedSlug]);
        }

        return self::defaultPlaceholder();
    }

    /**
     * Resolve a commercial district's banner image URL, falling back to curated local district photos.
     */
    public static function resolveDistrictImage(?string $imagePath, ?string $slug = null): string
    {
        if (! empty($imagePath)) {
            $resolved = self::resolve($imagePath, '');
            if ($resolved !== '') {
                return $resolved;
            }
        }

        $slugMap = [
            'abdel-aziz' => 'images/districts/abdel-aziz.jpg',
            'el-bustan' => 'images/districts/el-bustan.jpg',
            'el-mansheya' => 'images/districts/el-mansheya.jpg',
            'el-mosky' => 'images/districts/el-mosky.jpg',
        ];

        $normalizedSlug = strtolower(trim((string) $slug));
        foreach ($slugMap as $needle => $assetPath) {
            if ($normalizedSlug !== '' && str_contains($normalizedSlug, $needle) && file_exists(public_path($assetPath))) {
                return asset($assetPath);
            }
        }

        $fallbacks = array_values($slugMap);
        $index = $normalizedSlug !== '' ? abs(crc32($normalizedSlug)) % count($fallbacks) : 0;
        $chosen = $fallbacks[$index];

        return file_exists(public_path($chosen)) ? asset($chosen) : self::defaultPlaceholder();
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
        return asset('images/shaabyati-logo.svg');
    }

    private static function normalizeDiskUrl(string $url): string
    {
        if (str_starts_with($url, '/')) {
            return asset(ltrim($url, '/'));
        }

        return $url;
    }
}
