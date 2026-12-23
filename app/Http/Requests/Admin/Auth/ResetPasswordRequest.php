<?php

namespace App\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\User;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Same password rules as the frontend reset
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', ...User::passwordRules()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.regex' => 'The password must not contain any spaces.',
        ];
    }
}
