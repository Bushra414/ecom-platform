<?php

namespace App\Modules\Catalog\Services\BulkImport;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\GtinValidator;
use App\Modules\Catalog\Services\ProductNormalizer;
use App\Modules\Stores\Models\Store;

class BulkRowValidator
{
    public function __construct(
        private readonly GtinValidator $gtinValidator,
        private readonly ProductNormalizer $normalizer,
    ) {}

    /**
     * Validate and normalize a single parsed spreadsheet row.
     *
     * @param  array<string, mixed>  $raw
     * @param  array<string, bool>  $seenFingerprints
     * @return array{
     *     normalized: array<string, mixed>,
     *     errors: array<int, string>,
     *     category: ?Category,
     *     duplicate_key: string
     * }
     */
    public function validate(array $raw, Store $store, array $seenFingerprints = []): array
    {
        $errors = [];

        $nameAr = trim((string) ($raw['name_ar'] ?? ''));
        $nameEn = trim((string) ($raw['name_en'] ?? ''));

        if ($nameAr === '' && $nameEn === '') {
            $errors[] = 'Missing product name.';
        }

        // Price (supports Arabic-Indic digits)
        $priceRaw = strtr((string) ($raw['price'] ?? ''), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $priceRaw = str_replace([',', ' ', '٫'], ['', '', '.'], $priceRaw);
        $price = is_numeric($priceRaw) ? (float) $priceRaw : null;
        if ($price === null || $price <= 0) {
            $errors[] = 'Invalid price. Please enter a number greater than zero.';
        }

        // Stock quantity (supports Arabic-Indic digits)
        $stockRaw = strtr((string) ($raw['stock_quantity'] ?? ''), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $stockRaw = str_replace([',', ' '], '', $stockRaw);
        if ($stockRaw === '' || ! is_numeric($stockRaw) || (float) $stockRaw < 0 || floor((float) $stockRaw) != (float) $stockRaw) {
            $stock = null;
            $errors[] = 'Invalid stock quantity. Please enter a whole number of 0 or more.';
        } else {
            $stock = (int) $stockRaw;
        }

        // Category resolution & store permission check
        $categoryInput = trim((string) ($raw['category'] ?? ''));
        $category = null;
        if ($categoryInput === '') {
            $errors[] = 'Missing category.';
        } else {
            $category = $this->resolveCategory($categoryInput);
            if (! $category) {
                $errors[] = "Category not recognized: {$categoryInput}.";
            } elseif (! $category->is_assignable) {
                $errors[] = "Category '{$categoryInput}' is a parent category. Please choose a specific subcategory.";
            } elseif (! $store->isCategoryAllowed($category->id)) {
                $errors[] = "Your store is not allowed to list products in category '{$categoryInput}'.";
            }
        }

        // Barcode / GTIN (optional, validated strictly when provided)
        $gtinRaw = trim((string) ($raw['gtin'] ?? ''));
        $gtinNormalized = null;
        $gtinIsInternal = false;
        if ($gtinRaw !== '') {
            $gtinCheck = $this->gtinValidator->validate($gtinRaw);
            if (! $gtinCheck['valid']) {
                $gtinIsInternal = $gtinCheck['is_internal_code'];
                $errors[] = 'Invalid barcode: '.$gtinCheck['error'];
            } else {
                $gtinNormalized = $gtinCheck['normalized'];
            }
        }

        // Condition
        $conditionRaw = strtolower(trim((string) ($raw['condition'] ?? 'new')));
        $conditionMap = [
            'new' => 'new',
            'جديد' => 'new',
            'used' => 'used',
            'مستعمل' => 'used',
            'refurbished' => 'refurbished',
            'مجدد' => 'refurbished',
            'open_box' => 'open_box',
        ];
        $condition = $conditionMap[$conditionRaw] ?? null;
        if ($condition === null) {
            $condition = 'new';
            $errors[] = "Invalid condition '{$conditionRaw}'. Use new, used, or refurbished.";
        }

        // Image URL safety check (SSRF protection)
        $imageUrl = trim((string) ($raw['image_url'] ?? ''));
        if ($imageUrl !== '' && ! $this->isSafeImageUrl($imageUrl)) {
            $errors[] = 'Image URL is invalid or unsafe. Only public http/https URLs are allowed.';
            $imageUrl = '';
        }

        // Specifications format check (validate Select options early during review, not at confirm time)
        $specs = $raw['specifications'] ?? [];
        if (! is_array($specs)) {
            $errors[] = 'Specifications format is invalid.';
            $specs = [];
        } elseif ($category) {
            $effectiveAttrs = $category->effectiveAttributes();
            foreach ($effectiveAttrs as $attr) {
                $val = $specs[$attr->code] ?? $specs[$attr->id] ?? null;
                if ($val === null || $val === '') {
                    continue;
                }
                if ($attr->type->value === 'select' && ! empty($attr->options_json)) {
                    $allowed = collect($attr->options_json)
                        ->map(fn ($opt): string => is_array($opt) ? (string) ($opt['value'] ?? '') : (string) $opt)
                        ->filter()
                        ->values()
                        ->all();
                    if (! empty($allowed) && ! in_array((string) $val, $allowed, true)) {
                        $errors[] = sprintf(
                            'Invalid value "%s" for %s. Allowed values: %s.',
                            (string) $val,
                            $attr->name_en ?: $attr->name_ar,
                            implode(', ', $allowed)
                        );
                    }
                }
            }
        }

        $brand = trim((string) ($raw['brand'] ?? ''));
        $model = trim((string) ($raw['model'] ?? ''));
        $sku = trim((string) ($raw['seller_sku'] ?? ''));

        // Duplicate detection inside the same file
        $dupKey = $gtinNormalized !== null
            ? 'gtin:'.$gtinNormalized
            : 'name:'.$this->normalizer->normalizeText($nameEn ?: $nameAr).'|'.$this->normalizer->normalizeModel($model).'|'.mb_strtolower($sku);

        if ($dupKey !== 'name:||' && isset($seenFingerprints[$dupKey])) {
            $errors[] = 'Duplicate row detected within this uploaded file.';
        }

        $normalized = [
            'name_ar' => $nameAr !== '' ? $nameAr : $nameEn,
            'name_en' => $nameEn !== '' ? $nameEn : null,
            'gtin' => $gtinNormalized,
            'gtin_raw' => $gtinRaw !== '' ? $gtinRaw : null,
            'gtin_is_internal' => $gtinIsInternal,
            'brand' => $brand !== '' ? $brand : null,
            'model' => $model !== '' ? $model : null,
            'category' => $categoryInput !== '' ? $categoryInput : null,
            'category_id' => $category?->id,
            'description_ar' => trim((string) ($raw['description_ar'] ?? '')) ?: null,
            'description_en' => trim((string) ($raw['description_en'] ?? '')) ?: null,
            'price' => $price,
            'stock_quantity' => $stock,
            'seller_sku' => $sku !== '' ? $sku : null,
            'condition' => $condition,
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'specifications' => $specs,
        ];

        return [
            'normalized' => $normalized,
            'errors' => $errors,
            'category' => $category,
            'duplicate_key' => $dupKey,
        ];
    }

    public function resolveCategory(string $input): ?Category
    {
        $clean = trim($input);
        if ($clean === '') {
            return null;
        }

        return Category::query()
            ->where('is_active', true)
            ->where(function ($q) use ($clean): void {
                $q->where('slug', $clean)
                    ->orWhere('name_en', $clean)
                    ->orWhere('name_ar', $clean);
            })
            ->first();
    }

    public function isSafeImageUrl(string $url): bool
    {
        if (strlen($url) > 1000 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        // If host is an IP literal, reject private/reserved ranges
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }
}
