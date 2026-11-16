<?php

namespace App\Modules\Identity\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\AuthenticateWithGoogle;
use App\Modules\Identity\Data\GoogleUserData;
use App\Modules\Orders\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect(Request $request): RedirectResponse
    {
        $locale = app()->getLocale();
        if (! in_array($locale, ['ar', 'en'], true)) {
            $locale = 'en';
        }

        $lp = $locale === 'ar' ? 'ar.' : '';
        $mode = $request->string('mode')->toString() === 'register' ? 'register' : 'login';
        $role = ($mode === 'register' && $request->string('role')->toString() === 'merchant')
            ? 'merchant'
            : 'customer';

        if (! $this->hasGoogleOAuthCredentials()) {
            Log::warning('Google OAuth redirect aborted because Google OAuth credentials are not configured.');

            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_not_configured')],
            ]);
        }

        $request->session()->put([
            'oauth_google_locale' => $locale,
            'oauth_google_mode' => $mode,
            'oauth_google_role' => $role,
        ]);

        try {
            return Socialite::driver('google')->redirect();
        } catch (Throwable $e) {
            report($e);

            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_failed')],
            ]);
        }
    }

    /**
     * Handle Google's OAuth callback for web sign-in and registration.
     */
    public function callback(
        Request $request,
        AuthenticateWithGoogle $action,
        CartService $cartService,
    ): RedirectResponse {
        $locale = (string) $request->session()->pull('oauth_google_locale', app()->getLocale());
        if (! in_array($locale, ['ar', 'en'], true)) {
            $locale = 'en';
        }

        LaravelLocalization::setLocale($locale);
        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        $lp = $locale === 'ar' ? 'ar.' : '';
        $mode = (string) $request->session()->pull('oauth_google_mode', 'login');
        $role = (string) $request->session()->pull('oauth_google_role', 'customer');

        if ($request->filled('error')) {
            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_cancelled')],
            ]);
        }

        if (! $this->hasGoogleOAuthCredentials()) {
            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_not_configured')],
            ]);
        }

        $guestToken = $request->session()->get(CartService::SESSION_TOKEN_KEY);

        try {
            $socialiteUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_state_invalid')],
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_failed')],
            ]);
        }

        $userData = GoogleUserData::fromSocialiteUser($socialiteUser, $locale, $role);

        if ($userData->googleId === '' || $userData->email === '') {
            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_failed')],
            ]);
        }

        if (! $userData->emailVerified) {
            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_email_unverified')],
            ]);
        }

        // Check if a user with this google_id or email already exists
        $existingUser = User::query()->where('google_id', $userData->googleId)->first()
            ?? User::query()->where('email', $userData->email)->first();

        // If user does NOT exist, do NOT create customer directly!
        // Instead, verify account type (Customer vs Merchant) first.
        if ($existingUser === null) {
            $request->session()->put('oauth_google_pending_registration', [
                'google_id' => $userData->googleId,
                'email' => $userData->email,
                'name' => $userData->name,
                'avatar' => $userData->avatar,
                'email_verified' => $userData->emailVerified,
                'locale' => $locale,
                'suggested_role' => ($mode === 'register' && $role === 'merchant') ? 'merchant' : 'customer',
            ]);

            return redirect()->route($lp.'auth.google.account_type');
        }

        // Existing user: authenticate, link Google ID, log in, and redirect directly
        try {
            $result = $action->execute($userData);
        } catch (ValidationException $e) {
            return $this->errorRedirect($lp, $mode, $role)->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            return $this->errorRedirect($lp, $mode, $role)->withErrors([
                'google' => [__('auth.google_failed')],
            ]);
        }

        $user = $result['user'];

        Auth::guard('web')->login($user, true);

        $request->session()->regenerate();

        $cartService->mergeGuestCartIntoUser($user, is_string($guestToken) ? $guestToken : null);

        if ($user->hasRole('merchant')) {
            return redirect()->intended(localized_route('merchant.dashboard'));
        }

        return redirect()->intended(localized_route('customer.dashboard'));
    }

    /**
     * Show the account type verification screen for new Google users.
     */
    public function showAccountType(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('oauth_google_pending_registration');

        if (! is_array($pending) || empty($pending['email']) || empty($pending['google_id'])) {
            return localized_redirect('login')->withErrors([
                'google' => [__('auth.google_session_expired')],
            ]);
        }

        return view('auth.google-account-type', [
            'pending' => $pending,
            'suggestedRole' => $pending['suggested_role'] ?? 'customer',
        ]);
    }

    /**
     * Complete account creation with the verified account type.
     */
    public function completeRegistration(
        Request $request,
        AuthenticateWithGoogle $action,
        CartService $cartService,
    ): RedirectResponse {
        $locale = app()->getLocale();
        $lp = $locale === 'ar' ? 'ar.' : '';
        $pending = $request->session()->get('oauth_google_pending_registration');

        if (! is_array($pending) || empty($pending['email']) || empty($pending['google_id'])) {
            return redirect()->route($lp.'login')->withErrors([
                'google' => [__('auth.google_session_expired')],
            ]);
        }

        $request->validate([
            'account_type' => ['required', 'string', 'in:customer,merchant'],
        ]);

        $role = $request->input('account_type');
        $guestToken = $request->session()->get(CartService::SESSION_TOKEN_KEY);

        try {
            $userData = new GoogleUserData(
                googleId: (string) $pending['google_id'],
                email: (string) $pending['email'],
                name: (string) ($pending['name'] ?? ''),
                avatar: ! empty($pending['avatar']) ? (string) $pending['avatar'] : null,
                emailVerified: (bool) ($pending['email_verified'] ?? true),
                locale: (string) ($pending['locale'] ?? $locale),
                role: $role,
            );

            $result = $action->execute($userData);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route($lp.'login')->withErrors([
                'google' => [__('auth.google_failed')],
            ]);
        }

        $user = $result['user'];

        Auth::guard('web')->login($user, true);

        $request->session()->forget('oauth_google_pending_registration');
        $request->session()->regenerate();

        $cartService->mergeGuestCartIntoUser($user, is_string($guestToken) ? $guestToken : null);

        if ($user->hasRole('merchant')) {
            return redirect()->route($lp.'merchant.onboarding')
                ->with('success', __('auth.merchant_account_created_success'));
        }

        return localized_redirect('customer.dashboard')
            ->with('success', __('auth.customer_account_created_success'));
    }

    /**
     * Cancel pending Google registration and return to sign-in.
     */
    public function cancelRegistration(Request $request): RedirectResponse
    {
        $request->session()->forget('oauth_google_pending_registration');

        return localized_redirect('login');
    }

    /**
     * Determine whether Google OAuth client credentials and redirect URI are configured.
     */
    private function hasGoogleOAuthCredentials(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    /**
     * Redirect back to the originating auth screen on OAuth failure or cancellation.
     */
    private function errorRedirect(string $lp, string $mode, string $role): RedirectResponse
    {
        return match (true) {
            $mode === 'register' && $role === 'merchant' => redirect()->route($lp.'merchant.register'),
            $mode === 'register' => redirect()->route($lp.'register'),
            default => redirect()->route($lp.'login'),
        };
    }
}
