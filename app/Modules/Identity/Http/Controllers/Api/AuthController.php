<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\AuthenticateUser;
use App\Modules\Identity\Actions\LogoutUser;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Data\LoginData;
use App\Modules\Identity\Data\RegisterUserData;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Identity\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
