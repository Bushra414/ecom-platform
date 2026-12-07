<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminMfaVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('admin.mfa_enabled', false)) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user || ! $user->hasRole(['admin', 'super_admin'])) {
            return $next($request);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if (str_contains($routeName, 'admin.mfa.') || str_contains($routeName, 'admin.logout')) {
            return $next($request);
        }

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if (empty($user->totp_enabled_at) || empty($user->totp_secret)) {
            return redirect()->route($lp.'admin.mfa.setup');
        }

        if (! $request->session()->get('admin_mfa_verified_at')) {
            return redirect()->route($lp.'admin.mfa.challenge');
        }

        return $next($request);
    }
}
