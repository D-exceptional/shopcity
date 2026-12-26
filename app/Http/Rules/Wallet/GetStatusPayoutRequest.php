<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class GetStatusPayoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'string'], 
            'page'   => ['required', 'number'],
        ];
    } 
}