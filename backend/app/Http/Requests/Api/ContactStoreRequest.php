<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class ContactStoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required_without:mobile_no', 'nullable', 'email', 'max:255'],
            'mobile_no' => ['required_without:email', 'nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/D'],
            'content' => ['required', 'string'],
        ];
    }
}
