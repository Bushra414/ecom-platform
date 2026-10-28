<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    /**
     * Handle an incoming request.
     *
     * Shields the administrative surface from public discovery.
     * Unauthenticated users, customers, and merchants receive a 404 Not Found response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(['admin', 'super_admin'])) {
            abort(404);
        }

        return $next($request);
    }
}
