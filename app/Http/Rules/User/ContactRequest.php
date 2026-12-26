<?php

declare(strict_types=1);

namespace App\Http\Rules\User;

use App\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string'],
            'email'    => ['required', 'email'],
            'contact'  => ['required', 'string'],
            'country'  => ['required', 'string'],
            'subject'  => ['required', 'string'],
            'message'  => ['required', 'string'],
            'code'     => ['required', 'string'],
        ];
    }
}