<?php

namespace App\Modules\Merchants\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Otp\Services\OtpService;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MerchantTeamController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    /**
     * List business team members (roles limited to owner and staff).
     */
    public function index(Merchant $merchant): JsonResponse
    {
        $this->authorize('view', $merchant);

        $members = $merchant->members()
            ->with('user')
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->map(fn (MerchantMember $member): array => $this->serializeMember($member))
            ->values()
            ->all();

        return response()->json([
            'data' => $members,
            'message' => 'Team members retrieved successfully.',
        ]);
    }

    /**
     * Send a 6-digit phone OTP before adding an additional staff member.
     */
    public function sendOtp(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('update', $merchant);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $normalized = OtpService::normalizePhone($validated['phone']);
        $user = $this->findUserByPhone($validated['phone'], $normalized);

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => ['No registered account was found with this phone number.'],
            ]);
        }

        $existingActive = $merchant->members()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        if ($existingActive) {
            throw ValidationException::withMessages([
                'phone' => ['This user is already an active member of this business.'],
            ]);
        }

        $this->otpService->requestChallenge($normalized, $request->ip(), 'staff_invite');

        return response()->json([
            'data' => [
                'otp_sent' => true,
                'phone' => $normalized,
                'user_name' => $user->name,
            ],
            'message' => 'Verification OTP sent to the staff phone number.',
        ]);
    }

    /**
     * Verify the phone OTP and add the user as an active staff member with full operational access.
     */
    public function store(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('update', $merchant);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'otp_code' => ['required', 'string', 'size:6'],
        ]);

        $normalized = OtpService::normalizePhone($validated['phone']);
        $user = $this->findUserByPhone($validated['phone'], $normalized);

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => ['No registered account was found with this phone number.'],
            ]);
        }

        $this->otpService->verifyChallenge($normalized, $validated['otp_code']);

        if (! $user->hasRole('merchant')) {
            $user->assignRole('merchant');
        }

        $member = MerchantMember::updateOrCreate(
            [
                'merchant_id' => $merchant->id,
                'user_id' => $user->id,
            ],
            [
                'role' => 'staff',
                'status' => 'active',
                'joined_at' => now(),
            ]
        );

        $member->load('user');

        return response()->json([
            'data' => $this->serializeMember($member),
            'message' => 'Staff member verified and added successfully.',
        ], 201);
    }

    /**
     * Update a staff member's status (active or suspended). Owner rows cannot be modified.
     */
    public function update(Merchant $merchant, MerchantMember $member, Request $request): JsonResponse
    {
        $this->authorize('update', $merchant);
        $this->ensureMemberBelongsToMerchant($merchant, $member);

        if ($member->isOwner()) {
            throw ValidationException::withMessages([
                'member' => ['Business owner membership cannot be modified.'],
            ]);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,suspended'],
        ]);

        $member->update([
            'role' => 'staff',
            'status' => $validated['status'],
        ]);

        $member->load('user');

        return response()->json([
            'data' => $this->serializeMember($member),
            'message' => 'Staff member updated successfully.',
        ]);
    }

    /**
     * Revoke a staff member's access. Owner rows cannot be removed.
     */
    public function destroy(Merchant $merchant, MerchantMember $member): JsonResponse
    {
        $this->authorize('update', $merchant);
        $this->ensureMemberBelongsToMerchant($merchant, $member);

        if ($member->isOwner()) {
            throw ValidationException::withMessages([
                'member' => ['Business owner cannot be removed.'],
            ]);
        }

        $member->delete();

        return response()->json([
            'data' => ['removed' => true],
            'message' => 'Staff member removed successfully.',
        ]);
    }

    private function findUserByPhone(string $rawPhone, string $normalizedPhone): ?User
    {
        $trimmed = trim($rawPhone);

        return User::query()
            ->where('phone', $normalizedPhone)
            ->orWhere('phone', $trimmed)
            ->first();
    }

    private function ensureMemberBelongsToMerchant(Merchant $merchant, MerchantMember $member): void
    {
        if ($member->merchant_id !== $merchant->id) {
            abort(404);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMember(MerchantMember $member): array
    {
        $role = $member->role === 'owner' ? 'owner' : 'staff';

        return [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'name' => $member->user?->name ?? '',
            'email' => $member->user?->email,
            'phone' => $member->user?->phone,
            'role' => $role,
            'status' => $member->status,
            'is_owner' => $member->isOwner(),
            'joined_at' => $member->joined_at?->toIso8601String(),
        ];
    }
}
