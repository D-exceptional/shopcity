<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class GetStatusPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'table'  => ['required', 'string'], 
            'column' => ['required', 'string'],
            'status' => ['required', 'string'], 
            'page'   => ['required', 'number'],
        ];
    }
}