<?php

namespace App\Modules\Identity\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\AuthenticateUser;
use App\Modules\Identity\Actions\LogoutUser;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Data\LoginData;
use App\Modules\Identity\Data\RegisterUserData;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Orders\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Show web login page.
     */
    public function showLogin(): View
    {
        return view('auth.login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle web login submission.
     */
    public function login(LoginRequest $request, AuthenticateUser $action, CartService $cartService): RedirectResponse
    {
        $guestToken = $request->session()->get(CartService::SESSION_TOKEN_KEY);

        $user = $action->execute(LoginData::fromRequest($request));

        Auth::guard('web')->login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        $cartService->mergeGuestCartIntoUser($user, is_string($guestToken) ? $guestToken : null);

        if ($user->hasRole(['admin', 'super_admin'])) {
            return redirect()->intended(localized_route('admin.dashboard'));
        }

        if ($user->hasRole('merchant')) {
            return redirect()->intended(localized_route('merchant.dashboard'));
        }

        return redirect()->intended(localized_route('customer.dashboard'));
    }

    /**
     * Show web register page.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Show merchant onboarding registration page.
     */
    public function showMerchantRegister(): View
    {
        return view('auth.register', [
            'isMerchant' => true,
            'openRegister' => true,
        ]);
    }

    /**
     * Handle web registration submission.
     */
    public function register(RegisterRequest $request, RegisterUser $action, CartService $cartService): RedirectResponse
    {
        $guestToken = $request->session()->get(CartService::SESSION_TOKEN_KEY);

        $user = $action->execute(RegisterUserData::fromRequest($request));

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        $cartService->mergeGuestCartIntoUser($user, is_string($guestToken) ? $guestToken : null);

        if ($user->hasRole('merchant')) {
            return localized_redirect('merchant.onboarding');
        }

        return redirect()->intended(localized_route('customer.dashboard'));
    }

    /**
     * Log out the web user.
     */
    public function logout(Request $request, LogoutUser $action): RedirectResponse
    {
        $action->execute($request);

        return localized_redirect('login');
    }

    /**
     * Show authenticated user dashboard or redirect to actor portal.
     */
    public function dashboard(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasRole(['admin', 'super_admin'])) {
            return localized_redirect('admin.dashboard');
        }

        if ($user->hasRole('merchant')) {
            return localized_redirect('merchant.onboarding');
        }

        return localized_redirect('customer.dashboard');
    }
}
