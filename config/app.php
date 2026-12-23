<?php

declare(strict_types=1);

return [

    'name'      => env('APP_NAME', 'ShopCity'),

    'env'       => env('APP_ENV', 'development'),

    'debug'     => env('APP_DEBUG', true),

    'url'       => env('APP_URL', '/projects/showcase/shopcity'), // Change to '' if the site is hosted online root domain (e.g., https://example.com)

    'log_file'  => env('APP_LOG_FILE', 'application.log'),

    'display'   => [

        'view_enabled' => env('APP_ENABLE_VIEWS', true),

        'view_path' => env('APP_VIEW_PATH', 'resources/views'), // Change to /views or the actual folder name where view files are stored 

    ],
    
];