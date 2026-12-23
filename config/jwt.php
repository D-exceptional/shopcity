<?php

declare(strict_types=1);

return [
    
    'secret' => env('JWT_SECRET', ''),

    'ttl' => (int) env('JWT_TTL', 7200),

    'refresh_ttl' => (int) env('JWT_REFRESH_TTL', 86400 * 7), // 7 days
    
];