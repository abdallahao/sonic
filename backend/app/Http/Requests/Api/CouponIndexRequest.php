<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class CouponIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'vendor_id' => ['required', 'integer', 'exists:vn_vendors,id'],
        ];
    }
}
