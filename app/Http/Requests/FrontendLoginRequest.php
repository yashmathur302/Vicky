<?php

namespace App\Http\Requests;

use App\Mail\FrontendAccountLockedMail;
use App\Mail\UserBannedMail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class FrontendLoginRequest extends FormRequest
{
         private const MAX_ATTEMPTS = 5;
        private const ATTEMPT_WINDOW_TIME = 600;// 10 minutes
         private const LOCK_LEVEL_TIME = 1200; // 20 minutes
        private const UNVERIFIED_BAN_TIME = 2;
        // private const REPORT_LINK_TIME = 2;
        
        private const LOCK_DURATIONS = [
         1=> 60, 2 => 120, 3 => 180, 4 => 240, 5 => 300,
        ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
         'login_id'=> ['required', 'string'],
        'password'=> ['required', 'string'],
        ];
    }

    public function authenticate(): User
    {
        $user = $this->findUser();
        if (! $user) {
         throw ValidationException::withMessages([
                      'login_id' => trans('auth.failed'),
         ]);
        }

         $this->enforceUnverifiedAutoBan($user);
        if ($user->is_banned) {
         throw new HttpResponseException(
             response()->json([
                 'message' => 'Your account has been banned by the administration. You cannot access this platform.',
             ], 403)
         );
        }
         $attemptKey = 'frontend-login-attempts|' . $user->id;
         $lockLevelKey = 'frontend-lock-level|' . $user->id;
          $hardLockKey = 'frontend-hard-lock|' . $user->id;
        $this->checkHardLock($hardLockKey);

        if (! Hash::check($this->password, $user->password)) {
            $this->handleFailedPassword($user, $attemptKey, $lockLevelKey, $hardLockKey);
        }
        RateLimiter::clear($attemptKey);
        Cache::forget($lockLevelKey);
        Cache::forget($hardLockKey);
        return $user;
    }

    private function findUser(): ?User
    {
        $loginId = trim((string) $this->input('login_id', ''));
        if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
            return User::where('email_hash', blind_hash(strtolower($loginId)))
            ->where('user_role', 'user')
            ->first();
        }

         return User::where('username', $loginId)
        ->where('user_role', 'user')
        ->first();
    }

    private function enforceUnverifiedAutoBan(User $user): void
    {
        if ($user->email_verified_at || $user->is_banned != 0) {
            return;
        }
        if ($user->created_at->diffInMinutes(now()) < self::UNVERIFIED_BAN_TIME) {
            return;
        }
        $user->is_banned = 1;
        $user->save();
        try {
            Mail::to($user->email)->send(new UserBannedMail($user));
        } catch (\Throwable $e) {
            Log::error('User Banned Mail Failed: ' . $e->getMessage());
        }
    }

    private function checkHardLock(string $hardLockKey): void
    {
        $secondsRemaining = $this->remainingLockSeconds($hardLockKey);
        if ($secondsRemaining > 0) {
         throw new HttpResponseException(
                response()->json([
                    'message' => 'Too many login attempts.',
                    'locked_seconds' => $secondsRemaining,
                ], 429)->header('Retry-After', $secondsRemaining)
         );
        }
    }

    private function remainingLockSeconds(string $lockKey): int
    {
        $unlockAt = Cache::get($lockKey);
        if (! is_numeric($unlockAt)) { return 0; }
        $remaining = (int) $unlockAt - now()->timestamp;
        if ($remaining <= 0) {
            Cache::forget($lockKey);
            return 0;
        }
        return $remaining;
    }

    private function handleFailedPassword(
        User $user,
         string $attemptKey,
        string $lockLevelKey,
        string $hardLockKey
    ): void {
        RateLimiter::hit($attemptKey, self::ATTEMPT_WINDOW_TIME);
        $retriesLeft = RateLimiter::retriesLeft($attemptKey, self::MAX_ATTEMPTS);
        if ($retriesLeft <= 0) {
            $currentLevel = (int) Cache::get($lockLevelKey, 0);
            $newLevel = min($currentLevel + 1, count(self::LOCK_DURATIONS));
            Cache::put($lockLevelKey, $newLevel, self::LOCK_LEVEL_TIME);
            $lockDuration = self::LOCK_DURATIONS[$newLevel];
            Cache::put($hardLockKey, now()->addSeconds($lockDuration)->timestamp, $lockDuration);
            $this->sendLockoutAlert($user, $lockDuration);
            RateLimiter::clear($attemptKey);
            throw new HttpResponseException(
                response()->json([ 'message' => 'Too many login attempts.',
                    'locked_seconds' => $lockDuration,
                ], 429)->header('Retry-After', $lockDuration)
            );
        }
        throw ValidationException::withMessages([
            'login_id' => trans('auth.failed') . " You have {$retriesLeft} attempts left.",
        ]);
    }

    private function sendLockoutAlert(User $user, int $lockDuration): void
    {
        try {
            Mail::to($user->email)->send(new FrontendAccountLockedMail($user, $lockDuration));
        } catch (\Throwable $e) {
            Log::error('Frontend Lockout Mail Failed: ' . $e->getMessage());
        }
    }

    // private function sendLockoutAlert(User $user, int $lockDuration): void
    // {
    //     $resetUrl = null;
    //     $reportUrl = null;
    //     try {
    //         $reportUrl = URL::temporarySignedRoute(
    //             'account.report',
    //             now()->addMinutes(self::REPORT_LINK_TIME),
    //             [
    //                 'user' => $user->id,
    //                 'hash' => sha1($user->email),
    //             ]
    //         );
    //     } catch (\Throwable $routeError) {
    //         Log::error('Lock Report URL Generation Error: ' . $routeError->getMessage());
    //     }

    //     try {
    //         Mail::to($user->email)->send(
    //             new FrontendAccountLockedMail($user, $lockDuration, $resetUrl, $reportUrl)
    //         );
    //     } catch (\Throwable $e) {
    //         Log::error('Frontend Lockout Mail Failed: ' . $e->getMessage());
    //     }
    // }
}