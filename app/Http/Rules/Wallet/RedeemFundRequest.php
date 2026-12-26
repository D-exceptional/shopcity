<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class RedeemFundRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'itemId'  => ['required', 'number'],
            'storeId' => ['required', 'number'],
            'status'  => ['required', 'string'],
        ];
    }
}