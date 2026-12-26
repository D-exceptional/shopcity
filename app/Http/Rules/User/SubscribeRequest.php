<?php

declare(strict_types=1);

namespace App\Http\Rules\User;

use App\Http\FormRequest;

class SubscribeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token'     => ['required', 'string'],
            'device_id' => ['required', 'string'],
        ];
    }
}