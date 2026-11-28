<?php

namespace App\Jobs;

use App\Services\Images\ImageOptimizationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OptimizeImageVariantsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 300;

    /**
     * @param  array<int, string>  $variantNames
     */
    public function __construct(
        public readonly string $originalKey,
        public readonly string $sourceMime,
        public readonly string $baseDir,
        public readonly string $disk,
        public readonly array $variantNames,
        public readonly bool $retainOriginal = false,
    ) {}

    public function uniqueId(): string
    {
        return md5($this->disk.':'.$this->originalKey);
    }

    public function handle(ImageOptimizationService $optimizer): void
    {
        if (! Storage::disk('local')->exists($this->originalKey)) {
            return;
        }

        $tempPath = Storage::disk('local')->path($this->originalKey);
        $generated = $optimizer->optimizeVariantsFromPath($tempPath, $this->sourceMime, $this->variantNames);

        foreach ($generated as $name => $payload) {
            $path = "{$this->baseDir}/{$name}.{$payload['extension']}";
            Storage::disk($this->disk)->put($path, $payload['binary']);
        }

        if (! $this->retainOriginal) {
            Storage::disk('local')->delete($this->originalKey);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('OptimizeImageVariantsJob failed.', [
            'original_key' => $this->originalKey,
            'base_dir' => $this->baseDir,
            'error' => $exception->getMessage(),
        ]);
    }
}
