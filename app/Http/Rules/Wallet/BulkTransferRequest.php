<?php

declare(strict_types=1);

namespace App\Http\Rules\Wallet;

use App\Http\FormRequest;

class BulkTransferRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'     => ['required', 'string'],
            'bulk_data' => ['required', 'array'],
        ];
    }
}