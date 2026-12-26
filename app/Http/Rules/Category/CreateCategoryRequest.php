<?php

declare(strict_types=1);

namespace App\Http\Rules\Category;

use App\Http\FormRequest;

class CreateCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
           'category' => ['required', 'string'],
        ];
    }
}