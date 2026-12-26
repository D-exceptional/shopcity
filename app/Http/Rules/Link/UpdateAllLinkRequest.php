<?php

declare(strict_types=1);

namespace App\Http\Rules\Link;

use App\Http\FormRequest;

class UpdateAllLinkRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'string'],
        ];
    }
}