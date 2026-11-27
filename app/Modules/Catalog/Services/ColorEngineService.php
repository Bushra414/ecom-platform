<?php

namespace App\Modules\Catalog\Services;

class ColorEngineService
{
    /**
     * Get common retail color presets.
     *
     * @return array<int, array{name_ar: string, name_en: string, hex: string}>
     */
    public function getPresets(): array
    {
        return [
            ['name_ar' => 'أسود فانتوم', 'name_en' => 'Phantom Black', 'hex' => '#1E293B'],
            ['name_ar' => 'أبيض لؤلؤي', 'name_en' => 'Pearl White', 'hex' => '#F8FAFC'],
            ['name_ar' => 'فضي تيتانيوم', 'name_en' => 'Titanium Silver', 'hex' => '#CBD5E1'],
            ['name_ar' => 'رمادي داكن', 'name_en' => 'Space Gray', 'hex' => '#475569'],
            ['name_ar' => 'أزرق كحلي', 'name_en' => 'Navy Blue', 'hex' => '#0F172A'],
            ['name_ar' => 'سماوي ثلجي', 'name_en' => 'Ice Blue', 'hex' => '#A0C4E2'],
            ['name_ar' => 'وردي ناعم', 'name_en' => 'Soft Pink', 'hex' => '#F472B6'],
            ['name_ar' => 'وردي فاقع', 'name_en' => 'Vibrant Pink', 'hex' => '#EC4899'],
            ['name_ar' => 'وردي ذهبي', 'name_en' => 'Rose Gold', 'hex' => '#B76E79'],
            ['name_ar' => 'ذهبي كلاسيكي', 'name_en' => 'Classic Gold', 'hex' => '#E89725'],
            ['name_ar' => 'بنفسجي لافندر', 'name_en' => 'Lavender Purple', 'hex' => '#A855F7'],
            ['name_ar' => 'أخضر زمردي', 'name_en' => 'Emerald Green', 'hex' => '#10B981'],
            ['name_ar' => 'أحمر قرمزي', 'name_en' => 'Crimson Red', 'hex' => '#EF4444'],
            ['name_ar' => 'أصفر ليموني', 'name_en' => 'Lemon Yellow', 'hex' => '#FACC15'],
        ];
    }

    /**
     * Standardize color names to English across all locales.
     */
    public static function normalizeColorName(string $name, ?string $hex = null): string
    {
        $trimmed = trim($name);
        $map = [
            'أسود' => 'Black',
            'اسود' => 'Black',
            'أبيض' => 'White',
            'ابيض' => 'White',
            'أزرق' => 'Blue',
            'ازرق' => 'Blue',
            'أحمر' => 'Red',
            'احمر' => 'Red',
            'أخضر' => 'Green',
            'اخضر' => 'Green',
            'فضي' => 'Silver',
            'ذهبي' => 'Gold',
            'رمادي' => 'Gray',
            'وردي' => 'Pink',
            'بني' => 'Brown',
            'أصفر' => 'Yellow',
            'اصفر' => 'Yellow',
            'برتقالي' => 'Orange',
            'بنفسجي' => 'Purple',
            'كحلي' => 'Navy',
            'تيتانيوم طبيعي' => 'Natural Titanium',
            'تيتانيوم أسود' => 'Black Titanium',
            'تيتانيوم ابيض' => 'White Titanium',
            'تيتانيوم أبيض' => 'White Titanium',
            'تيتانيوم صحراوي' => 'Desert Titanium',
            'تيتانيوم أزرق' => 'Blue Titanium',
            'سماوي' => 'Sky Blue',
            'كريمي' => 'Cream',
            'لافندر' => 'Lavender',
            'بيج' => 'Beige',
        ];

        if (isset($map[$trimmed])) {
            return $map[$trimmed];
        }

        if ($hex) {
            $hexUpper = strtoupper($hex);
            $hexMap = [
                '#000000' => 'Black',
                '#FFFFFF' => 'White',
                '#FF0000' => 'Red',
                '#0000FF' => 'Blue',
                '#00FF00' => 'Green',
                '#C0C0C0' => 'Silver',
                '#FFD700' => 'Gold',
                '#808080' => 'Gray',
                '#FFA500' => 'Orange',
                '#800080' => 'Purple',
                '#EC4899' => 'Pink',
            ];
            if (isset($hexMap[$hexUpper]) && (! preg_match('/^[a-zA-Z\s]+$/', $trimmed))) {
                return $hexMap[$hexUpper];
            }
        }

        if (preg_match('/^[a-zA-Z\s\-]+$/', $trimmed)) {
            return ucwords(strtolower($trimmed));
        }

        return $trimmed;
    }
}
