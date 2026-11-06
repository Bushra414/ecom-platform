<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAttributeValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'category_attribute_id',
        'value_text_ar',
        'value_text_en',
        'value_number',
        'value_boolean',
        'value_json',
        'value_date',
    ];

    protected $casts = [
        'value_number' => 'decimal:4',
        'value_boolean' => 'boolean',
        'value_json' => 'array',
        'value_date' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(CategoryAttribute::class, 'category_attribute_id');
    }

    public function getDisplayValueAttribute(): string
    {
        if ($this->value_boolean !== null) {
            return $this->value_boolean
                ? (app()->getLocale() === 'ar' ? 'نعم' : 'Yes')
                : (app()->getLocale() === 'ar' ? 'لا' : 'No');
        }

        if ($this->value_json !== null) {
            if (is_array($this->value_json)) {
                // If it's a range with min and max
                if (isset($this->value_json['min']) || isset($this->value_json['max'])) {
                    $min = $this->value_json['min'] ?? '0';
                    $max = $this->value_json['max'] ?? '';
                    $unit = $this->attribute?->unit ? ' '.$this->attribute->unit : '';

                    return "{$min} - {$max}{$unit}";
                }

                // If it's a multi-select list
                return implode(', ', $this->value_json);
            }

            return (string) $this->value_json;
        }

        if ($this->value_date !== null) {
            return $this->value_date->format('Y-m-d');
        }

        if ($this->value_number !== null) {
            $num = (string) round((float) $this->value_number, 2);
            if ($this->attribute?->unit) {
                return $num.' '.$this->attribute->unit;
            }

            return $num;
        }

        return app()->getLocale() === 'ar'
            ? ($this->value_text_ar ?: ($this->value_text_en ?? ''))
            : ($this->value_text_en ?: ($this->value_text_ar ?? ''));
    }
}
