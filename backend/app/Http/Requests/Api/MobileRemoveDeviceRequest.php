<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class MobileRemoveDeviceRequest extends FormRequest
{
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'max:4096']];
    }
}
