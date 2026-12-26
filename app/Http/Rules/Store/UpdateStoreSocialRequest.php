<?php

declare(strict_types=1);

namespace App\Http\Rules\Store;

use App\Http\FormRequest;

class UpdateStoreSocialRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'facebook'  => ['required', 'string'],
            'instagram' => ['required', 'string'],
            'tiktok'    => ['required', 'string'],
            'twitter'   => ['required', 'string'],
        ];
    }
}