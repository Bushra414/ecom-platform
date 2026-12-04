<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Image Processing Driver
    |--------------------------------------------------------------------------
    | Supported: "auto" (prefers imagick, falls back to gd), "gd", "imagick"
    */
    'driver' => env('IMAGE_DRIVER', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Output Format & Compression Quality
    |--------------------------------------------------------------------------
    */
    'default_format' => env('IMAGE_DEFAULT_FORMAT', 'webp'),
    'enable_avif' => filter_var(env('IMAGE_ENABLE_AVIF', false), FILTER_VALIDATE_BOOLEAN),

    'quality' => [
        'webp' => (int) env('IMAGE_QUALITY_WEBP', 82),
        'jpg' => (int) env('IMAGE_QUALITY_JPG', 85),
        'png' => (int) env('IMAGE_QUALITY_PNG', 85),
        'avif' => (int) env('IMAGE_QUALITY_AVIF', 70),
    ],

    /*
    |--------------------------------------------------------------------------
    | Server-Side Validation & Decompression Bomb Guards
    |--------------------------------------------------------------------------
    */
    'max_upload_kb' => (int) env('IMAGE_MAX_UPLOAD_KB', 8192),
    'max_width' => (int) env('IMAGE_MAX_WIDTH', 6000),
    'max_height' => (int) env('IMAGE_MAX_HEIGHT', 6000),
    'max_pixels' => (int) env('IMAGE_MAX_PIXELS', 25_000_000),

    'allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/webp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Lifecycle, Retention & Queue Processing
    |--------------------------------------------------------------------------
    */
    'retain_original' => filter_var(env('IMAGE_RETAIN_ORIGINAL', false), FILTER_VALIDATE_BOOLEAN),
    'queue_enabled' => filter_var(env('IMAGE_QUEUE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'queue_name' => env('IMAGE_QUEUE_NAME', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Generated Variants
    |--------------------------------------------------------------------------
    */
    'variants' => [
        'thumbnail' => [
            'width' => 150,
            'height' => 150,
            'mode' => 'cover',
        ],
        'card' => [
            'width' => 400,
            'height' => 400,
            'mode' => 'scale_down',
        ],
        'detail' => [
            'width' => 1200,
            'height' => 1200,
            'mode' => 'scale_down',
        ],
        'zoom' => [
            'width' => 1800,
            'height' => 1800,
            'mode' => 'scale_down',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource Presets (Disk & Variants)
    |--------------------------------------------------------------------------
    */
    'resources' => [
        'products' => [
            'disk' => 'public',
            'variants' => ['thumbnail', 'card', 'detail', 'zoom'],
            'primary' => 'detail',
        ],
        'stores' => [
            'disk' => 'local',
            'variants' => ['thumbnail', 'card', 'detail'],
            'primary' => 'detail',
        ],
        'markets' => [
            'disk' => 'public',
            'variants' => ['card', 'detail'],
            'primary' => 'detail',
        ],
        'categories' => [
            'disk' => 'public',
            'variants' => ['thumbnail', 'card', 'detail'],
            'primary' => 'detail',
        ],
        'drivers' => [
            'disk' => 'public',
            'variants' => ['thumbnail', 'card'],
            'primary' => 'card',
        ],
        'driver_documents' => [
            'disk' => 'local',
            'variants' => ['detail'],
            'primary' => 'detail',
        ],
        'vehicles' => [
            'disk' => 'public',
            'variants' => ['thumbnail', 'card'],
            'primary' => 'card',
        ],
        'vehicle_documents' => [
            'disk' => 'local',
            'variants' => ['detail'],
            'primary' => 'detail',
        ],
        'refunds' => [
            'disk' => 'public',
            'variants' => ['card', 'detail'],
            'primary' => 'detail',
        ],
        'profiles' => [
            'disk' => 'public',
            'variants' => ['thumbnail', 'card'],
            'primary' => 'card',
        ],
    ],
];
