<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class MiddlewareException extends Exception 
{    
    public function __construct(
        string $message = 'Request blocked by middleware',
        public int $status = 403,
        protected array $headers = [],
        public ?string $action = null, 
    ) {
        parent::__construct($message, $this->status);
    }

    public function headers(): array
    {
        return $this->headers;
    }
}
