<?php

declare(strict_types=1);

namespace App\Http\Rules\Store;

use App\Http\FormRequest;

class UpdateStoreDetailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string'],
            'description' => ['required', 'string'],
            'delivery'    => ['required', 'string'],
        ];
    }
}