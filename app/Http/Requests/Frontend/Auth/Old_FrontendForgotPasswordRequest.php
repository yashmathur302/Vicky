<?php

namespace App\Http\Requests\Frontend\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Exceptions\HttpResponseException;



class FrontendForgotPasswordRequest extends FormRequest
{
  private const MAX_EMAIL_ATTEMPTS = 3;
   private const MAX_IP_ATTEMPTS = 5;
  private const ATTEMPT_WINDOW_TIME = 300;
  private const LOCKOUT_TIME = 300;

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

    // limit  Checking    
    public function checkRateLimit(): void
    {
         $emailRemaining = $this->remainingLockSeconds($this->emailLockKey());
        $ipRemaining = $this->remainingLockSeconds($this->ipLockKey());

        if ($emailRemaining > 0 || $ipRemaining > 0) {
            $seconds = max($emailRemaining, $ipRemaining);
            throw new HttpResponseException(
            response()->json([ 'message' => 'Too many requests.',
                'locked_seconds' => $seconds,
             ], 429)->header('Retry-After', $seconds)
            );
        }
    }

    // recording attemptss
    public function recordAttempt(): void
    {
        $emailKey = $this->emailKey();
         $emailAttempts = RateLimiter::hit($emailKey, self::ATTEMPT_WINDOW_TIME);

        if ($emailAttempts >= self::MAX_EMAIL_ATTEMPTS) {
             $this->applyLock($this->emailLockKey());
            RateLimiter::clear($emailKey);
        }
        
     $ipKey = $this->ipKey();
     $ipAttempts = RateLimiter::hit($ipKey, self::ATTEMPT_WINDOW_TIME);

      if ($ipAttempts >= self::MAX_IP_ATTEMPTS) {
            $this->applyLock($this->ipLockKey());
           RateLimiter::clear($ipKey);
       }
    }


    // applying lock
    protected function applyLock(string $lockKey): void
    {
    Cache::put( $lockKey,
        now()->addSeconds(self::LOCKOUT_TIME)->timestamp,
        self::LOCKOUT_TIME
    );
    }

    protected function remainingLockSeconds(string $lockKey): int
    {
    $unlockAt = Cache::get($lockKey);
    if (! $unlockAt) {
        return 0;
    }
     $remaining = $unlockAt - now()->timestamp;
 
    if ($remaining <= 0) {
        Cache::forget($lockKey);
        return 0;
    }
    return $remaining;
    }

  protected function emailKey(): string
  {
   return 'frontend-forgot-email|' . Str::lower(trim((string) $this->input('email', '')));
   } 

 protected function ipKey(): string
 {
  return 'frontend-forgot-ip|' . $this->ip();
 }

 protected function emailLockKey(): string
 {
   return 'frontend-forgot-email-lock|' . Str::lower(trim((string) $this->input('email', '')));
 }

 protected function ipLockKey(): string
 {
   return 'frontend-forgot-ip-lock|' . $this->ip();
 }
    
}



