<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    /**
     * Register or refresh an FCM device token for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['sometimes', 'string', 'in:android,ios,web'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'locale' => ['sometimes', 'nullable', 'string', 'in:ar,en'],
        ]);

        $device = UserDevice::query()->updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $user->id,
                'platform' => $validated['platform'] ?? 'web',
                'device_name' => $validated['device_name'] ?? null,
                'locale' => $validated['locale'] ?? $user->locale,
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'data' => [
                'id' => $device->public_id,
                'platform' => $device->platform,
                'device_name' => $device->device_name,
                'locale' => $device->locale,
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Revoke a registered FCM device token owned by the authenticated user.
     */
    public function destroy(Request $request, string $device): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $record = UserDevice::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($device): void {
                $query->where('public_id', $device)
                    ->orWhere('token', $device);
            })
            ->first();

        if (! $record) {
            return response()->json([
                'message' => 'Device not found.',
            ], 404);
        }

        $record->delete();

        return response()->json([
            'message' => 'Device token revoked.',
        ]);
    }
}
