<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class GetReferencePaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
           'type'       => ['required', 'string'],
            'reference' => ['required', 'string'],
        ];
    }
}