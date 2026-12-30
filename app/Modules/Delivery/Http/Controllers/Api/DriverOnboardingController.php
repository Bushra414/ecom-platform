<?php

namespace App\Modules\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\VehicleType;
use App\Services\Images\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DriverOnboardingController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
    ) {}

    /**
     * Return structured driver onboarding & verification state.
     */
    public function onboarding(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $driver = $user->driver()->with(['vehicles.vehicleType', 'activeVehicle.vehicleType'])->first();

        $personalCompleted = $driver !== null
            && ! empty($driver->name_ar)
            && ! empty($driver->national_id)
            && ! empty($driver->license_number);

        $documentsCompleted = $driver !== null
            && ! empty($driver->national_id_front_key)
            && ! empty($driver->national_id_back_key)
            && ! empty($driver->license_front_key);

        $vehicleCompleted = $driver !== null && $driver->vehicles->isNotEmpty();

        $payload = $driver ? DriverAuthController::serializeDriver($driver) : null;

        return response()->json([
            'data' => [
                'personal_completed' => $personalCompleted,
                'documents_completed' => $documentsCompleted,
                'vehicle_completed' => $vehicleCompleted,
                'verification_status' => $payload['verification_status'] ?? 'incomplete',
                'account_status' => $payload['account_status'] ?? 'active',
                'can_go_online' => $payload['can_go_online'] ?? false,
                'rejection_reason' => $payload['rejection_reason'] ?? null,
                'driver' => $payload,
            ],
        ]);
    }

    /**
     * Create or update the authenticated driver's personal & license profile.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $existing = $user->driver()->first();

        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'national_id' => [
                'required',
                'string',
                'max:32',
                Rule::unique('drivers', 'national_id')->ignore($existing?->id),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'license_number' => ['required', 'string', 'max:50'],
            'license_expiry' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $driverRef = $validated['national_id'];
        $photoKey = $existing?->photo_key;
        if ($request->hasFile('photo')) {
            $photoKey = $this->imageUploadService->upload($request->file('photo'), 'drivers', $driverRef)['object_key'];
        }

        if ($existing) {
            $nextVerification = $existing->verification_status === DriverVerificationStatus::Rejected
                ? DriverVerificationStatus::Pending
                : $existing->verification_status;

            $existing->update([
                'name_ar' => $validated['name_ar'],
                'name_en' => $validated['name_en'] ?? $existing->name_en,
                'national_id' => $validated['national_id'],
                'email' => $validated['email'] ?? $existing->email,
                'license_number' => $validated['license_number'],
                'license_expiry' => $validated['license_expiry'] ?? $existing->license_expiry,
                'photo_key' => $photoKey,
                'verification_status' => $nextVerification,
                'rejection_reason' => $nextVerification === DriverVerificationStatus::Pending ? null : $existing->rejection_reason,
            ]);
            $driver = $existing->fresh(['vehicles.vehicleType', 'activeVehicle.vehicleType']);
        } else {
            $driver = Driver::create([
                'user_id' => $user->id,
                'name_ar' => $validated['name_ar'],
                'name_en' => $validated['name_en'] ?? null,
                'national_id' => $validated['national_id'],
                'phone' => $user->phone ?? '',
                'email' => $validated['email'] ?? $user->email,
                'photo_key' => $photoKey,
                'license_number' => $validated['license_number'],
                'license_expiry' => $validated['license_expiry'] ?? null,
                'verification_status' => DriverVerificationStatus::Pending,
                'account_status' => DriverAccountStatus::Active,
                'availability_status' => 'offline',
                'created_by_admin' => false,
            ]);
            $driver->load(['vehicles.vehicleType', 'activeVehicle.vehicleType']);
        }

        $user->update([
            'first_name' => $validated['name_ar'],
            'last_name' => '',
            'email' => $validated['email'] ?? $user->email,
        ]);

        return response()->json([
            'data' => DriverAuthController::serializeDriver($driver),
            'message' => 'Driver profile saved successfully.',
        ]);
    }

    /**
     * Return document upload status for the authenticated driver.
     */
    public function documents(Request $request): JsonResponse
    {
        $driver = $request->user()->driver()->firstOrFail();

        return response()->json([
            'data' => [
                'national_id_front' => ! empty($driver->national_id_front_key),
                'national_id_back' => ! empty($driver->national_id_back_key),
                'license_front' => ! empty($driver->license_front_key),
                'license_back' => ! empty($driver->license_back_key),
                'verification_status' => $driver->verification_status?->value ?? 'pending',
                'rejection_reason' => $driver->rejection_reason,
            ],
        ]);
    }

    /**
     * Upload or resubmit KYC identity & license documents.
     */
    public function uploadDocuments(Request $request): JsonResponse
    {
        $driver = $request->user()->driver()->firstOrFail();
        $this->authorize('update', $driver);

        $request->validate([
            'national_id_front' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'national_id_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'license_front' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'license_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $updates = [];
        foreach (['national_id_front', 'national_id_back', 'license_front', 'license_back'] as $field) {
            if ($request->hasFile($field)) {
                $updates[$field.'_key'] = $this->imageUploadService
                    ->uploadImageOrPdf($request->file($field), 'driver_documents', $driver->national_id)['object_key'];
            }
        }

        if ($updates !== []) {
            if ($driver->verification_status === DriverVerificationStatus::Rejected) {
                $updates['verification_status'] = DriverVerificationStatus::Pending;
                $updates['rejection_reason'] = null;
            }
            $driver->update($updates);
        }

        $driver->load(['vehicles.vehicleType', 'activeVehicle.vehicleType']);

        return response()->json([
            'data' => DriverAuthController::serializeDriver($driver),
            'message' => 'Documents uploaded successfully.',
        ]);
    }

    /**
     * List active vehicle types from the backend catalog.
     */
    public function vehicleTypes(): JsonResponse
    {
        $types = VehicleType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (VehicleType $vt): array => [
                'id' => $vt->id,
                'public_id' => $vt->public_id,
                'name_ar' => $vt->name_ar,
                'name_en' => $vt->name_en,
                'fuel_type' => $vt->fuel_type?->value ?? (string) $vt->fuel_type,
                'max_weight_kg' => (float) $vt->max_weight_kg,
                'base_compensation' => (float) $vt->base_compensation,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $types]);
    }

    /**
     * List vehicles registered to the authenticated driver.
     */
    public function vehicles(Request $request): JsonResponse
    {
        $driver = $request->user()->driver()->with(['vehicles.vehicleType', 'activeVehicle.vehicleType'])->firstOrFail();

        return response()->json([
            'data' => DriverAuthController::serializeDriver($driver)['vehicles'],
        ]);
    }

    /**
     * Register a new vehicle for the authenticated driver (starts in pending verification).
     */
    public function storeVehicle(Request $request): JsonResponse
    {
        $driver = $request->user()->driver()->firstOrFail();
        $this->authorize('update', $driver);

        $existingVehicle = $driver->vehicles()->latest('id')->first();
        if ($existingVehicle !== null && $existingVehicle->verification_status !== VehicleVerificationStatus::Rejected) {
            throw ValidationException::withMessages([
                'vehicle' => ['Each driver is limited to one vehicle.'],
            ]);
        }

        $validated = $request->validate([
            'vehicle_type_id' => ['required', 'integer', 'exists:vehicle_types,id'],
            'plate_number' => ['required', 'string', 'max:32'],
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'between:1990,2035'],
            'color' => ['nullable', 'string', 'max:30'],
            'registration_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'insurance_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'vehicle_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $ref = $driver->public_id;
        $regKey = $request->hasFile('registration_doc')
            ? $this->imageUploadService->uploadImageOrPdf($request->file('registration_doc'), 'vehicle_documents', $ref)['object_key']
            : null;
        $insKey = $request->hasFile('insurance_doc')
            ? $this->imageUploadService->uploadImageOrPdf($request->file('insurance_doc'), 'vehicle_documents', $ref)['object_key']
            : null;
        $photoKey = $request->hasFile('vehicle_photo')
            ? $this->imageUploadService->upload($request->file('vehicle_photo'), 'vehicles', $ref)['object_key']
            : null;

        if ($existingVehicle !== null) {
            $existingVehicle->update([
                'vehicle_type_id' => $validated['vehicle_type_id'],
                'plate_number' => $validated['plate_number'],
                'make' => $validated['make'],
                'model' => $validated['model'],
                'year' => $validated['year'] ?? null,
                'color' => $validated['color'] ?? null,
                'registration_doc_key' => $regKey ?? $existingVehicle->registration_doc_key,
                'insurance_doc_key' => $insKey ?? $existingVehicle->insurance_doc_key,
                'vehicle_photo_key' => $photoKey ?? $existingVehicle->vehicle_photo_key,
                'verification_status' => VehicleVerificationStatus::Pending,
                'rejection_reason' => null,
            ]);
            $vehicle = $existingVehicle->fresh();
        } else {
            $vehicle = DriverVehicle::create([
                'driver_id' => $driver->id,
                'vehicle_type_id' => $validated['vehicle_type_id'],
                'plate_number' => $validated['plate_number'],
                'make' => $validated['make'],
                'model' => $validated['model'],
                'year' => $validated['year'] ?? null,
                'color' => $validated['color'] ?? null,
                'registration_doc_key' => $regKey,
                'insurance_doc_key' => $insKey,
                'vehicle_photo_key' => $photoKey,
                'verification_status' => VehicleVerificationStatus::Pending,
            ]);
        }

        if ($driver->active_vehicle_id === null) {
            $driver->update(['active_vehicle_id' => $vehicle->id]);
        }

        $driver->load(['vehicles.vehicleType', 'activeVehicle.vehicleType']);

        return response()->json([
            'data' => DriverAuthController::serializeDriver($driver),
            'message' => 'Vehicle submitted for verification.',
        ], 201);
    }
}
