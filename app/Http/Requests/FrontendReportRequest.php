<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FrontendReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

                                      
    public function rules(): array                             
    {
        return [
             'user_id'=>  ['required', 'exists:users,id'],
             'hash' =>  ['required', 'string'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
    
}
