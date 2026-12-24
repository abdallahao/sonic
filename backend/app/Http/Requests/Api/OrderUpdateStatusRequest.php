<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class OrderUpdateStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required_without:code', 'nullable', 'string', 'max:255'],
            'code' => ['required_without:status', 'nullable', 'string', 'max:255'],
        ];
    }
}
