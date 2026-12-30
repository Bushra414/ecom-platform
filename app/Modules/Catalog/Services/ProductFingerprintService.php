<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use Illuminate\Support\Collection;

class ProductFingerprintService
{
    public function __construct(
        private readonly ProductNormalizer $normalizer,
    ) {}

    /**
     * Build a category-aware fingerprint from an uploaded row payload.
     *
     * @param  array<string, mixed>  $normalizedRow
     * @return array{
     *     category_id: ?int,
     *     brand: string,
     *     model: string,
     *     identity_attrs: array<string, string>,
     *     variant_attrs: array<string, string>,
     *     descriptive_attrs: array<string, string>
     * }
     */
    public function fromRow(array $normalizedRow, ?Category $category = null): array
    {
        $specs = is_array($normalizedRow['specifications'] ?? null) ? $normalizedRow['specifications'] : [];
        $grouped = $this->classifyCategoryAttributes($category);

        $identity = [];
        $variant = [];
        $descriptive = [];

        foreach ($specs as $rawKey => $rawVal) {
            $val = $this->normalizer->normalizeAttributeValue($rawVal);
            if ($val === '') {
                continue;
            }

            $key = $this->resolveAttributeCode((string) $rawKey, $grouped['all']);
            if (in_array($key, $grouped['identity'], true)) {
                $identity[$key] = $val;
            } elseif (in_array($key, $grouped['variant'], true)) {
                $variant[$key] = $val;
            } else {
                $descriptive[$key] = $val;
            }
        }

        return [
            'category_id' => $category?->id,
            'brand' => $this->normalizer->normalizeBrand($normalizedRow['brand'] ?? null),
            'model' => $this->normalizer->normalizeModel($normalizedRow['model'] ?? null),
            'identity_attrs' => $identity,
            'variant_attrs' => $variant,
            'descriptive_attrs' => $descriptive,
        ];
    }

    /**
     * Build a category-aware fingerprint from an existing catalog Product.
     *
     * @return array{
     *     category_id: ?int,
     *     brand: string,
     *     model: string,
     *     identity_attrs: array<string, string>,
     *     variant_attrs: array<string, string>,
     *     descriptive_attrs: array<string, string>
     * }
     */
    public function fromProduct(Product $product): array
    {
        $product->loadMissing(['brand', 'primaryCategory', 'attributeValues.attribute']);
        $grouped = $this->classifyCategoryAttributes($product->primaryCategory);

        $identity = [];
        $variant = [];
        $descriptive = [];

        foreach ($product->attributeValues as $av) {
            $attr = $av->attribute;
            if (! $attr) {
                continue;
            }

            $val = $this->normalizer->normalizeAttributeValue($av->display_value);
            if ($val === '') {
                continue;
            }

            if (in_array($attr->code, $grouped['identity'], true)) {
                $identity[$attr->code] = $val;
            } elseif (in_array($attr->code, $grouped['variant'], true)) {
                $variant[$attr->code] = $val;
            } else {
                $descriptive[$attr->code] = $val;
            }
        }

        return [
            'category_id' => $product->primary_category_id,
            'brand' => $this->normalizer->normalizeBrand($product->brand?->name),
            'model' => $this->normalizer->normalizeModel($product->model),
            'identity_attrs' => $identity,
            'variant_attrs' => $variant,
            'descriptive_attrs' => $descriptive,
        ];
    }

