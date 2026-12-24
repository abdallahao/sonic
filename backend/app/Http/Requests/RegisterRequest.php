<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'mobile_no' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/', 'unique:um_users,mobile_no', function ($attribute, $value, $fail) {
                if (is_string($value) && User::withTrashed()->where('mobile_normalized', Phone::normalized($value))->exists()) {
                    $fail(__('validation.unique', ['attribute' => $attribute]));
                }
            }],
            'email' => ['nullable', 'email', 'unique:um_users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
