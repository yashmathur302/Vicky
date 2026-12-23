<?php

namespace App\Http\Requests\Admin\Auth;

use App\Models\SecuritySetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\RateLimiter;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }

    // Limits requests per email and per IP, whichever runs out first
    public function ensureIsNotRateLimited(): void
    {
        $emailLimit = SecuritySetting::valueOf('admin_forgot_email_max_attempts', 3);
        $ipLimit = SecuritySetting::valueOf('admin_forgot_ip_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($this->emailKey(), $emailLimit) || RateLimiter::tooManyAttempts($this->ipKey(), $ipLimit)) {
            $seconds = max(
                RateLimiter::availableIn($this->emailKey()),
                RateLimiter::availableIn($this->ipKey())
            );

            throw new HttpResponseException(response()->json([
                'message' => 'Too many requests.',
                'locked_seconds' => $seconds,
            ], 429));
        }
    }

    public function hitRateLimiter(): void
    {
        $decay = SecuritySetting::valueOf('admin_forgot_decay', 60);

        RateLimiter::hit($this->emailKey(), $decay);
        RateLimiter::hit($this->ipKey(), $decay);
    }

    protected function emailKey(): string
    {
        return 'forgot-email|' . normalize_email($this->input('email'));
    }

    protected function ipKey(): string
    {
        return 'forgot-ip|' . $this->ip();
    }
}
