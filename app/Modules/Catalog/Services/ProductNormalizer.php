<?php

namespace App\Modules\Catalog\Services;

class ProductNormalizer
{
    /**
     * Common brand aliases (Arabic/English/spelling variations) mapped to canonical lowercase key.
     *
     * @var array<string, string>
     */
    private const BRAND_ALIASES = [
        'سامسونج' => 'samsung',
        'سامسونغ' => 'samsung',
        'samsng' => 'samsung',
        'samung' => 'samsung',
        'ابل' => 'apple',
        'أبل' => 'apple',
        'ايفون' => 'apple',
        'شاومي' => 'xiaomi',
        'ريدمي' => 'redmi',
        'هواوي' => 'huawei',
        'اوبو' => 'oppo',
        'أوبو' => 'oppo',
        'ريلمي' => 'realme',
        'انفينكس' => 'infinix',
        'نوكيا' => 'nokia',
        'سوني' => 'sony',
        'ال جي' => 'lg',
        'الجي' => 'lg',
        'ديل' => 'dell',
        'لينوفو' => 'lenovo',
        'اتش بي' => 'hp',
        'ايسر' => 'acer',
        'اسوس' => 'asus',
        'أديداس' => 'adidas',
        'اديداس' => 'adidas',
        'نايك' => 'nike',
        'نايكي' => 'nike',
        'توشيبا' => 'toshiba',
        'شارب' => 'sharp',
        'تورنيدو' => 'tornado',
        'فريش' => 'fresh',
        'زانوسي' => 'zanussi',
        'بوش' => 'bosch',
        'فيليبس' => 'philips',
        'براون' => 'braun',
    ];

    /**
     * Generic noise words ignored when comparing product-name tokens.
     *
     * @var array<int, string>
     */
    private const STOPWORDS = [
        'the', 'and', 'with', 'for', 'from', 'new', 'original', 'genuine', 'official',
        'ram', 'rom', 'memory', 'storage', 'color', 'colour', 'edition', 'version',
        'جديد', 'اصلي', 'أصلي', 'مع', 'من', 'للبيع', 'لون', 'اصدار', 'إصدار', 'رام',
    ];

    public function normalizeText(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $value = $this->normalizeDigits($text);
        $value = mb_strtolower($value, 'UTF-8');

        // Normalize common Arabic character variants (preserve meaning)
        $value = strtr($value, [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ى' => 'ي',
            'ة' => 'ه',
            'ؤ' => 'و',
            'ئ' => 'ي',
        ]);

        // Strip Arabic diacritics (tashkeel)
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value) ?? $value;

        // Normalize unit patterns before punctuation cleanup
        $value = $this->normalizeUnits($value);

        // Replace punctuation with spaces except dots/hyphens inside alphanumeric model tokens
        $value = preg_replace('/[^\p{L}\p{N}\s\-\.]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';

        return $value;
    }

    public function normalizeModel(?string $model): string
    {
        if ($model === null || trim($model) === '') {
            return '';
        }

        $value = mb_strtolower($this->normalizeDigits(trim($model)), 'UTF-8');

        return preg_replace('/[\s\-_\/\.]+/u', '', $value) ?? '';
    }

    public function normalizeBrand(?string $brand): string
    {
        $normalized = $this->normalizeText($brand);
        if ($normalized === '') {
            return '';
        }

        return self::BRAND_ALIASES[$normalized] ?? $normalized;
    }

    public function normalizeAttributeValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            $items = array_map(fn ($v): string => $this->normalizeAttributeValue($v), $value);
            sort($items);

            return implode(',', array_filter($items));
        }

        $str = $this->normalizeText((string) $value);

        return preg_replace('/\s+/u', '', $str) ?? $str;
    }

    public function normalizeUnits(string $text): string
    {
        $replacements = [
            // Storage / RAM in Arabic & English
            '/(\d+)\s*(?:gb|g\s*b|جيجا\s*بايت|جيجا|جيجابايت)\s*(?:ram|رام)?/iu' => '$1gb',
            '/(\d+)\s*(?:tb|تيرا\s*بايت|تيرا|تيرابايت)/iu' => '$1tb',
            '/(\d+)\s*(?:mb|ميجا\s*بايت|ميجا)/iu' => '$1mb',
            // Screen sizes
            '/(\d+(?:\.\d+)?)\s*(?:inch|inches|in|"|بوصه|بوصة)/iu' => '$1in',
            // Weight / volume / power / battery
            '/(\d+(?:\.\d+)?)\s*(?:kg|kgs|كيلو\s*جرام|كيلوجرام|كجم|كيلو)/iu' => '$1kg',
            '/(\d+(?:\.\d+)?)\s*(?:g|gm|gram|grams|جرام|جم)\b/iu' => '$1g',
            '/(\d+(?:\.\d+)?)\s*(?:mah|مللي\s*امبير|ميلي\s*امبير)/iu' => '$1mah',
            '/(\d+(?:\.\d+)?)\s*(?:liter|liters|litre|litres|ltr|لتر|\bl\b)/iu' => '$1l',
            '/(\d+(?:\.\d+)?)\s*(?:watt|watts|وات|واط|\bw\b)/iu' => '$1w',
            '/(\d+(?:\.\d+)?)\s*(?:hz|هرتز)/iu' => '$1hz',
        ];

        return preg_replace(array_keys($replacements), array_values($replacements), $text) ?? $text;
    }

    /**
     * Extract normalized, deduplicated, sorted tokens for comparison.
     *
     * @return array<int, string>
     */
    public function tokenize(?string $text): array
    {
        $normalized = $this->normalizeText($text);
        if ($normalized === '') {
            return [];
        }

        $parts = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($parts as $part) {
            $clean = trim($part, '.-');
            if ($clean === '' || mb_strlen($clean) < 2 && ! ctype_digit($clean)) {
                continue;
            }
            if (in_array($clean, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[$clean] = true;
        }

        $result = array_keys($tokens);
        sort($result);

        return $result;
    }

    public function tokenSimilarity(string $a, string $b): float
    {
        $tokensA = $this->tokenize($a);
        $tokensB = $this->tokenize($b);

        if (empty($tokensA) || empty($tokensB)) {
            return 0.0;
        }

        $intersect = count(array_intersect($tokensA, $tokensB));
        $union = count(array_unique(array_merge($tokensA, $tokensB)));

        return $union > 0 ? $intersect / $union : 0.0;
    }

    public function stringSimilarity(string $a, string $b): float
    {
        $normA = $this->normalizeText($a);
        $normB = $this->normalizeText($b);

        if ($normA === '' || $normB === '') {
            return 0.0;
        }

        if ($normA === $normB) {
            return 1.0;
        }

        $maxLen = max(mb_strlen($normA), mb_strlen($normB));
        if ($maxLen === 0) {
            return 0.0;
        }

        // Byte-safe fallback for very long or multibyte strings
        if (strlen($normA) <= 255 && strlen($normB) <= 255 && mb_check_encoding($normA, 'ASCII') && mb_check_encoding($normB, 'ASCII')) {
            $distance = levenshtein($normA, $normB);

            return max(0.0, 1.0 - ($distance / max(strlen($normA), strlen($normB))));
        }

        similar_text($normA, $normB, $percent);

        return $percent / 100.0;
    }

    private function normalizeDigits(string $text): string
    {
        return strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}
