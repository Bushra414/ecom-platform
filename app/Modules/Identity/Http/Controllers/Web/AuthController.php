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
    public function login(LoginRequest $request, AuthenticateUser $action): RedirectResponse
    {
        $user = $action->execute(LoginData::fromRequest($request));

        Auth::guard('web')->login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Show web register page.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Handle web registration submission.
     */
    public function register(RegisterRequest $request, RegisterUser $action): RedirectResponse
    {
        $user = $action->execute(RegisterUserData::fromRequest($request));

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Log out the web user.
     */
    public function logout(Request $request, LogoutUser $action): RedirectResponse
    {
        $action->execute($request);

        return redirect()->route('login');
    }

    /**
     * Show authenticated user dashboard.
     */
    public function dashboard(Request $request): View
    {
        return view('dashboard', [
            'user' => $request->user(),
        ]);
    }
}
