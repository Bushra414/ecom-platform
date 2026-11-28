<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Services\ShoppingModeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShoppingModeController extends Controller
{
    public function __construct(
        private readonly ShoppingModeService $modeService,
    ) {}

    /**
     * Switch shopping mode (General, District-Based, or Shop-Based).
     */
    public function switch(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:general,district,shop'],
            'district' => ['nullable', 'string'],
            'shop' => ['nullable', 'string'],
            'store' => ['nullable', 'string'],
        ]);

        $mode = $validated['mode'];
        $districtSlug = $validated['district'] ?? null;
        $shopSlug = $validated['shop'] ?? $validated['store'] ?? null;
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if ($mode === ShoppingModeService::MODE_GENERAL) {
            $this->modeService->resetToGeneral($request);

            if ($request->expectsJson()) {
                return response()->json([
                    'mode' => ShoppingModeService::MODE_GENERAL,
                    'redirect_url' => route($lp.'store.index'),
                    'message' => __('Switched to General Shopping'),
                ]);
            }

            return redirect()->route($lp.'store.index');
        }

        if ($mode === ShoppingModeService::MODE_DISTRICT) {
            $targetMarket = null;

            if (! empty($districtSlug)) {
                $targetMarket = Market::query()
                    ->where('status', 'active')
                    ->where(function ($q) use ($districtSlug): void {
                        $q->where('slug', $districtSlug)
                            ->orWhere('public_id', $districtSlug);
                    })
                    ->first();
            }

            if ($targetMarket === null) {
                $targetMarket = $this->modeService->getActiveDistrict($request);
            }

            $this->modeService->setMode($request, $mode, $targetMarket?->slug);

            $targetUrl = $targetMarket !== null
                ? route($lp.'districts.show', ['slug' => $targetMarket->slug])
                : route($lp.'districts.index');

            if ($request->expectsJson()) {
                return response()->json([
                    'mode' => ShoppingModeService::MODE_DISTRICT,
                    'district' => $targetMarket?->slug,
                    'redirect_url' => $targetUrl,
                    'message' => __('Switched to District Shopping'),
                ]);
            }

            return redirect($targetUrl);
        }

        if ($mode === ShoppingModeService::MODE_SHOP) {
            $targetStore = null;

            if (! empty($shopSlug)) {
                $targetStore = Store::query()
                    ->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified)
                    ->where('visibility', StoreVisibility::Public)
                    ->where(function ($q) use ($shopSlug): void {
                        $q->where('slug', $shopSlug)
                            ->orWhere('public_id', $shopSlug);
                    })
                    ->first();
            }

            if ($targetStore === null) {
                $targetStore = $this->modeService->getActiveShop($request);
            }

            $this->modeService->setMode($request, $mode, null, $targetStore?->slug);

            $targetUrl = $targetStore !== null
                ? route($lp.'shops.show', ['slug' => $targetStore->slug])
                : route($lp.'shops.index');

            if ($request->expectsJson()) {
                return response()->json([
                    'mode' => ShoppingModeService::MODE_SHOP,
                    'shop' => $targetStore?->slug,
                    'redirect_url' => $targetUrl,
                    'message' => __('Switched to Shop-Based Shopping'),
                ]);
            }

            return redirect($targetUrl);
        }

        return redirect()->route($lp.'store.index');
    }

    /**
     * Clear contextual locks and return cleanly to General Shopping.
     */
    public function reset(Request $request): RedirectResponse
    {
        $this->modeService->resetToGeneral($request);
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'store.index')->with(
            'info',
            app()->getLocale() === 'ar' ? 'تمت العودة إلى التسوق العام.' : 'Returned to General Shopping.'
        );
    }
}
