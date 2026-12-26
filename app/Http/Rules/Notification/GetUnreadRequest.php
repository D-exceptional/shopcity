<?php

declare(strict_types=1);

namespace App\Http\Rules\Notification;

use App\Http\FormRequest;

class GetUnreadRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page'  => ['number'],
            'limit' => ['number'],
        ];
    }
}