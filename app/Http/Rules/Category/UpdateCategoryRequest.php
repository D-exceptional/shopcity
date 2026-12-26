<?php

declare(strict_types=1);

namespace App\Http\Rules\Category;

use App\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
        ];
    }
}