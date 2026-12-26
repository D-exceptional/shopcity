<?php

declare(strict_types=1);

namespace App\Http\Rules\Checkout;

use App\Http\FormRequest;

class ProcessCheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'subtotal' => ['required', 'number'],
            'tax'      => ['required', 'number'],
            'discount' => ['required', 'number'],
            'shipping' => ['required', 'number'],
            'total'    => ['required', 'number'],
            'address'  => ['required', 'string'],
            'items'    => ['required', 'array'],
        ];
    }
}