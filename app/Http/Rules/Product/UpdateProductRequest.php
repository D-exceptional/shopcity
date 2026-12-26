<?php

declare(strict_types=1);

namespace App\Http\Rules\Product;

use App\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string'],
            'description' => ['required', 'string'],
            'category'    => ['required', 'string'],
            'subcategory' => ['required', 'string'],
            'price'       => ['required', 'number'],
            'slash'       => ['required', 'number'],
            'stock'       => ['required', 'number'],
            'color'       => ['required', 'string'],
            'reselling'   => ['required', 'string'],
            'commission'  => ['required', 'number'],
            'visibility'  => ['required', 'string'],
        ];
    }
}