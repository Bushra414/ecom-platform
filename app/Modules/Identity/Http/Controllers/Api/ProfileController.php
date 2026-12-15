<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\DeleteCustomerAccount;
use App\Modules\Identity\Actions\ResolveActor;
use App\Modules\Identity\Http\Requests\DeleteAccountRequest;
use App\Modules\Identity\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /**
     * Show authenticated actor details.
     */
    public function show(Request $request, ResolveActor $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => $action->execute($user),
        ]);
    }

    /**
     * Update profile details.
     */
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $hasPassword = ! empty($user->getAuthPassword());

        $validated = $request->validate([
            'first_name' => ['sometimes', 'required', 'string', 'max:120'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'locale' => ['sometimes', 'required', 'string', 'in:ar,en'],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'current_password' => [$hasPassword ? 'required_with:new_password' : 'nullable', 'string'],
            'new_password' => ['sometimes', 'string', 'min:8', 'confirmed'],
            'gender' => ['sometimes', 'nullable', 'in:male,female'],
            'birthdate' => ['sometimes', 'nullable', 'date'],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:100'],
            'preferences' => ['sometimes', 'array'],
            'preferences.orders_push' => ['sometimes', 'boolean'],
            'preferences.negotiations_push' => ['sometimes', 'boolean'],
            'preferences.disputes_push' => ['sometimes', 'boolean'],
            'preferences.low_stock_push' => ['sometimes', 'boolean'],
        ]);

        $emailChanged = array_key_exists('email', $validated) && $validated['email'] !== $user->email;
        $phoneChanged = array_key_exists('phone', $validated) && $validated['phone'] !== $user->phone;

        if (($emailChanged || $phoneChanged || isset($validated['new_password'])) && $hasPassword) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], (string) $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'current_password' => ['The provided current password does not match our records.'],
                ]);
            }
        }

        if (isset($validated['new_password'])) {
            $user->password_hash = Hash::make($validated['new_password']);
        }

        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }

        if (isset($validated['first_name'])) {
            $user->first_name = $validated['first_name'];
        }

        if (array_key_exists('last_name', $validated)) {
            $user->last_name = (string) ($validated['last_name'] ?? '');
        }

        if (isset($validated['locale'])) {
            $user->locale = $validated['locale'];
        }

        if (array_key_exists('email', $validated)) {
            if ($validated['email'] !== $user->email) {
                $user->email = $validated['email'];
                $user->email_verified_at = null;
            }
        }

        if (array_key_exists('phone', $validated)) {
            if ($validated['phone'] !== $user->phone) {
                $user->phone = $validated['phone'];
                $user->phone_verified_at = null;
            }
        }

        $prefs = is_array($user->preferences) ? $user->preferences : [];
        foreach (['gender', 'birthdate', 'nationality'] as $prefKey) {
            if (array_key_exists($prefKey, $validated)) {
                $prefs[$prefKey] = $validated[$prefKey];
            }
        }
        if (isset($validated['preferences']) && is_array($validated['preferences'])) {
            foreach (['orders_push', 'negotiations_push', 'disputes_push', 'low_stock_push'] as $notifKey) {
                if (array_key_exists($notifKey, $validated['preferences'])) {
                    $prefs[$notifKey] = (bool) $validated['preferences'][$notifKey];
                }
            }
        }
        $user->preferences = $prefs;

        $user->save();

        return response()->json([
            'data' => new UserResource($user),
            'message' => 'Profile updated successfully.',
        ]);
    }

    /**
     * Permanently delete authenticated customer account, cancel/delete active orders,
     * and notify responsible merchants and delivery drivers.
     */
    public function destroy(DeleteAccountRequest $request, DeleteCustomerAccount $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $action->execute($user);

        return response()->json([
            'data' => [
                'deleted' => true,
            ],
            'message' => 'Account permanently deleted.',
        ]);
    }
}
