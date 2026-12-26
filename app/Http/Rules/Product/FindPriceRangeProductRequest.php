<?php

declare(strict_types=1);

namespace App\Http\Rules\Product;

use App\Http\FormRequest;

class FindPriceRangeProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'min'   => ['required', 'number'],
            'max'   => ['required', 'number'],
            'page'  => ['required', 'number'],
            'total' => ['required', 'number'],
            'view'  => ['required', 'string'],
        ];
    }
}