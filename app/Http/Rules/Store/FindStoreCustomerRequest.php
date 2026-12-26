<?php

declare(strict_types=1);

namespace App\Http\Rules\Store;

use App\Http\FormRequest;

class FindStoreCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'string'],
            'page' => ['required', 'number'],
        ];
    }
}