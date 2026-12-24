<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class MobileCloseRequest extends FormRequest
{
    public function rules(): array
    {
        return ['password' => ['required', 'string'], 'confirm' => ['accepted']];
    }
}
