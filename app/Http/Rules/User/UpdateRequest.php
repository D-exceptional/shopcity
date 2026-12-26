<?php

declare(strict_types=1);

namespace App\Http\Rules\User;

use App\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public static function rules(): array
    {
        return [
            'firstname' => ['required', 'string'],
            'lastname'  => ['required', 'string'],
            'contact'   => ['required', 'string'],
        ];
    }
}