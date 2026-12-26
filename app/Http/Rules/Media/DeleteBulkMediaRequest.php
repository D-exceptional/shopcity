<?php

declare(strict_types=1);

namespace App\Http\Rules\Media;

use App\Http\FormRequest;

class DeleteBulkMediaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'urls' => ['required', 'array'],
        ];
    }
}