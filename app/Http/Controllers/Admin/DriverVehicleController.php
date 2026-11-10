<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverVehicleController extends Controller
{
    public function store(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'plate_number' => ['required', 'string', 'max:32'],
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'between:1990,2035'],
            'color' => ['nullable', 'string', 'max:30'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
            'registration_doc' => ['nullable', 'image', 'max:4096'],
            'insurance_doc' => ['nullable', 'image', 'max:4096'],
            'vehicle_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $data = [
            'driver_id' => $driver->id,
            'vehicle_type_id' => $validated['vehicle_type_id'],
            'plate_number' => $validated['plate_number'],
            'make' => $validated['make'],
            'model' => $validated['model'],
            'year' => $validated['year'] ?? null,
            'color' => $validated['color'] ?? null,
            'admin_notes' => $validated['admin_notes'] ?? null,
            'verification_status' => VehicleVerificationStatus::Pending,
        ];

        if ($request->hasFile('registration_doc')) {
            $data['registration_doc_key'] = $request->file('registration_doc')->store('vehicles/documents', 'public');
        }
        if ($request->hasFile('insurance_doc')) {
            $data['insurance_doc_key'] = $request->file('insurance_doc')->store('vehicles/documents', 'public');
        }
        if ($request->hasFile('vehicle_photo')) {
            $data['vehicle_photo_key'] = $request->file('vehicle_photo')->store('vehicles/photos', 'public');
        }

        DriverVehicle::create($data);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة المركبة للمندوب بنجاح.' : 'Vehicle added to driver successfully.');
    }

    public function show(DriverVehicle $vehicle): View
    {
        $vehicle->load(['driver', 'vehicleType', 'verifiedBy']);

        return view('admin.drivers.vehicle-show', compact('vehicle'));
    }

    public function verify(Request $request, DriverVehicle $vehicle): RedirectResponse
    {
        $vehicle->update([
            'verification_status' => VehicleVerificationStatus::Verified,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم توثيق واعتماد المركبة بنجاح.'
            : 'Vehicle verified successfully.');
    }

    public function reject(Request $request, DriverVehicle $vehicle): RedirectResponse
    {
        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $vehicle->update([
            'verification_status' => VehicleVerificationStatus::Rejected,
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم رفض توثيق المركبة.'
            : 'Vehicle verification rejected.');
    }

    public function suspend(Request $request, DriverVehicle $vehicle): RedirectResponse
    {
        $vehicle->update([
            'verification_status' => VehicleVerificationStatus::Suspended,
        ]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم إيقاف المركبة مؤقتاً.'
            : 'Vehicle suspended.');
    }
}

