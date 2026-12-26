<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class SingleTransferRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'      => ['required', 'string'], 
            'bank'      => ['required', 'string'], 
            'account'   => ['required', 'string'],
            'amount'    => ['required', 'number'],
            'narration' => ['required', 'string'],
            'currency'  => ['required', 'string'], 
            'reference' => ['required', 'string'],
        ];
    }
}