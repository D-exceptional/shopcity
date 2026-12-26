<?php

declare(strict_types=1);

namespace App\Http\Rules\Notification;

use App\Http\FormRequest;

class CreateNotificationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'details'  => ['required', 'string'],
            'type'     => ['required', 'string'],
            'receiver' => ['required', 'int'],
        ];
    }
}