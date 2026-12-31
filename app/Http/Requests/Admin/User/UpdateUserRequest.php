<?php

namespace App\Http\Requests\Admin\User;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = (int) $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255', "regex:/^(?=.*\\pL)[\\pL\\pM\\pN\\x{200C}\\x{200D} .'’-]+$/u"],
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-zA-Z0-9_]+$/', Rule::unique('users')->ignore($userId)->whereNull('deleted_at')],
            'email' => [
                'required', 'string', 'max:255', 'email:rfc,strict',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
                function ($attribute, $value, $fail) use ($userId) {
                    if (app(UserRepository::class)->emailTakenByOther(normalize_email($value), $userId)) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'bio' => 'nullable|string',
            'gender' => 'nullable|in:male,female,other',
            'dob' => [
                'nullable',
                'date_format:d/m/Y',
                'after_or_equal:01/01/1950',
                'before_or_equal:' . now()->subYears(12)->format('d/m/Y'),
            ],
            'location' => 'nullable|string|max:255',
            'website' => 'nullable|url',
            'work' => 'nullable|string|max:255',
            'facebook_link' => 'nullable|url',
            'instagram_link' => 'nullable|url',
            'linkedin_link' => 'nullable|url',
            'twitter_link' => 'nullable|url',
            'interests' => 'nullable|string',
            'education' => 'nullable|string',
            'password' => ['nullable', 'confirmed', ...User::passwordRules()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'The name may only contain letters, numbers with letters, spaces, dots, apostrophes and hyphens.',
            'password.regex' => 'The password must not contain any spaces.',
            'dob.after_or_equal' => 'Date of birth cannot be earlier than 1950.',
            'dob.before_or_equal' => 'User must be at least 12 years old to have an account.',
        ];
    }

    // Checkboxes and "remove image" buttons, which have no validation rules
    public function flags(): array
    {
        return [
            // null = the admin did not touch this toggle
            'email_verified' => $this->has('email_verified_at') === $this->boolean('was_verified') ? null : $this->has('email_verified_at'),
            'is_banned' => $this->has('is_banned') === $this->boolean('was_banned') ? null : $this->has('is_banned'),
            // 'email_verified' => $this->has('email_verified_at'),
            // 'is_banned' => $this->has('is_banned'),
            'is_private' => $this->has('is_private'),
            'remove_profile_picture' => $this->remove_profile_picture == 1,
            'remove_cover_image' => $this->remove_cover_image == 1,
        ];
    }
}
