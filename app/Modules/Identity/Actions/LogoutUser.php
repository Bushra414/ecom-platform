<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class LogoutUser
{
    /**
     * Log out the user by revoking current API token or invalidating web session.
     */
    public function execute(Request $request, ?User $user = null): void
    {
        $user ??= $request->user();

        if (! $user) {
            return;
        }

        // Revoke current Sanctum token if API request
        $token = $user->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        // Invalidate session if session-based request
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        Auth::forgetGuards();
    }
}
