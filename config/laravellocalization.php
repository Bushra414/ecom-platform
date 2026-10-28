<?php

return [

    // Supported Locales
    'supportedLocales' => [
        'en' => [
            'name' => 'English',
            'script' => 'Latn',
            'native' => 'English',
            'regional' => 'en_US',
            'dir' => 'ltr',
        ],
        'ar' => [
            'name' => 'Arabic',
            'script' => 'Arab',
            'native' => 'العربية',
            'regional' => 'ar_EG',
            'dir' => 'rtl',
        ],
    ],

    // Automatically determine locale from browser on first visit
    'useAcceptLanguageHeader' => false,

    // If true, default locale (en) is hidden from URL: /dashboard instead of /en/dashboard
    // Arabic URLs will have the /ar prefix: /ar/dashboard
    'hideDefaultLocaleInURL' => true,

    // Display order in language switchers
    'localesOrder' => ['ar', 'en'],

    // Mapping for custom route segments
    'localesMapping' => [],

    // Locale suffix for LC_TIME and LC_MONETARY
    'utf8suffix' => env('LARAVELLOCALIZATION_UTF8SUFFIX', '.UTF-8'),

    // URLs which should not be processed
    'urlsIgnored' => ['/skipped', '/api/*'],

    // HTTP methods ignored by redirection filters
    'httpMethodsIgnored' => ['POST', 'PUT', 'PATCH', 'DELETE'],
];
