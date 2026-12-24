<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class PricingQuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'address_book_id' => ['sometimes', 'integer', 'min:1'],
            'coupon_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'offer_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
