<?php

namespace App\Modules\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Otp\Services\OtpService;
use App\Services\ProductImageResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DriverAuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    /**
     * Send a 6-digit login OTP to a driver's phone number.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $normalized = OtpService::normalizePhone($validated['phone']);
        $this->otpService->requestChallenge($normalized, $request->ip(), 'driver_login');

        return response()->json([
            'data' => [
                'otp_sent' => true,
                'phone' => $normalized,
            ],
            'message' => 'Verification code sent to your phone.',
        ]);
    }

    /**
     * Verify driver phone OTP, link or provision driver role, and issue Sanctum token.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'otp_code' => ['required', 'string', 'size:6'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $normalized = OtpService::normalizePhone($validated['phone']);
        $this->otpService->verifyChallenge($normalized, $validated['otp_code'], 'driver_login');

        $user = User::query()
            ->where('phone', $normalized)
            ->orWhere('phone', trim($validated['phone']))
            ->first();

        if (! $user) {
            $user = User::create([
                'first_name' => 'Driver',
                'last_name' => substr($normalized, -4),
                'phone' => $normalized,
                'phone_verified_at' => now(),
                'password_hash' => Hash::make(Str::random(32)),
                'locale' => $request->header('Accept-Language', 'ar') === 'en' ? 'en' : 'ar',
                'status' => 'active',
            ]);
        } else {
            if (($user->status ?? 'active') !== 'active') {
                return response()->json([
                    'message' => 'Your account is suspended or inactive.',
                ], 403);
            }
            if ($user->hasAnyRole(['admin', 'super_admin'])) {
                return response()->json([
                    'message' => 'Admin accounts cannot authenticate via driver OTP login.',
                ], 403);
            }
            if ($user->phone_verified_at === null) {
                $user->forceFill(['phone_verified_at' => now()])->save();
            }
        }

        foreach (['web', 'sanctum'] as $guard) {
            Role::firstOrCreate(['name' => 'driver', 'guard_name' => $guard]);
        }
        if (! $user->hasRole('driver')) {
            $user->assignRole('driver');
        }

        // Auto-link any admin-created Driver record matching this phone
        $driver = Driver::query()
            ->where('user_id', $user->id)
            ->first();

        if (! $driver) {
            $unlinked = Driver::query()
                ->whereNull('user_id')
                ->where(function ($q) use ($normalized, $validated): void {
                    $q->where('phone', $normalized)
                        ->orWhere('phone', trim($validated['phone']));
                })
                ->first();

            if ($unlinked) {
                $unlinked->update(['user_id' => $user->id]);
                $driver = $unlinked->fresh();
            }
        }

        $driver?->load(['vehicles.vehicleType', 'activeVehicle.vehicleType']);

        $token = $user->createToken($validated['device_name'] ?? 'driver-mobile')->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => new UserResource($user),
                'driver' => $driver ? self::serializeDriver($driver) : null,
            ],
            'message' => 'Driver authenticated successfully.',
        ]);
    }

    /**
     * Revoke current driver Sanctum token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'data' => ['logged_out' => true],
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return authenticated driver user & driver profile summary.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $driver = $user->driver()->with(['vehicles.vehicleType', 'activeVehicle.vehicleType'])->first();

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'driver' => $driver ? self::serializeDriver($driver) : null,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function serializeDriver(Driver $driver): array
    {
        $hasVerifiedVehicle = $driver->vehicles->contains(
            fn ($v) => $v->verification_status === VehicleVerificationStatus::Verified
        );

        $canGoOnline = $driver->verification_status === DriverVerificationStatus::Verified
            && $driver->account_status === DriverAccountStatus::Active
            && $hasVerifiedVehicle;

        return [
            'id' => $driver->public_id,
            'name_ar' => $driver->name_ar,
            'name_en' => $driver->name_en,
            'national_id' => $driver->national_id,
            'phone' => $driver->phone,
            'email' => $driver->email,
            'photo_url' => $driver->photo_key ? ProductImageResolver::resolve($driver->photo_key) : null,
            'license_number' => $driver->license_number,
            'license_expiry' => $driver->license_expiry?->toDateString(),
            'verification_status' => $driver->verification_status?->value ?? 'pending',
            'account_status' => $driver->account_status?->value ?? 'active',
            'availability_status' => $driver->availability_status ?? 'offline',
            'rejection_reason' => $driver->rejection_reason,
            'can_go_online' => $canGoOnline,
            'has_national_id_front' => ! empty($driver->national_id_front_key),
            'has_national_id_back' => ! empty($driver->national_id_back_key),
            'has_license_front' => ! empty($driver->license_front_key),
            'has_license_back' => ! empty($driver->license_back_key),
            'vehicles' => $driver->vehicles->map(fn ($v): array => [
                'id' => $v->public_id,
                'vehicle_type_id' => $v->vehicle_type_id,
                'vehicle_type' => $v->vehicleType ? [
                    'id' => $v->vehicleType->id,
                    'public_id' => $v->vehicleType->public_id,
                    'name_ar' => $v->vehicleType->name_ar,
                    'name_en' => $v->vehicleType->name_en,
                    'max_weight_kg' => (float) $v->vehicleType->max_weight_kg,
                    'fuel_type' => $v->vehicleType->fuel_type,
                ] : null,
                'plate_number' => $v->plate_number,
                'make' => $v->make,
                'model' => $v->model,
                'year' => $v->year,
                'color' => $v->color,
                'verification_status' => $v->verification_status?->value ?? 'pending',
                'rejection_reason' => $v->rejection_reason,
                'vehicle_photo_url' => $v->vehicle_photo_key ? ProductImageResolver::resolve($v->vehicle_photo_key) : null,
            ])->values()->all(),
        ];
    }
}
