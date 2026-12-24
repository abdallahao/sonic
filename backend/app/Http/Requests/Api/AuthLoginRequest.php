<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class AuthLoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mobile_no' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'password' => ['required', 'string'], 'device_name' => ['sometimes', 'string', 'max:80'],
        ];
    }
}
