<?php

namespace App\Http\Middleware;

use App\Modules\Merchants\Models\Merchant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfMerchantVerified
{
    /**
     * Handle an incoming request.
     *
     * If the authenticated merchant's verification status is approved,
     * lock out all onboarding screens and redirect to the operational dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $merchant = $user->activeMerchant();

            if ($merchant && $merchant->verification_status?->isApproved()) {
                return localized_redirect('merchant.dashboard')
                    ->with('info', 'Your business is fully verified! Welcome to your merchant management panel.');
            }
        }

        return $next($request);
    }
}
