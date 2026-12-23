<?php

namespace App\Http\Requests\Admin\User;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-zA-Z0-9_]+$/', Rule::unique('users')->whereNull('deleted_at')],
            'email' => [
                'required', 'string', 'max:255', 'email:rfc,strict',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
                function ($attribute, $value, $fail) {
                    // Only active accounts count; a deleted account with this email gets restored
                    if (app(UserRepository::class)->emailExists(normalize_email($value))) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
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
