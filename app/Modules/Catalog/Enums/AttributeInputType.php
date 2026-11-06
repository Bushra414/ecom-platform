<?php

namespace App\Modules\Catalog\Enums;

enum AttributeInputType: string
{
    case Text = 'text';
    case Number = 'number';
    case Select = 'select';
    case MultiSelect = 'multi_select';
    case Boolean = 'boolean';
    case Range = 'range';
    case Measurement = 'measurement';
    case Date = 'date';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'نص (Text)',
            self::Number => 'رقمي (Number)',
            self::Select => 'قائمة اختيار أحادي (Select)',
            self::MultiSelect => 'اختيار متعدد (Multi-select)',
            self::Boolean => 'نعم / لا (Boolean)',
            self::Range => 'نطاق رقمي (Range: Min-Max)',
            self::Measurement => 'قيمة معيارية ووحدة قياس (Measurement)',
            self::Date => 'تاريخ (Date)',
        };
    }
}
