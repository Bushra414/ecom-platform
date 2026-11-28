<?php

namespace App\Services\Images;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;

class ImageOptimizationService
{
    public function hasDriver(): bool
    {
        return $this->resolveDriverName() !== null;
    }

    public function resolveDriverName(): ?string
    {
        $configured = (string) config('images.driver', 'auto');

        if ($configured === 'imagick') {
            return extension_loaded('imagick') ? 'imagick' : null;
        }

        if ($configured === 'gd') {
            return extension_loaded('gd') ? 'gd' : null;
        }

        if (extension_loaded('imagick')) {
            return 'imagick';
        }

        if (extension_loaded('gd')) {
            return 'gd';
        }

        return null;
    }

    public function supportsFormat(string $format): bool
    {
        $driver = $this->resolveDriverName();
        $format = strtolower($format);

        if ($driver === 'imagick' && class_exists(\Imagick::class)) {
            $formats = array_map('strtolower', \Imagick::queryFormats());

            return match ($format) {
                'webp' => in_array('webp', $formats, true),
                'avif' => in_array('avif', $formats, true),
                'jpg', 'jpeg' => in_array('jpeg', $formats, true) || in_array('jpg', $formats, true),
                'png' => in_array('png', $formats, true),
                default => false,
            };
        }

        if ($driver === 'gd' && function_exists('gd_info')) {
            $info = gd_info();

            return match ($format) {
                'webp' => ! empty($info['WebP Support']),
                'avif' => ! empty($info['AVIF Support']) && function_exists('imageavif'),
                'jpg', 'jpeg' => ! empty($info['JPEG Support']),
                'png' => ! empty($info['PNG Support']),
                default => false,
            };
        }

        return false;
    }

    /**
     * Validate uploaded image bytes, MIME type, size, and pixel dimensions (decompression bomb protection).
     *
     * @return array{mime: string, width: int, height: int}
     */
    public function validateUploadedImage(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'image' => [__('The uploaded image failed to upload cleanly.')],
            ]);
        }

        $maxKb = (int) config('images.max_upload_kb', 8192);
        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0 || $sizeBytes > ($maxKb * 1024)) {
            throw ValidationException::withMessages([
                'image' => [__('The image must not exceed :max KB.', ['max' => $maxKb])],
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'image' => [__('The uploaded image file could not be read.')],
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);
        $allowedMimes = (array) config('images.allowed_mimes', ['image/jpeg', 'image/png', 'image/webp']);

        if (! in_array($detectedMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'image' => [__('Unsupported image format (:mime). Only JPEG, PNG, and WebP are allowed.', ['mime' => $detectedMime])],
            ]);
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw ValidationException::withMessages([
                'image' => [__('The uploaded file is corrupted or not a valid image.')],
            ]);
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        $maxWidth = (int) config('images.max_width', 6000);
        $maxHeight = (int) config('images.max_height', 6000);
        $maxPixels = (int) config('images.max_pixels', 25_000_000);

        if ($width > $maxWidth || $height > $maxHeight || ($width * $height) > $maxPixels) {
            throw ValidationException::withMessages([
                'image' => [__('Image dimensions (:w×:h) exceed the maximum allowed limit.', ['w' => $width, 'h' => $height])],
            ]);
        }

        return [
            'mime' => $detectedMime,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Generate optimized binary payloads for each requested variant.
     *
     * @param  array<int, string>  $variantNames
     * @return array<string, array{binary: string, extension: string, mime: string, width: int, height: int, bytes: int}>
     */
    public function optimizeVariantsFromPath(string $sourcePath, string $sourceMime, array $variantNames): array
    {
        $manager = $this->createImageManager();
        $targetFormat = $this->resolveOutputFormat($sourceMime);

        $results = [];
        foreach ($variantNames as $variantName) {
            $spec = config("images.variants.{$variantName}");
            if (! is_array($spec)) {
                continue;
            }

            // Re-read fresh copy per variant so resizing one never degrades another
            $image = $manager->read($sourcePath);
            $image = $this->applyVariantTransform($image, (int) $spec['width'], (int) $spec['height'], (string) ($spec['mode'] ?? 'scale_down'));

            $encoded = $this->encodeImage($image, $targetFormat);

            $results[$variantName] = [
                'binary' => $encoded->toString(),
                'extension' => $targetFormat,
                'mime' => $encoded->mediaType(),
                'width' => $image->width(),
                'height' => $image->height(),
                'bytes' => strlen($encoded->toString()),
            ];
        }

        return $results;
    }

    public function resolveOutputFormat(string $sourceMime): string
    {
        if (config('images.enable_avif', false) && $this->supportsFormat('avif')) {
            return 'avif';
        }

        $preferred = strtolower((string) config('images.default_format', 'webp'));
        if ($this->supportsFormat($preferred)) {
            return $preferred;
        }

        // Preserve transparency for PNG when WebP is unavailable
        if ($sourceMime === 'image/png' && $this->supportsFormat('png')) {
            return 'png';
        }

        if ($this->supportsFormat('jpg')) {
            return 'jpg';
        }

        Log::warning('No supported output image codec found for optimization; falling back to source format.');

        return match ($sourceMime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }

    private function createImageManager(): ImageManager
    {
        $driver = $this->resolveDriverName();

        return match ($driver) {
            'imagick' => new ImageManager(new ImagickDriver),
            'gd' => new ImageManager(new GdDriver),
            default => throw new \RuntimeException('Neither GD nor Imagick PHP extension is enabled for image processing.'),
        };
    }

    private function applyVariantTransform(ImageInterface $image, int $maxWidth, int $maxHeight, string $mode): ImageInterface
    {
        if ($mode === 'cover') {
            $targetW = min($maxWidth, $image->width());
            $targetH = min($maxHeight, $image->height());

            return $image->cover($targetW, $targetH);
        }

        return $image->scaleDown(width: $maxWidth, height: $maxHeight);
    }

    private function encodeImage(ImageInterface $image, string $format): EncodedImageInterface
    {
        $quality = (int) config("images.quality.{$format}", 82);

        return match ($format) {
            'webp' => $image->encodeUsingFormat(Format::WEBP, quality: $quality),
            'avif' => $image->encodeUsingFormat(Format::AVIF, quality: $quality),
            'png' => $image->encodeUsingFormat(Format::PNG),
            default => $image->encodeUsingFormat(Format::JPEG, quality: $quality),
        };
    }
}
