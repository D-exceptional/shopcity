<?php

declare(strict_types=1);

namespace App\Http\Rules\User;

use App\Http\FormRequest;

class SocialRequest extends FormRequest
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