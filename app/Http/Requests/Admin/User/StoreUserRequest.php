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
            'name' => ['required', 'string', 'max:255', "regex:/^(?=.*\\pL)[\\pL\\pM\\pN\\x{200C}\\x{200D} .'’-]+$/u"],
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
            'name.regex' => 'The name may only contain letters, numbers with letters, spaces, dots, apostrophes and hyphens.',
            'password.regex' => 'The password must not contain any spaces.',
        ];
    }
}
