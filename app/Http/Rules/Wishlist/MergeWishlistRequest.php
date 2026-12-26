<?php

declare(strict_types=1);

namespace App\Http\Rules\Wishlist;

use App\Http\FormRequest;

class MergeWishlistRequest extends FormRequest
{
    public function rules(): array
    {
        return [
           'wishlist' => ['required', 'array'],
        ];
    }
}