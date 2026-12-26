<?php

declare(strict_types=1);

namespace App\Http\Rules\User;

use App\Http\FormRequest;

class BillingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'address' => ['required', 'string'],
            'city'    => ['required', 'string'],
            'code'    => ['required', 'number'],
        ];
    }
}