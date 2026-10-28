<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\AuthenticateUser;
use App\Modules\Identity\Actions\LogoutUser;
use App\Modules\Identity\Data\LoginData;
use App\Modules\Identity\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    /**
     * Show the dedicated administrative login console.
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if ($user) {
            if ($user->hasRole(['admin', 'super_admin'])) {
                return redirect()->route($lp.'admin.dashboard');
            }

            // Public / non-admin users cannot access the admin login console
            abort(404);
        }

        return view('admin.auth.login');
    }

    /**
     * Process administrative credentials.
     */
    public function login(LoginRequest $request, AuthenticateUser $action): RedirectResponse
    {
        $user = $action->execute(LoginData::fromRequest($request));

        if (! $user->hasRole(['admin', 'super_admin'])) {
            throw ValidationException::withMessages([
                'identifier' => __('auth.failed'),
            ]);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->intended(route($lp.'admin.dashboard'));
    }

    /**
     * Terminate the administrative session.
     */
    public function logout(Request $request, LogoutUser $action): RedirectResponse
    {
        $action->execute($request);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.login');
    }
}
