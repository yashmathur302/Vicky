<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

class NormalizeLineEndings extends TransformsRequest
{
    protected $except = [
        'current_password',
         'password',
         'password_confirmation',
    ];
    protected function transform($key, $value)
    {
        if (in_array($key, $this->except, true) || ! is_string($value)) { return $value; }
        return str_replace(["\r\n", "\r"], "\n", $value);
    }
}