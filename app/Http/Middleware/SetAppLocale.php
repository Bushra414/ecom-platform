<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

class SetAppLocale
{
    /**
     * Handle an incoming request and ensure LaravelLocalization syncs the active locale and direction.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $segment = $request->segment(1);

        if ($segment && LaravelLocalization::checkLocaleInSupportedLocales($segment)) {
            $locale = $segment;
        } else {
            $locale = LaravelLocalization::getDefaultLocale();
        }

        LaravelLocalization::setLocale($locale);
        app()->setLocale($locale);
        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }
}
