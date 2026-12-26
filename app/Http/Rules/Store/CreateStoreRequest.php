<?php

declare(strict_types=1);

namespace App\Http\Rules\Store;

use App\Http\FormRequest;

class CreateStoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string'],
            'avatar'      => ['required', 'string'],
            'description' => ['required', 'string'],
            'type'        => ['required', 'string'],
            'delivery'    => ['required', 'string'],
        ];
    }
}