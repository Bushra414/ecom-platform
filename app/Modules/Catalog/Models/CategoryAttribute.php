<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\AttributeInputType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoryAttribute extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'code',
        'name_ar',
        'name_en',
        'type',
        'unit',
        'is_required',
        'is_variant_option',
        'is_filter',
        'filter_type',
        'filter_order',
        'is_searchable',
        'is_displayable',
        'is_merchant_editable',
        'default_value',
        'validation_rules',
        'options_json',
        'sort_order',
    ];

    protected $casts = [
        'type' => AttributeInputType::class,
        'is_required' => 'boolean',
        'is_variant_option' => 'boolean',
        'is_filter' => 'boolean',
        'filter_order' => 'integer',
        'is_searchable' => 'boolean',
        'is_displayable' => 'boolean',
        'is_merchant_editable' => 'boolean',
        'options_json' => 'array',
        'sort_order' => 'integer',
    ];

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: ($this->name_en ?? '')) : ($this->name_en ?: ($this->name_ar ?? ''));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    /**
     * Format dynamic attribute input into database payload fields.
     *
     * @return array<string, mixed>
     */
    public function formatValuePayload(mixed $value): array
    {
        $payload = [
            'value_text_ar' => null,
            'value_text_en' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_json' => null,
            'value_date' => null,
        ];

        if (is_bool($value) || $this->type === AttributeInputType::Boolean) {
            $boolVal = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            $payload['value_boolean'] = $boolVal;
            $payload['value_text_ar'] = $boolVal ? 'نعم' : 'لا';
            $payload['value_text_en'] = $boolVal ? 'Yes' : 'No';

            return $payload;
        }

        if ($this->type === AttributeInputType::MultiSelect || (is_array($value) && ! isset($value['min']) && ! isset($value['max']))) {
            $items = is_array($value) ? array_values($value) : [(string) $value];
            $payload['value_json'] = $items;
            $payload['value_text_ar'] = implode(', ', $items);
            $payload['value_text_en'] = implode(', ', $items);

            return $payload;
        }

        if ($this->type === AttributeInputType::Range || (is_array($value) && (isset($value['min']) || isset($value['max'])))) {
            $payload['value_json'] = (array) $value;
            $rangeText = ($value['min'] ?? '0').' - '.($value['max'] ?? '');
            $payload['value_text_ar'] = $rangeText;
            $payload['value_text_en'] = $rangeText;

            return $payload;
        }

        if ($this->type === AttributeInputType::Measurement && is_numeric($value)) {
            $payload['value_number'] = (float) $value;
            $unitSuffix = $this->unit ? ' '.$this->unit : '';
            $payload['value_text_ar'] = (string) $value.$unitSuffix;
            $payload['value_text_en'] = (string) $value.$unitSuffix;

            return $payload;
        }

        if ($this->type === AttributeInputType::Date) {
            $payload['value_date'] = $value;
            $payload['value_text_ar'] = (string) $value;
            $payload['value_text_en'] = (string) $value;

            return $payload;
        }

        if (is_numeric($value) && $this->type === AttributeInputType::Number) {
            $payload['value_number'] = (float) $value;
            $payload['value_text_ar'] = (string) $value;
            $payload['value_text_en'] = (string) $value;

            return $payload;
        }

        $payload['value_text_ar'] = (string) $value;
        $payload['value_text_en'] = (string) $value;

        return $payload;
    }
}
