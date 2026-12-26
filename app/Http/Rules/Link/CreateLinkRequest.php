<?php

declare(strict_types=1);

namespace App\Http\Rules\Link;

use App\Http\FormRequest;

class CreateLinkRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'productId' => ['required', 'number'],
            'userId'    => ['required', 'number'],
            'short'     => ['required', 'string'],
            'long'      => ['required', 'string'],
            'code'      => ['required', 'string'],
            'status'    => ['required', 'string'],
        ];
    }
}