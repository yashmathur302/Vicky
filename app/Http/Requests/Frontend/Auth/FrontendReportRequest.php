<?php

namespace App\Http\Requests\Frontend\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Report;
use Illuminate\Validation\Rule;
use App\Models\SecurityAlert;

class FrontendReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

                                      
    public function rules(): array                             
    {
        return [
             'user_id'=>  ['required', 'integer', 'exists:users,id'],
             'hash' =>  ['required', 'string'],
            'alert_type' => ['required', 'string', Rule::in(SecurityAlert::ALLOWED_TYPES)],
            'integrity_token' => ['required', 'string'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
    
}
