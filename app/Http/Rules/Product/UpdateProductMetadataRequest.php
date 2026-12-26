<?php

declare(strict_types=1);

namespace App\Http\Rules\Product;

use App\Http\FormRequest;

class UpdateProductMetadataRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'visibility' => ['required', 'string'],
            'featured'   => ['required', 'boolean'], // For Paid Promotion
        ];
    }
}