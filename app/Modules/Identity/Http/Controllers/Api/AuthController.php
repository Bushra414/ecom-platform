<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\AuthenticateUser;
use App\Modules\Identity\Actions\AuthenticateWithGoogle;
use App\Modules\Identity\Actions\LogoutUser;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Data\GoogleUserData;
use App\Modules\Identity\Data\LoginData;
use App\Modules\Identity\Data\RegisterUserData;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Identity\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user via API and issue personal access token.
     */
    public function register(RegisterRequest $request, RegisterUser $action): JsonResponse
    {
        $user = $action->execute(RegisterUserData::fromRequest($request));

        $deviceName = (string) ($request->input('device_name') ?: ($request->header('User-Agent') ?: 'mobile-device'));
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => new UserResource($user),
            ],
            'message' => 'Registration successful.',
        ], 201);
    }

    /**
     * Authenticate user via API and return revocable personal access token.
     */
    public function login(LoginRequest $request, AuthenticateUser $action): JsonResponse
    {
        $user = $action->execute(LoginData::fromRequest($request));

        $deviceName = (string) ($request->input('device_name') ?: ($request->header('User-Agent') ?: 'mobile-device'));

        // Single active token per named device
        $user->tokens()->where('name', $deviceName)->delete();
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => new UserResource($user),
            ],
            'message' => 'Login successful.',
        ]);
    }

    /**
     * Revoke current access token.
     */
    public function logout(Request $request, LogoutUser $action): JsonResponse
    {
        $action->execute($request);

        return response()->json([
            'data' => [
                'revoked' => true,
            ],
            'message' => 'Token successfully revoked.',
        ]);
    }

    /**
     * Sign in or register a customer using a Google OAuth ID token or access token.
     */
    public function google(Request $request, AuthenticateWithGoogle $action): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required_without:access_token', 'nullable', 'string'],
            'access_token' => ['required_without:id_token', 'nullable', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'in:ar,en'],
        ]);

        if (! empty($validated['id_token'])) {
            $tokenResponse = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $validated['id_token'],
            ]);

            if (! $tokenResponse->successful()) {
                throw ValidationException::withMessages([
                    'google' => [__('auth.google_failed')],
                ]);
            }

            $payload = $tokenResponse->json();
            $allowedClientIds = array_filter([
                trim((string) config('services.google.client_id', '')),
                '787248110230-7l738eufeh1r17sdft6qrdsqg6b8a0sv.apps.googleusercontent.com',
            ]);
            if (! empty($allowedClientIds) && ! in_array((string) ($payload['aud'] ?? ''), $allowedClientIds, true)) {
                throw ValidationException::withMessages([
                    'google' => [__('auth.google_failed')],
                ]);
            }
        } else {
            $userInfoResponse = Http::timeout(10)
                ->withToken((string) $validated['access_token'])
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (! $userInfoResponse->successful()) {
                throw ValidationException::withMessages([
                    'google' => [__('auth.google_failed')],
                ]);
            }

            $payload = $userInfoResponse->json();
        }

        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $locale = (string) ($validated['locale'] ?? app()->getLocale());
        if (! in_array($locale, ['ar', 'en'], true)) {
            $locale = 'ar';
        }

        $result = $action->execute(new GoogleUserData(
            googleId: trim((string) ($payload['sub'] ?? '')),
            name: trim((string) ($payload['name'] ?? '')),
            email: strtolower(trim((string) ($payload['email'] ?? ''))),
            emailVerified: $emailVerified,
            avatar: ! empty($payload['picture']) ? (string) $payload['picture'] : null,
            locale: $locale,
            role: 'customer',
        ));

        $user = $result['user'];
        $deviceName = (string) ($validated['device_name'] ?? ($request->header('User-Agent') ?: 'flutter-mobile-app'));
        $user->tokens()->where('name', $deviceName)->delete();
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'is_new' => $result['is_new'],
                'user' => new UserResource($user),
            ],
            'message' => $result['is_new'] ? 'Registration successful.' : 'Login successful.',
        ], $result['is_new'] ? 201 : 200);
    }
}
