<?php

namespace App\Http\Requests\Frontend\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class FrontendResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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