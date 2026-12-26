<?php

declare(strict_types=1);

namespace App\Http\Rules\Product;

use App\Http\FormRequest;

class AddProductReviewRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'review' => ['required', 'string'],
            'rating' => ['required', 'number'],
        ];
    }
}