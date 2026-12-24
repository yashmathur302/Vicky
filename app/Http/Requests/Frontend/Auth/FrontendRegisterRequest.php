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
            'name' => 'required|string|max:255',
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
            'password.regex' => 'The password must not contain any spaces.',     
            'terms.accepted' => 'You must read and accept the Terms & Conditions to register.',
            
        ];
    }
    
    
}


