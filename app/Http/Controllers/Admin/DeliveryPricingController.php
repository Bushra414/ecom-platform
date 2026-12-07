<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Delivery\Services\CustomerDeliveryPricingService;
use App\Modules\Delivery\Services\DeliveryPricingService;
use App\Modules\Delivery\Services\RouteDistanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryPricingController extends Controller
{
    public function index(): View
    {
        $configs = DeliveryPricingConfig::with('creator')->latest()->get();

        return view('admin.delivery.pricing.index', compact('configs'));
    }

    public function create(): View
    {
        return view('admin.delivery.pricing.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fuel_type' => ['required', 'string', 'in:petrol,diesel,electric'],
            'fuel_price_per_liter' => ['required', 'numeric', 'min:0'],
            'base_charge' => ['required', 'numeric', 'min:0'],
            'time_compensation_per_minute' => ['required', 'numeric', 'min:0'],
            'handling_charge' => ['required', 'numeric', 'min:0'],
            'min_suggested_price' => ['required', 'numeric', 'min:0'],
            'max_suggested_price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['created_by'] = auth()->id();
        $isActive = $request->boolean('is_active', false);
        $validated['is_active'] = false;

        $config = DeliveryPricingConfig::create($validated);

        if ($isActive) {
            $config->markAsActive();
        }

        return localized_redirect('admin.delivery.pricing.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة إعدادات التسعير بنجاح.' : 'Pricing configuration created successfully.');
    }

    public function edit(DeliveryPricingConfig $pricing): View
    {
        return view('admin.delivery.pricing.edit', compact('pricing'));
    }

    public function update(Request $request, DeliveryPricingConfig $pricing): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fuel_type' => ['required', 'string', 'in:petrol,diesel,electric'],
            'fuel_price_per_liter' => ['required', 'numeric', 'min:0'],
            'base_charge' => ['required', 'numeric', 'min:0'],
            'time_compensation_per_minute' => ['required', 'numeric', 'min:0'],
            'handling_charge' => ['required', 'numeric', 'min:0'],
            'min_suggested_price' => ['required', 'numeric', 'min:0'],
            'max_suggested_price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $isActive = $request->boolean('is_active', false);
        unset($validated['is_active']);

        $pricing->update($validated);

        if ($isActive) {
            $pricing->markAsActive();
        }

        return localized_redirect('admin.delivery.pricing.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث إعدادات التسعير بنجاح.' : 'Pricing configuration updated successfully.');
    }

    public function setActive(DeliveryPricingConfig $pricing): RedirectResponse
    {
        $pricing->markAsActive();

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم اعتماد وتفعيل إعدادات التسعير بنجاح.'
            : 'Pricing configuration set as active.');
    }

    public function preview(Request $request, DeliveryPricingService $calculator, RouteDistanceService $distanceService): View
    {
        $configs = DeliveryPricingConfig::where('is_active', true)->get();
        if ($configs->isEmpty()) {
            $configs = DeliveryPricingConfig::all();
        }

        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('sort_order')->get();

        $selectedConfigId = $request->query('pricing_config_id') ?: $configs->first()?->id;
        $selectedVehicleTypeId = $request->query('vehicle_type_id') ?: $vehicleTypes->first()?->id;
        $distanceKm = (float) ($request->query('distance_km') ?: 7.5);
        $durationMinutes = (float) ($request->query('duration_minutes') ?: $distanceService->estimateDurationMinutes($distanceKm));

        $estimate = null;
        $selectedConfig = $configs->firstWhere('id', $selectedConfigId) ?? $configs->first();
        $selectedVehicleType = $vehicleTypes->firstWhere('id', $selectedVehicleTypeId) ?? $vehicleTypes->first();

        if ($selectedConfig && $selectedVehicleType) {
            $estimate = $calculator->calculate(
                $selectedVehicleType,
                $selectedConfig,
                $distanceKm,
                $durationMinutes,
                [],
                false
            );
        }

        return view('admin.delivery.pricing.preview', compact(
            'configs',
            'vehicleTypes',
            'selectedConfig',
            'selectedVehicleType',
            'distanceKm',
            'durationMinutes',
            'estimate'
        ));
    }

    public function customerSimulator(Request $request, CustomerDeliveryPricingService $pricingService): View
    {
        $rules = DeliverySubsidyRule::query()
            ->eligiblePercentageTiers()
            ->orderBy('min_order_value')
            ->get();
        $result = null;

        $inputMode = (string) $request->input('input_mode', 'distance');
        $deliveryDistanceKm = (float) $request->input('delivery_distance_km', 10.0);
        $customerLat = (float) $request->input('customer_lat', 30.0561);
        $customerLng = (float) $request->input('customer_lng', 31.2394);
        $merchandiseSubtotal = (float) $request->input('merchandise_subtotal', 1500);
        $totalWeightKg = (float) $request->input('total_weight_kg', 4.5);
        $storesCount = max(1, min(5, (int) $request->input('stores_count', 1)));

        $rawPickups = $request->input('pickups', [
            ['lat' => 30.0444, 'lng' => 31.2357, 'label' => 'Abdel Aziz Street Store'],
        ]);

        if ($request->has('simulate') || $request->isMethod('post')) {
            $overrideRule = $request->filled('rule_id')
                ? DeliverySubsidyRule::query()->eligiblePercentageTiers()->where('public_id', $request->input('rule_id'))->first()
                : null;

            if ($inputMode === 'coordinates') {
                $pickups = collect($rawPickups)
                    ->take($storesCount)
                    ->map(fn ($p, $i): array => [
                        'lat' => (float) ($p['lat'] ?? 30.0444),
                        'lng' => (float) ($p['lng'] ?? 31.2357),
                        'label' => $p['label'] ?? ('Store #'.($i + 1)),
                    ])
                    ->values()
                    ->all();

                $result = $pricingService->calculate(
                    pickupLocations: $pickups,
                    customerLat: $customerLat,
                    customerLng: $customerLng,
                    merchandiseSubtotal: $merchandiseSubtotal,
                    totalWeightKg: $totalWeightKg,
                    overrideRule: $overrideRule,
                );
            } else {
                $result = $pricingService->calculateForDistance(
                    distanceKm: $deliveryDistanceKm,
                    merchandiseSubtotal: $merchandiseSubtotal,
                    totalWeightKg: $totalWeightKg,
                    overrideRule: $overrideRule,
                    storesCount: $storesCount,
                );
            }
        }

        return view('admin.delivery.pricing.customer-simulator', compact(
            'rules',
            'result',
            'inputMode',
            'deliveryDistanceKm',
            'customerLat',
            'customerLng',
            'merchandiseSubtotal',
            'totalWeightKg',
            'storesCount',
            'rawPickups'
        ));
    }
}
