<?php

declare(strict_types=1);

return [
    
    'driver' => env('QUEUE_DRIVER', 'redis'), // redis | database

    'default' => env('QUEUE_NAME', 'default'),
];