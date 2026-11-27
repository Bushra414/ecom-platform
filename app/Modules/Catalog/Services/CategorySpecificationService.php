<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategorySpecificationService
{
    /**
     * Return effective attributes for a category, grouped by logical specification section.
     *
     * @return Collection<string, Collection<int, CategoryAttribute>>
     */
    public function getGroupedEffectiveAttributes(Category $category): Collection
    {
        return $category->effectiveAttributes()
            ->sortBy([
                ['spec_group_order', 'asc'],
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->groupBy(fn (CategoryAttribute $attr): string => $attr->spec_group);
    }

    /**
     * Validate submitted attribute values against the category's specification template.
     *
     * @param  array<int|string, mixed>  $submittedAttributes
     *
     * @throws ValidationException
     */
    public function validateAttributesForCategory(
        Category $category,
        array $submittedAttributes,
        bool $enforceRequired = true
    ): void {
        $effectiveAttributes = $category->effectiveAttributes();
        if ($effectiveAttributes->isEmpty()) {
            return;
        }

        $rules = [];
        $messages = [];
        $data = [];

        $isArabic = app()->getLocale() === 'ar';

        foreach ($effectiveAttributes as $attr) {
            $key = (string) $attr->id;
            $rawValue = $submittedAttributes[$attr->id] ?? ($submittedAttributes[$attr->code] ?? null);
            $data[$key] = $rawValue;

            $fieldRules = [];
            $isRequired = $enforceRequired && ($attr->is_required || $attr->requirement_level === 'required');

            if ($isRequired) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            switch ($attr->type) {
                case AttributeInputType::Number:
                case AttributeInputType::Measurement:
                    $fieldRules[] = 'numeric';
                    break;

                case AttributeInputType::Boolean:
                    $fieldRules[] = 'boolean';
                    break;

                case AttributeInputType::Date:
                    $fieldRules[] = 'date';
                    break;

                case AttributeInputType::Select:
                    $allowedValues = $this->extractAllowedOptionValues($attr);
                    if (! empty($allowedValues)) {
                        $fieldRules[] = Rule::in($allowedValues);
                    } else {
                        $fieldRules[] = 'string';
                    }
                    break;

                case AttributeInputType::MultiSelect:
                    $fieldRules[] = 'array';
                    $allowedValues = $this->extractAllowedOptionValues($attr);
                    if (! empty($allowedValues)) {
                        $rules["{$key}.*"] = [Rule::in($allowedValues)];
                    }
                    break;

                case AttributeInputType::Range:
                    $fieldRules[] = 'array';
                    $rules["{$key}.min"] = ['nullable', 'numeric'];
                    $rules["{$key}.max"] = ['nullable', 'numeric'];
                    break;

                default:
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:500';
                    break;
            }

            if (! empty($attr->validation_rules)) {
                foreach (explode('|', $attr->validation_rules) as $customRule) {
                    $customRule = trim($customRule);
                    if ($customRule !== '' && ! in_array($customRule, ['required', 'nullable'], true)) {
                        $fieldRules[] = $customRule;
                    }
                }
            }

            $rules[$key] = $fieldRules;
            $label = $attr->name;
            $messages["{$key}.required"] = $isArabic
                ? "المواصفة الإلزامية ({$label}) مطلوبة لهذا القسم."
                : "The required specification ({$label}) is missing for this category.";
        }

        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            $remappedErrors = [];
            foreach ($validator->errors()->messages() as $fieldKey => $errorList) {
                $baseId = explode('.', $fieldKey)[0];
                $remappedErrors["attributes.{$baseId}"] = $errorList;
            }

            throw ValidationException::withMessages($remappedErrors);
        }
    }

    /**
     * Build grouped specifications for PDP display from a product's stored attribute values.
     *
     * @return Collection<string, Collection<int, array{label: string, value: string, code: string, unit: ?string}>>
     */
    public function getProductDisplaySpecifications(Product $product): Collection
    {
        $product->loadMissing(['attributeValues.attribute']);

        $isArabic = app()->getLocale() === 'ar';

        return $product->attributeValues
            ->filter(function ($attributeValue): bool {
                $attr = $attributeValue->attribute;

                return $attr !== null
                    && $attr->is_active
                    && $attr->is_displayable
                    && trim($attributeValue->display_value) !== '';
            })
            ->sortBy([
                fn ($av): int => (int) ($av->attribute->spec_group_order ?? 0),
                fn ($av): int => (int) ($av->attribute->sort_order ?? 0),
                fn ($av): int => (int) $av->attribute->id,
            ])
            ->groupBy(fn ($av): string => $av->attribute->spec_group)
            ->map(function (Collection $items) use ($isArabic): Collection {
                return $items->map(function ($av) use ($isArabic): array {
                    $attr = $av->attribute;

                    return [
                        'code' => $attr->code,
                        'label' => $isArabic ? ($attr->name_ar ?: $attr->name_en) : ($attr->name_en ?: $attr->name_ar),
                        'value' => $av->display_value,
                        'unit' => $attr->unit,
                    ];
                })->values();
            });
    }

    /**
     * Compute specification completeness score and missing attributes for a product.
     *
     * @return array{
     *     score: int,
     *     total_expected: int,
     *     filled_count: int,
     *     missing_required: Collection<int, CategoryAttribute>,
     *     missing_recommended: Collection<int, CategoryAttribute>
     * }
     */
    public function calculateCompleteness(Product $product): array
    {
        $product->loadMissing(['primaryCategory', 'attributeValues']);

        $category = $product->primaryCategory;
        if (! $category) {
            return [
                'score' => 100,
                'total_expected' => 0,
                'filled_count' => 0,
                'missing_required' => collect(),
                'missing_recommended' => collect(),
            ];
        }

        $effective = $category->effectiveAttributes();
        if ($effective->isEmpty()) {
            return [
                'score' => 100,
                'total_expected' => 0,
                'filled_count' => 0,
                'missing_required' => collect(),
                'missing_recommended' => collect(),
            ];
        }

        $filledAttrIds = $product->attributeValues
            ->filter(fn ($av): bool => trim($av->display_value) !== '')
            ->pluck('category_attribute_id')
            ->all();

        $missingRequired = $effective->filter(
            fn (CategoryAttribute $attr): bool => ($attr->is_required || $attr->requirement_level === 'required')
                && ! in_array($attr->id, $filledAttrIds, true)
        )->values();

        $missingRecommended = $effective->filter(
            fn (CategoryAttribute $attr): bool => $attr->requirement_level === 'recommended'
                && ! in_array($attr->id, $filledAttrIds, true)
        )->values();

        $totalExpected = $effective->count();
        $filledCount = $effective->filter(fn (CategoryAttribute $attr): bool => in_array($attr->id, $filledAttrIds, true))->count();
        $score = $totalExpected > 0 ? (int) round(($filledCount / $totalExpected) * 100) : 100;

        return [
            'score' => $score,
            'total_expected' => $totalExpected,
            'filled_count' => $filledCount,
            'missing_required' => $missingRequired,
            'missing_recommended' => $missingRecommended,
        ];
    }

    /**
     * Clone all direct specification attributes from one category into another without duplicating codes.
     */
    public function cloneTemplate(Category $sourceCategory, Category $targetCategory): int
    {
        $sourceAttributes = $sourceCategory->customAttributes()->orderBy('sort_order')->get();
        $existingCodes = $targetCategory->customAttributes()->pluck('code')->all();
        $clonedCount = 0;

        foreach ($sourceAttributes as $attr) {
            if (in_array($attr->code, $existingCodes, true)) {
                continue;
            }

            $copy = $attr->replicate();
            $copy->category_id = $targetCategory->id;
            $copy->save();
            $existingCodes[] = $attr->code;
            $clonedCount++;
        }

        return $clonedCount;
    }

    /**
     * @return array<int, string>
     */
    private function extractAllowedOptionValues(CategoryAttribute $attr): array
    {
        if (empty($attr->options_json) || ! is_array($attr->options_json)) {
            return [];
        }

        $values = [];
        foreach ($attr->options_json as $opt) {
            $val = is_array($opt) ? ($opt['value'] ?? null) : $opt;
            if ($val !== null && $val !== '') {
                $values[] = (string) $val;
            }
        }

        return $values;
    }
}
