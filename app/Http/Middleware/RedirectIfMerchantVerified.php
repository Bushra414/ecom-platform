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
            $merchant = Merchant::query()
                ->whereHas('members', function ($q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->where('status', 'active');
                })
                ->first();

            if ($merchant && $merchant->verification_status?->isApproved()) {
                $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

                return redirect()
                    ->route($lp.'merchant.dashboard')
                    ->with('info', 'Your business is fully verified! Welcome to your merchant management panel.');
            }
        }

        return $next($request);
    }
}
