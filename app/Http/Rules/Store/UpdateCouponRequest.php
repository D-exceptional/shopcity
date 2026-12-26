<?php

declare(strict_types=1);

namespace App\Http\Rules\Store;

use App\Http\FormRequest;

class UpdateCouponRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code'     => ['required', 'string'],
            'discount' => ['required', 'number'],
            'status'   => ['required', 'string'],
        ];
    }
}