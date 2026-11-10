<?php

namespace App\Modules\Stores\Actions;

use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\MarketAdditionRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateMarketFromRequest
{
    /**
     * Convert an approved MarketAdditionRequest into a Market record.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function execute(MarketAdditionRequest $request, array $overrides = []): Market
    {
        return DB::transaction(function () use ($request, $overrides): Market {
            $nameAr = $overrides['name_ar'] ?? $request->requested_market_name;
            $nameEn = $overrides['name_en'] ?? $nameAr;

            $cityId = $overrides['city_id'] ?? null;
            if (! $cityId && $request->city_name) {
                $matchedCity = City::where('name_ar', 'like', "%{$request->city_name}%")
                    ->orWhere('name_en', 'like', "%{$request->city_name}%")
                    ->first();
                $cityId = $matchedCity?->id;
            }

            if (! $cityId) {
                $cityId = City::first()?->id ?? 1;
            }

            $baseSlug = Str::slug($nameEn ?: $nameAr);
            $slug = $baseSlug ?: 'market-'.Str::lower(Str::random(6));
            $counter = 1;
            while (Market::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $market = Market::create([
                'city_id' => $cityId,
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'slug' => $slug,
                'description_ar' => $overrides['description_ar'] ?? $request->notes,
                'description_en' => $overrides['description_en'] ?? null,
                'status' => $overrides['status'] ?? 'active',
                'latitude' => $overrides['latitude'] ?? null,
                'longitude' => $overrides['longitude'] ?? null,
                'opening_hours_note' => $overrides['opening_hours_note'] ?? null,
            ]);

            if (! empty($overrides['category_ids'])) {
                $market->categories()->sync($overrides['category_ids']);
            }

            $request->update(['status' => 'approved']);

            return $market;
        });
    }
}

