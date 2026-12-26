<?php

declare(strict_types=1);

namespace App\Http\Rules\Media;

use App\Http\FormRequest;

class UpdateMediaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'url' => ['required', 'string'],
        ];
    }
}