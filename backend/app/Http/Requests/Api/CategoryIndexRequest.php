<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class CategoryIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'vendor_id' => ['sometimes', 'integer', 'min:1'],
            'vendor_type' => ['sometimes', 'integer', 'exists:vn_types_of_vendors,id'],
        ];
    }
}
