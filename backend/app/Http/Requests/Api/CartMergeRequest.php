<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class CartMergeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['items' => ['required', 'array', 'min:1', 'max:50'], 'items.*.variation_id' => ['required', 'integer', 'min:1', 'distinct'], 'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999']];
    }
}
