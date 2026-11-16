<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;

if (! function_exists('localized_route_name')) {
    /**
     * Resolves a named route with the active locale prefix ('ar.' for Arabic).
     */
    function localized_route_name(string $name, ?string $locale = null): string
    {
        $currentLocale = $locale ?? app()->getLocale();
        $cleanName = ltrim($name, '.');

        // If route already starts with 'ar.', don't prepend again
        if (str_starts_with($cleanName, 'ar.')) {
            return $currentLocale === 'ar' ? $cleanName : substr($cleanName, 3);
        }

        return ($currentLocale === 'ar' ? 'ar.' : '').$cleanName;
    }
}

if (! function_exists('localized_route')) {
    /**
     * Generates a URL to a named route with active locale prefix.
     */
    function localized_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route(localized_route_name($name), $parameters, $absolute);
    }
}

if (! function_exists('localized_redirect')) {
    /**
     * Creates a redirect response to a localized named route.
     *
     * @param  array<string, mixed>  $headers
     */
    function localized_redirect(string $name, mixed $parameters = [], int $status = 302, array $headers = []): RedirectResponse
    {
        return redirect()->route(localized_route_name($name), $parameters, $status, $headers);
    }
}
