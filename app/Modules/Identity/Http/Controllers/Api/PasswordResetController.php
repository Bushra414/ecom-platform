<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\RequestPasswordReset;
use App\Modules\Identity\Actions\ResetUserPassword;
use App\Modules\Identity\Actions\VerifyPasswordResetCode;
use App\Modules\Identity\Http\Requests\ForgotPasswordRequest;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use App\Modules\Identity\Http\Requests\VerifyResetCodeRequest;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    /**
     * Request a 6-digit password recovery code via email or phone.
     */
    public function forgot(ForgotPasswordRequest $request, RequestPasswordReset $action): JsonResponse
    {
        $result = $action->execute((string) $request->validated('identifier'));

        $data = [
            'sent' => true,
        ];

        // Expose debug_code only in local/testing environments when no live SMS/email OTP provider is configured
        if ($result['debug_code'] !== null) {
            $data['debug_code'] = $result['debug_code'];
            $data['channel'] = $result['channel'];
        }

        return response()->json([
            'data' => $data,
            'message' => 'If an account matches that email or phone, a verification code has been sent.',
        ]);
    }

    /**
     * Verify the 6-digit password recovery code and issue a short-lived reset_token.
     */
    public function verifyCode(VerifyResetCodeRequest $request, VerifyPasswordResetCode $action): JsonResponse
    {
        $result = $action->execute(
            (string) $request->validated('identifier'),
            (string) $request->validated('code'),
        );

        return response()->json([
            'data' => $result,
            'message' => 'Verification code accepted.',
        ]);
    }

    /**
     * Reset the user's password using a valid reset_token.
     */
    public function reset(ResetPasswordRequest $request, ResetUserPassword $action): JsonResponse
    {
        $action->execute(
            (string) $request->validated('identifier'),
            (string) $request->validated('reset_token'),
            (string) $request->validated('password'),
        );

        return response()->json([
            'data' => [
                'reset' => true,
            ],
            'message' => 'Password has been reset successfully. Please sign in with your new password.',
        ]);
    }
}
