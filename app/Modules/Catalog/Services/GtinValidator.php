<?php

namespace App\Modules\Catalog\Services;

class GtinValidator
{
    /**
     * Supported GS1 GTIN lengths.
     *
     * @var array<int, string>
     */
    private const FORMATS = [
        8 => 'GTIN-8',
        12 => 'GTIN-12',
        13 => 'GTIN-13',
        14 => 'GTIN-14',
    ];

    /**
     * Validate and normalize a barcode string as GTIN-8, GTIN-12, GTIN-13, or GTIN-14.
     *
     * @return array{
     *     valid: bool,
     *     format: ?string,
     *     normalized: ?string,
     *     is_internal_code: bool,
     *     error: ?string
     * }
     */
    public function validate(?string $raw): array
    {
        if ($raw === null) {
            return $this->invalid(null, false, 'Barcode is empty.');
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return $this->invalid(null, false, 'Barcode is empty.');
        }

        // Convert Arabic-Indic and Extended Arabic-Indic digits to ASCII digits
        $ascii = strtr($trimmed, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $cleaned = preg_replace('/[\s\-]+/', '', $ascii) ?? '';

        if ($cleaned === '' || ! ctype_digit($cleaned)) {
            return $this->invalid($cleaned ?: null, true, 'Barcode contains non-numeric characters and cannot be treated as a GTIN.');
        }

        $length = strlen($cleaned);
        if (! isset(self::FORMATS[$length])) {
            return $this->invalid($cleaned, true, 'Barcode length must be 8, 12, 13, or 14 digits for a valid GTIN.');
        }

        if (! $this->hasValidCheckDigit($cleaned)) {
            return $this->invalid($cleaned, false, 'Barcode check digit is invalid.');
        }

        return [
            'valid' => true,
            'format' => self::FORMATS[$length],
            'normalized' => $cleaned,
            'is_internal_code' => false,
            'error' => null,
        ];
    }

    public function isValid(?string $raw): bool
    {
        return $this->validate($raw)['valid'];
    }

    public function normalize(?string $raw): ?string
    {
        $result = $this->validate($raw);

        return $result['valid'] ? $result['normalized'] : null;
    }

    public function hasValidCheckDigit(string $digits): bool
    {
        $length = strlen($digits);
        if (! isset(self::FORMATS[$length]) || ! ctype_digit($digits)) {
            return false;
        }

        $checkDigit = (int) $digits[$length - 1];
        $sum = 0;
        $weightToggle = true;

        for ($i = $length - 2; $i >= 0; $i--) {
            $digit = (int) $digits[$i];
            $sum += $weightToggle ? $digit * 3 : $digit;
            $weightToggle = ! $weightToggle;
        }

        $expected = (10 - ($sum % 10)) % 10;

        return $checkDigit === $expected;
    }

    /**
     * @return array{valid: false, format: null, normalized: ?string, is_internal_code: bool, error: string}
     */
    private function invalid(?string $normalized, bool $isInternal, string $error): array
    {
        return [
            'valid' => false,
            'format' => null,
            'normalized' => $normalized,
            'is_internal_code' => $isInternal,
            'error' => $error,
        ];
    }
}
