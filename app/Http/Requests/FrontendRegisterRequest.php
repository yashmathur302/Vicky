<?php

namespace App\Http\Requests;



use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\User;
use Illuminate\Validation\Rules\Password;

class FrontendRegisterRequest extends FormRequest
{
    
    
 public function authorize()
{
         return true;
}

    public function rules()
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
                'max: 255',
               'email: rfc,strict',      
                function ($attribute, $value, $fail) {
                    $cleanEmail = strtolower(trim((string) $value));

                    if (User::where('email_hash', blind_hash($cleanEmail))->exists()) {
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


