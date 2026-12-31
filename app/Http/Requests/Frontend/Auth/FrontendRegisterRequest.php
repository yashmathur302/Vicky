<?php

// namespace App\Http\Requests;
namespace App\Http\Requests\Frontend\Auth;


use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Repositories\UserRepository;
use Illuminate\Validation\Rules\Password;

class FrontendRegisterRequest extends FormRequest
{
    
    
 public function authorize()
{
         return true;
}

    public function rules(UserRepository $users)
    {
        return [
            'name' => ['required', 'string', 'max:255', "regex:/^(?=.*\\pL)[\\pL\\pM\\pN\\x{200C}\\x{200D} .'’-]+$/u"],
            'username' => [
                 'required',
                'string',
                 'min:3',
                'max:20',
                 'regex:/^[a-zA-Z0-9_]+$/',
                Rule::unique('users')->whereNull('deleted_at'),
            ],
            'email' => [
               'bail',
                'required',
                'string',
                'max:255',
                'email:rfc,strict',
                function ($attribute, $value, $fail) use ($users) {
                    // if ($users->findDeletedByEmail($value)?->admin_ban_decision === 'banned') {
                    if ($users->findDeletedByEmail($value)?->is_banned) {
                        return $fail('This account is banned. Please contact the admin.');
                    }
                    if ($users->emailExists($value)) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
            
            'password' => [
                'required',
                 'confirmed',
                Password::min(8)->max(20)->mixedCase()->numbers()->symbols(),
                 'regex:/^\S*$/',
            ],
             'terms' => 'accepted',
        ];
    }

    public function messages()
    {
        
        return [
            'name.regex' => 'The name may only contain letters, numbers with letters, spaces, dots, apostrophes and hyphens.',
            'password.regex' => 'The password must not contain any spaces.',     
            'terms.accepted' => 'You must read and accept the Terms & Conditions to register.',
            
        ];
    }
    
    
}


