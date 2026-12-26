<?php

declare(strict_types=1);

namespace App\Http\Rules\Mail;

use App\Http\FormRequest;

class SubscribeMailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
           'email' => ['required', 'string'],
        ];
    }
}