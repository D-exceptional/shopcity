<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class VerifyPaymentManualRequest extends FormRequest
{
    public function rules(): array
    {
        return [
           'reference' => ['required', 'string'],
        ];
    }
}