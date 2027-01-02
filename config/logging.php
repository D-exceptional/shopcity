<?php

declare(strict_types=1);

return [

    'default' => 'application',

    'channels' => [

        'application' => [
            'path' => log_path('/application.log'),
            'level' => 'debug'
        ],

        'event' => [
            'path' => log_path('/event.log'),
            'level' => 'debug'
        ],

        'flutterwave' => [
            'path' => log_path('/flutterwave.log'),
            'level' => 'info'
        ],

        'mail' => [
            'path' => log_path('/mail.log'),
            'level' => 'info'
        ],

        'media' => [
            'path' => log_path('/media.log'),
            'level' => 'info'
        ],

        'php' => [
            'path' => log_path('/php.log'),
            'level' => 'debug'
        ],

        'provider' => [
            'path' => log_path('/provider.log'),
            'level' => 'debug'
        ],

        'push' => [
            'path' => log_path('/push.log'),
            'level' => 'info'
        ],

        'router' => [
            'path' => log_path('/router.log'),
            'level' => 'debug'
        ],

        'queue' => [
            'path' => log_path('/queue.log'),
            'level' => 'debug'
        ],
    ],

];