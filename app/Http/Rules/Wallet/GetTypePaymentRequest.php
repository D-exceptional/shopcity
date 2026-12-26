<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class GetTypePaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'table' => ['required', 'string'], 
            'page'  => ['required', 'number'],
        ];
    }
}