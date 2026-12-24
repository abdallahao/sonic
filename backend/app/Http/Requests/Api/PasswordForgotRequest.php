<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class PasswordForgotRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mobile_no' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ];
    }
}
