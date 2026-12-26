<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class GetUserPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type'  => ['required', 'string'], 
            'page'  => ['required', 'number'],
        ];
    }
}