    /**
     * Compare two fingerprints. Missing attributes are NEVER treated as matches.
     * Conflicting identity or variant attributes are reported explicitly.
     *
     * @param  array<string, mixed>  $rowFp
     * @param  array<string, mixed>  $productFp
     * @return array{
     *     brand_match: ?bool,
     *     model_match: ?bool,
     *     matched_attributes: array<int, string>,
     *     conflicting_attributes: array<int, array{code: string, row_value: string, catalog_value: string, is_critical: bool}>,
     *     missing_attributes: array<int, string>,
     *     has_critical_conflict: bool
     * }
     */
    public function compare(array $rowFp, array $productFp): array
    {
        $brandMatch = ($rowFp['brand'] !== '' && $productFp['brand'] !== '')
            ? $rowFp['brand'] === $productFp['brand']
            : null;

        $modelMatch = ($rowFp['model'] !== '' && $productFp['model'] !== '')
            ? $rowFp['model'] === $productFp['model']
            : null;

        $matched = [];
        $conflicts = [];
        $missing = [];
        $hasCriticalConflict = false;

        if ($modelMatch === false) {
            $hasCriticalConflict = true;
            $conflicts[] = [
                'code' => 'model',
                'row_value' => (string) $rowFp['model'],
                'catalog_value' => (string) $productFp['model'],
                'is_critical' => true,
            ];
        }

        if ($brandMatch === false) {
            $hasCriticalConflict = true;
            $conflicts[] = [
                'code' => 'brand',
                'row_value' => (string) $rowFp['brand'],
                'catalog_value' => (string) $productFp['brand'],
                'is_critical' => true,
            ];
        }

        foreach (['identity_attrs' => true, 'variant_attrs' => true, 'descriptive_attrs' => false] as $bucket => $isCritical) {
            $allKeys = array_unique(array_merge(
                array_keys($rowFp[$bucket] ?? []),
                array_keys($productFp[$bucket] ?? [])
            ));

            foreach ($allKeys as $code) {
                $rVal = $rowFp[$bucket][$code] ?? '';
                $pVal = $productFp[$bucket][$code] ?? '';

                if ($rVal === '' || $pVal === '') {
                    $missing[] = $code;

                    continue;
                }

                if ($rVal === $pVal) {
                    $matched[] = $code;
                } else {
                    if ($isCritical) {
                        $hasCriticalConflict = true;
                    }
                    $conflicts[] = [
                        'code' => $code,
                        'row_value' => $rVal,
                        'catalog_value' => $pVal,
                        'is_critical' => $isCritical,
                    ];
                }
            }
        }

        return [
            'brand_match' => $brandMatch,
            'model_match' => $modelMatch,
            'matched_attributes' => $matched,
            'conflicting_attributes' => $conflicts,
            'missing_attributes' => array_values(array_unique($missing)),
            'has_critical_conflict' => $hasCriticalConflict,
        ];
    }

    /**
     * Read identity/variant/descriptive classification directly from category_attributes.
     *
     * @return array{identity: array<int, string>, variant: array<int, string>, all: Collection<int, CategoryAttribute>}
     */
    private function classifyCategoryAttributes(?Category $category): array
    {
        if (! $category) {
            return ['identity' => [], 'variant' => [], 'all' => collect()];
        }

        $attrs = $category->effectiveAttributes();

        $identity = $attrs
            ->filter(fn (CategoryAttribute $a): bool => (bool) $a->is_identity_attribute)
            ->pluck('code')
            ->values()
            ->all();

        $variant = $attrs
            ->filter(fn (CategoryAttribute $a): bool => (bool) $a->is_variant_option && ! $a->is_identity_attribute)
            ->pluck('code')
            ->values()
            ->all();

        return [
            'identity' => $identity,
            'variant' => $variant,
            'all' => $attrs,
        ];
    }

    /**
     * @param  Collection<int, CategoryAttribute>  $attributes
     */
    private function resolveAttributeCode(string $rawKey, Collection $attributes): string
    {
        $cleanKey = mb_strtolower(trim($rawKey), 'UTF-8');

        foreach ($attributes as $attr) {
            if (
                mb_strtolower($attr->code, 'UTF-8') === $cleanKey
                || mb_strtolower($attr->name_en ?? '', 'UTF-8') === $cleanKey
                || mb_strtolower($attr->name_ar ?? '', 'UTF-8') === $cleanKey
            ) {
                return $attr->code;
            }
        }

        return $cleanKey;
    }
}
