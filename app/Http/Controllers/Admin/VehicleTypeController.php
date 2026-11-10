<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleTypeController extends Controller
{
    public function index(): View
    {
        $vehicleTypes = VehicleType::withCount('vehicles')
            ->orderBy('sort_order')
            ->get();

        return view('admin.vehicle-types.index', compact('vehicleTypes'));
    }

    public function create(): View
    {
        return view('admin.vehicle-types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'fuel_type' => ['required', 'string', 'in:petrol,diesel,electric'],
            'avg_consumption_per_100km' => ['required', 'numeric', 'min:0'],
            'fuel_price_reference' => ['required', 'numeric', 'min:0'],
            'maintenance_cost_per_km' => ['required', 'numeric', 'min:0'],
            'other_operating_cost_per_km' => ['required', 'numeric', 'min:0'],
            'max_weight_kg' => ['required', 'numeric', 'min:0'],
            'max_length_cm' => ['required', 'integer', 'min:0'],
            'max_width_cm' => ['required', 'integer', 'min:0'],
            'max_height_cm' => ['required', 'integer', 'min:0'],
            'base_compensation' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        VehicleType::create($validated);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()
            ->route($lp.'admin.vehicle-types.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة فئة المركبة بنجاح.' : 'Vehicle category added successfully.');
    }

    public function show(VehicleType $vehicleType): View
    {
        $vehicleType->load(['vehicles.driver']);

        return view('admin.vehicle-types.show', compact('vehicleType'));
    }

    public function edit(VehicleType $vehicleType): View
    {
        return view('admin.vehicle-types.edit', compact('vehicleType'));
    }

    public function update(Request $request, VehicleType $vehicleType): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'fuel_type' => ['required', 'string', 'in:petrol,diesel,electric'],
            'avg_consumption_per_100km' => ['required', 'numeric', 'min:0'],
            'fuel_price_reference' => ['required', 'numeric', 'min:0'],
            'maintenance_cost_per_km' => ['required', 'numeric', 'min:0'],
            'other_operating_cost_per_km' => ['required', 'numeric', 'min:0'],
            'max_weight_kg' => ['required', 'numeric', 'min:0'],
            'max_length_cm' => ['required', 'integer', 'min:0'],
            'max_width_cm' => ['required', 'integer', 'min:0'],
            'max_height_cm' => ['required', 'integer', 'min:0'],
            'base_compensation' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $vehicleType->update($validated);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()
            ->route($lp.'admin.vehicle-types.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث فئة المركبة بنجاح.' : 'Vehicle category updated successfully.');
    }

    public function toggleActive(VehicleType $vehicleType): RedirectResponse
    {
        $vehicleType->update([
            'is_active' => ! $vehicleType->is_active,
        ]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تغيير حالة الفئة بنجاح.'
            : 'Vehicle type status updated successfully.');
    }
}

