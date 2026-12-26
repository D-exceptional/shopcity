<?php

declare(strict_types=1);

namespace App\Http\Rules\Product;

use App\Http\FormRequest;

class FindStoreCategoryProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page'  => ['required', 'number'],
            'total' => ['required', 'number'],
            'view'  => ['required', 'string'],
        ];
    }
}