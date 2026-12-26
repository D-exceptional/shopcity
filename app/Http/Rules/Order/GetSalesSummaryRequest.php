<?php

declare(strict_types=1);

namespace App\Http\Rules\Order;

use App\Http\FormRequest;

class GetSalesSummaryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'view'   => ['required', 'string'],
            'period' => ['required', 'string'],
            'start'  => ['required', 'string'],
            'end'    => ['required', 'string'],
        ];
    }
}