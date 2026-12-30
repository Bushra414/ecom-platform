<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Services\ProductImageResolver;
use Illuminate\Support\Collection;

class RelevantProductsMatcher
{
    private const MAX_CANDIDATES = 5;

    public function __construct(
        private readonly GtinValidator $gtinValidator,
        private readonly ProductNormalizer $normalizer,
        private readonly ProductFingerprintService $fingerprintService,
    ) {}

    /**
     * Find the most relevant existing catalog products for a single normalized bulk-import row.
     *
     * @param  array<string, mixed>  $normalizedRow
     * @return array{
     *     status: string,
     *     candidates: array<int, array<string, mixed>>
     * }
     */
    public function match(array $normalizedRow, ?Category $category = null): array
    {
        $candidates = collect();
        $gtinValidation = $this->gtinValidator->validate($normalizedRow['gtin'] ?? null);
        $validGtin = $gtinValidation['valid'] ? $gtinValidation['normalized'] : null;

        $rowFp = $this->fingerprintService->fromRow($normalizedRow, $category);
        $rowName = trim((string) (($normalizedRow['name_en'] ?? '') ?: ($normalizedRow['name_ar'] ?? '')));
        $rowTokens = $this->normalizer->tokenize($rowName);

        // 1. Exact validated GTIN match
        if ($validGtin !== null) {
            $gtinMatches = Product::query()
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('variants', fn ($q) => $q->where('gtin', $validGtin))
                ->with(['brand', 'primaryCategory', 'variants.listings.media', 'attributeValues.attribute'])
                ->limit(3)
                ->get();

            $candidates = $candidates->merge($gtinMatches);
        }

        // 2. Exact model number lookup (narrowed by category when present)
        if ($rowFp['model'] !== '') {
            $modelRaw = trim((string) ($normalizedRow['model'] ?? ''));
            $modelMatches = Product::query()
                ->where('catalog_status', CatalogStatus::Active)
                ->whereNotNull('model')
                ->when($category, fn ($q) => $q->where('primary_category_id', $category->id))
                ->where(function ($q) use ($modelRaw): void {
                    $q->where('model', 'LIKE', "%{$modelRaw}%");
                })
                ->with(['brand', 'primaryCategory', 'variants.listings.media', 'attributeValues.attribute'])
                ->limit(15)
                ->get();

            $candidates = $candidates->merge($modelMatches);
        }

        // 3. Brand/category + token candidate discovery
        if ($candidates->count() < 15 && ! empty($rowTokens)) {
            $searchTokens = array_slice(
                array_values(array_filter($rowTokens, fn (string $t): bool => mb_strlen($t) >= 3)),
                0,
                3
            );

            $textQuery = Product::query()
                ->where('catalog_status', CatalogStatus::Active)
                ->when($category, fn ($q) => $q->where('primary_category_id', $category->id))
                ->with(['brand', 'primaryCategory', 'variants.listings.media', 'attributeValues.attribute']);

            if (! empty($searchTokens)) {
                $textQuery->where(function ($nested) use ($searchTokens): void {
                    foreach ($searchTokens as $token) {
                        $nested->orWhere('name_en', 'LIKE', "%{$token}%")
                            ->orWhere('name_ar', 'LIKE', "%{$token}%")
                            ->orWhere('model', 'LIKE', "%{$token}%");
                    }
                });
            }

            $candidates = $candidates->merge($textQuery->limit(40)->get());
        }

        $uniqueCandidates = $candidates->unique('id')->values();
        if ($uniqueCandidates->isEmpty()) {
            return ['status' => 'none', 'candidates' => []];
        }

        $scored = $this->scoreCandidates($uniqueCandidates, $normalizedRow, $rowFp, $rowName, $validGtin);

        $top = $scored
            ->filter(fn (array $item): bool => $item['tier'] !== 'none')
            ->sortByDesc('rank')
            ->take(self::MAX_CANDIDATES)
            ->values();

        if ($top->isEmpty()) {
            return ['status' => 'none', 'candidates' => []];
        }

        $bestTier = $top->first()['tier'];
        $status = match ($bestTier) {
            'strong' => 'strong',
            'possible' => 'possible',
            default => 'none',
        };

        // Strip internal numeric rank before exposing to merchants
        $publicCandidates = $top->map(function (array $item): array {
            unset($item['rank']);

            return $item;
        })->all();

        return [
            'status' => $status,
            'candidates' => $publicCandidates,
        ];
    }

