<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Report;
use Illuminate\Validation\Rule;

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
            'source' => ['required', 'string', Rule::in(Report::ALLOWED_SOURCES)],
             'report_context' => ['required', 'string', Rule::in(Report::ALLOWED_EMAIL_CONTEXTS)],
             'integrity_token' => ['required', 'string'],
        ];
    }
    
}
