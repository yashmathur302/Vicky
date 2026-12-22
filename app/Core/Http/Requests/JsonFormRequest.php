<?php

namespace App\Core\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class JsonFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // The frontend JS reads only `message`, so AJAX requests get the first error in that shape.
    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            throw new HttpResponseException(
                response()->json(['message' => $validator->errors()->first()], 422)
            );
        }

        parent::failedValidation($validator);
    }
}