    /**
     * @param  Collection<int, Product>  $candidates
     * @param  array<string, mixed>  $normalizedRow
     * @param  array<string, mixed>  $rowFp
     * @return Collection<int, array<string, mixed>>
     */
    private function scoreCandidates(
        Collection $candidates,
        array $normalizedRow,
        array $rowFp,
        string $rowName,
        ?string $validGtin,
    ): Collection {
        return $candidates->map(function (Product $product) use ($rowFp, $rowName, $validGtin): array {
            $productFp = $this->fingerprintService->fromProduct($product);
            $comparison = $this->fingerprintService->compare($rowFp, $productFp);

            $matchingVariant = $validGtin !== null
                ? $product->variants->first(fn (ProductVariant $v): bool => $v->gtin === $validGtin)
                : $product->variants->first();

            $gtinMatches = $validGtin !== null && $matchingVariant !== null && $matchingVariant->gtin === $validGtin;

            $bestNameSim = max(
                $this->normalizer->tokenSimilarity($rowName, (string) ($product->name_en ?? '')),
                $this->normalizer->tokenSimilarity($rowName, (string) ($product->name_ar ?? ''))
            );
            $bestFuzzySim = max(
                $this->normalizer->stringSimilarity($rowName, (string) ($product->name_en ?? '')),
                $this->normalizer->stringSimilarity($rowName, (string) ($product->name_ar ?? ''))
            );

            $reasons = [];
            $conflictMessages = [];

            if ($gtinMatches) {
                $reasons[] = 'Barcode (GTIN) matches exactly.';
            }
            if ($comparison['brand_match'] === true) {
                $reasons[] = 'Same brand.';
            }
            if ($comparison['model_match'] === true) {
                $reasons[] = 'Exact manufacturer model number match.';
            }
            if (! empty($comparison['matched_attributes'])) {
                $reasons[] = 'Matching specifications: '.implode(', ', $comparison['matched_attributes']).'.';
            }
            if ($bestNameSim >= 0.5 || $bestFuzzySim >= 0.72) {
                $reasons[] = 'Very similar product name.';
            }

            foreach ($comparison['conflicting_attributes'] as $conflict) {
                $conflictMessages[] = sprintf(
                    '%s differs (uploaded: %s, catalog: %s)',
                    ucfirst(str_replace('_', ' ', $conflict['code'])),
                    $conflict['row_value'],
                    $conflict['catalog_value'],
                );
            }

            $tier = 'none';
            $rank = 0;

            if ($comparison['model_match'] === false && ! $gtinMatches) {
                $tier = 'none';
                $rank = 0;
            } elseif ($gtinMatches && ! $comparison['has_critical_conflict']) {
                $tier = 'strong';
                $rank = 1000;
            } elseif ($gtinMatches && $comparison['has_critical_conflict']) {
                $tier = 'possible';
                $rank = 800;
            } elseif (
                $comparison['brand_match'] === true
                && $comparison['model_match'] === true
                && ! $comparison['has_critical_conflict']
            ) {
                $tier = 'strong';
                $rank = 900 + count($comparison['matched_attributes']) * 10;
            } elseif (
                $comparison['brand_match'] === true
                && $comparison['model_match'] === true
                && $comparison['has_critical_conflict']
            ) {
                $tier = 'possible';
                $rank = 650;
            } elseif (
                $rowFp['category_id'] !== null
                && $rowFp['category_id'] === $productFp['category_id']
                && $comparison['brand_match'] === true
                && count($comparison['matched_attributes']) >= 2
                && ! $comparison['has_critical_conflict']
            ) {
                $tier = 'strong';
                $rank = 750 + count($comparison['matched_attributes']) * 10;
            } elseif (
                ! $comparison['has_critical_conflict']
                && ($bestNameSim >= 0.45 || $bestFuzzySim >= 0.68 || ($comparison['model_match'] === true))
            ) {
                $tier = 'possible';
                $rank = (int) round(max($bestNameSim, $bestFuzzySim) * 500) + count($comparison['matched_attributes']) * 15;
            } elseif (
                $comparison['has_critical_conflict']
                && ($bestNameSim >= 0.6 || $bestFuzzySim >= 0.8)
            ) {
                // Surface similar products with conflicts so merchants see why they are NOT auto-matched
                $tier = 'possible';
                $rank = (int) round(max($bestNameSim, $bestFuzzySim) * 350);
            }

            $firstMedia = $product->variants
                ->flatMap(fn (ProductVariant $v) => $v->listings ?? collect())
                ->flatMap(fn ($l) => $l->media ?? collect())
                ->first();

            return [
                'tier' => $tier,
                'rank' => $rank,
                'product_id' => $product->id,
                'product_public_id' => $product->public_id,
                'variant_id' => $matchingVariant?->id,
                'variant_public_id' => $matchingVariant?->public_id,
                'name_ar' => $product->name_ar,
                'name_en' => $product->name_en,
                'brand' => $product->brand?->name,
                'model' => $product->model,
                'category' => $product->primaryCategory?->name,
                'gtin' => $matchingVariant?->gtin,
                'gtin_matches' => $gtinMatches,
                'image_url' => $firstMedia
                    ? ProductImageResolver::resolveVariant($firstMedia->object_key, 'card', $firstMedia->variants)
                    : $product->primary_image_url,
                'specifications' => $product->attributeValues
                    ->take(6)
                    ->map(fn ($av): array => [
                        'name' => $av->attribute?->name,
                        'value' => $av->display_value,
                    ])
                    ->filter(fn (array $s): bool => $s['value'] !== '')
                    ->values()
                    ->all(),
                'reasons' => $reasons,
                'conflicts' => $conflictMessages,
                'has_critical_conflict' => $comparison['has_critical_conflict'],
            ];
        });
    }
}
