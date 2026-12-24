<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class MobileDeviceRequest extends FormRequest
{
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'min:16', 'max:4096'], 'platform' => ['required', 'in:ios,android,web']];
    }
}
