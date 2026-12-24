<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class OtpVerifyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mobile_no' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }
}
