<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class GetChannelPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string'], 
            'status'  => ['required', 'string'], 
            'page'    => ['required', 'number'],
        ];
    }
}