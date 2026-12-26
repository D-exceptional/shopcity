<?php

declare(strict_types=1);

namespace App\Http\Rules\Cart;

use App\Http\FormRequest;

class MergeCartRequest extends FormRequest
{
    public function rules(): array
    {
        return [
           'cart' => ['required', 'array'],
        ];
    }
}