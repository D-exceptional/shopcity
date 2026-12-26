<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class UpdatePaymentDetailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'account' => ['required', 'number'],
            'bank'   => ['required', 'string'],
            'code'   => ['required', 'string'],
        ];
    }
}