<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Brand;
use Illuminate\Support\Str;

class DetectBrandFromTitle
{
    /**
     * Alias mapping for common brands in English and Arabic.
     *
     * @var array<string, string>
     */
    private const ALIASES = [
        'iphone' => 'apple',
        'ipad' => 'apple',
        'apple' => 'apple',
        'ايفون' => 'apple',
        'آيفون' => 'apple',
        'أبل' => 'apple',
        'ابل' => 'apple',
        'ايباد' => 'apple',
        'أيباد' => 'apple',
        'galaxy' => 'samsung',
        'samsung' => 'samsung',
        'سامسونج' => 'samsung',
        'جالاكسي' => 'samsung',
        'جالكسي' => 'samsung',
        'redmi' => 'xiaomi',
        'poco' => 'xiaomi',
        'xiaomi' => 'xiaomi',
        'شاومي' => 'xiaomi',
        'ريدمي' => 'xiaomi',
        'بوكو' => 'xiaomi',
        'pixel' => 'google',
        'google' => 'google',
        'جوجل' => 'google',
        'بيكسل' => 'google',
        'anker' => 'anker',
        'soundcore' => 'anker',
        'انكر' => 'anker',
        'أنكر' => 'anker',
        'realme' => 'realme',
        'ريلمي' => 'realme',
        'oppo' => 'oppo',
        'اوبو' => 'oppo',
        'أوبو' => 'oppo',
        'huawei' => 'huawei',
        'هواوي' => 'huawei',
        'honor' => 'honor',
        'هونر' => 'honor',
    ];

    /**
     * Auto-detect known brand ID from a product title.
     */
    public function execute(?string $title): ?int
    {
        if (empty($title)) {
            return null;
        }

        $titleLower = mb_strtolower($title);

        foreach (self::ALIASES as $keyword => $targetBrand) {
            if (str_contains($titleLower, $keyword)) {
                $brand = Brand::query()
                    ->whereRaw('LOWER(name) = ?', [$targetBrand])
                    ->orWhere('slug', $targetBrand)
                    ->first();

                if ($brand !== null) {
                    return $brand->id;
                }
            }
        }

        foreach (Brand::all(['id', 'name']) as $brand) {
            $brandLower = mb_strtolower($brand->name);
            if ($brandLower !== '' && str_contains($titleLower, $brandLower)) {
                return $brand->id;
            }
        }

        return null;
    }

    /**
     * Resolve brand ID from explicit selection or create a new brand from custom name input.
     */
    public function resolveOrCreate(?string $brandIdInput, ?string $brandNameInput): ?int
    {
        $brandName = trim((string) $brandNameInput);

        if ($brandName !== '') {
            $existing = Brand::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($brandName)])
                ->first();

            if ($existing !== null) {
                return $existing->id;
            }

            $slugBase = Str::slug($brandName) ?: 'brand-'.Str::lower(Str::random(6));
            $slug = $slugBase;
            $counter = 1;

            while (Brand::where('slug', $slug)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            return Brand::create([
                'name' => $brandName,
                'slug' => $slug,
            ])->id;
        }

        if (! empty($brandIdInput) && is_numeric($brandIdInput)) {
            return Brand::find((int) $brandIdInput)?->id;
        }

        return null;
    }
}
