<?php

declare(strict_types=1);

namespace App\Http\Rules\Product;

use App\Http\FormRequest;

class FindMinPriceProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'min'   => ['required', 'number'],
            'page'  => ['required', 'number'],
            'total' => ['required', 'number'],
            'view'  => ['required', 'string'],
        ];
    }
}