<?php

namespace App\Http\Requests\Frontend\Auth;

use App\Models\SecuritySetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class FrontendForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    // Blocks the request while the email or the IP is locked
    public function ensureIsNotRateLimited(): void
    {
        $seconds = max(
            $this->remainingLockSeconds($this->emailLockKey()),
            $this->remainingLockSeconds($this->ipLockKey())
        );

        if ($seconds > 0) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Too many requests.',
                    'locked_seconds' => $seconds,
                ], 429)->header('Retry-After', $seconds)
            );
        }
    }

    // Unknown emails are counted too, otherwise the limit would show which emails exist
    public function hitRateLimiter(): void
    {
        $window = SecuritySetting::valueOf('frontend_forgot_attempt_window', 300);

        if (RateLimiter::hit($this->emailKey(), $window) >= SecuritySetting::valueOf('frontend_forgot_email_max_attempts', 3)) {
            $this->lock($this->emailLockKey());
            RateLimiter::clear($this->emailKey());
        }

        if (RateLimiter::hit($this->ipKey(), $window) >= SecuritySetting::valueOf('frontend_forgot_ip_max_attempts', 5)) {
            $this->lock($this->ipLockKey());
            RateLimiter::clear($this->ipKey());
        }
    }

    private function lock(string $lockKey): void
    {
        $seconds = SecuritySetting::valueOf('frontend_forgot_lock_time', 300);

        Cache::put($lockKey, now()->addSeconds($seconds)->timestamp, $seconds);
    }

    private function remainingLockSeconds(string $lockKey): int
    {
        $unlockAt = Cache::get($lockKey);

        if (! is_numeric($unlockAt)) {
            return 0;
        }

        $remaining = (int) $unlockAt - now()->timestamp;

        if ($remaining <= 0) {
            Cache::forget($lockKey);

            return 0;
        }

        return $remaining;
    }

    private function emailKey(): string
    {
        return 'frontend-forgot-email|' . normalize_email($this->input('email'));
    }

    private function ipKey(): string
    {
        return 'frontend-forgot-ip|' . $this->ip();
    }

    private function emailLockKey(): string
    {
        return 'frontend-forgot-email-lock|' . normalize_email($this->input('email'));
    }

    private function ipLockKey(): string
    {
        return 'frontend-forgot-ip-lock|' . $this->ip();
    }
}