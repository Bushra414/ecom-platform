<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\VehicleType;
use App\Services\Delivery\PricingCalculatorService;
use App\Services\Delivery\RouteDistanceService;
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

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()
            ->route($lp.'admin.delivery.pricing.index')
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

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()
            ->route($lp.'admin.delivery.pricing.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث إعدادات التسعير بنجاح.' : 'Pricing configuration updated successfully.');
    }

    public function setActive(DeliveryPricingConfig $pricing): RedirectResponse
    {
        $pricing->markAsActive();

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم اعتماد وتفعيل إعدادات التسعير بنجاح.'
            : 'Pricing configuration set as active.');
    }

    public function preview(Request $request, PricingCalculatorService $calculator, RouteDistanceService $distanceService): View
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
}

