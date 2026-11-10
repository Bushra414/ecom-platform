<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\DeliveryMatchingConfig;
use App\Modules\Stores\Models\Market;
use App\Services\Delivery\ProximityMatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryMatchingController extends Controller
{
    public function index(): View
    {
        $configs = DeliveryMatchingConfig::with('creator')->latest()->get();

        return view('admin.delivery.matching.index', compact('configs'));
    }

    public function create(): View
    {
        return view('admin.delivery.matching.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'initial_radius_km' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'radius_expansion_km' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'max_radius_km' => ['required', 'numeric', 'min:1', 'max:100'],
            'max_drivers_per_batch' => ['required', 'integer', 'min:1', 'max:50'],
            'max_location_age_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'required_driver_verification_status' => ['required', 'string', 'in:verified,any'],
            'required_vehicle_verification_status' => ['required', 'string', 'in:verified,any'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['created_by'] = auth()->id();
        $isActive = $request->boolean('is_active', false);
        $validated['is_active'] = false;

        $config = DeliveryMatchingConfig::create($validated);

        if ($isActive) {
            $config->markAsActive();
        }

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()
            ->route($lp.'admin.delivery.matching.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة إعدادات المطابقة بنجاح.' : 'Matching configuration created successfully.');
    }

    public function edit(DeliveryMatchingConfig $matching): View
    {
        return view('admin.delivery.matching.edit', compact('matching'));
    }

    public function update(Request $request, DeliveryMatchingConfig $matching): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'initial_radius_km' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'radius_expansion_km' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'max_radius_km' => ['required', 'numeric', 'min:1', 'max:100'],
            'max_drivers_per_batch' => ['required', 'integer', 'min:1', 'max:50'],
            'max_location_age_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'required_driver_verification_status' => ['required', 'string', 'in:verified,any'],
            'required_vehicle_verification_status' => ['required', 'string', 'in:verified,any'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $isActive = $request->boolean('is_active', false);
        unset($validated['is_active']);

        $matching->update($validated);

        if ($isActive) {
            $matching->markAsActive();
        }

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()
            ->route($lp.'admin.delivery.matching.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث إعدادات المطابقة بنجاح.' : 'Matching configuration updated successfully.');
    }

    public function setActive(DeliveryMatchingConfig $matching): RedirectResponse
    {
        $matching->markAsActive();

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم اعتماد وتفعيل محددات المطابقة بنجاح.'
            : 'Matching configuration activated successfully.');
    }

    public function preview(Request $request, ProximityMatchingService $matchingService): View
    {
        $activeConfig = DeliveryMatchingConfig::where('is_active', true)->first()
            ?? DeliveryMatchingConfig::first();

        $markets = Market::whereNotNull('latitude')->whereNotNull('longitude')->get();
        $selectedMarketId = $request->query('market_id');
        $selectedMarket = $markets->firstWhere('id', $selectedMarketId);

        $merchantLat = (float) ($request->query('merchant_lat') ?: ($selectedMarket?->latitude ?? 30.0444));
        $merchantLng = (float) ($request->query('merchant_lng') ?: ($selectedMarket?->longitude ?? 31.2357));
        $requiredWeightKg = $request->query('required_weight_kg') ? (float) $request->query('required_weight_kg') : null;

        $matchedDrivers = $matchingService->findEligibleDrivers(
            $merchantLat,
            $merchantLng,
            $activeConfig,
            $requiredWeightKg
        );

        return view('admin.delivery.matching.preview', compact(
            'activeConfig',
            'markets',
            'selectedMarket',
            'merchantLat',
            'merchantLng',
            'requiredWeightKg',
            'matchedDrivers'
        ));
    }
}

