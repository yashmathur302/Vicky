<?php

namespace App\Services\Frontend\Auth;

use App\Models\SecuritySetting;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\EmailService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginService
{
    public function __construct(
        private UserRepository $users,
        private EmailService $emailService,
    ) {
    }

    public function authenticate(string $loginId, string $password): User
    {
        $user = $this->users->findForLogin(trim($loginId));

        if (! $user) {
            throw ValidationException::withMessages(['login_id' => trans('auth.failed')]);
        }

        $this->banIfStillUnverified($user);

        if ($user->is_banned) {
            // $message = $user->email_verified_at
            $message = $user->admin_ban_decision === 'banned'
                ? 'Your account has been banned by the administration. You cannot access this platform.'
                : 'Your account has been suspended because your email address was not verified.';

            throw new HttpResponseException(response()->json(['message' => $message], 403));
        }

        $attemptKey = 'frontend-login-attempts|' . $user->id;
        $lockLevelKey = 'frontend-lock-level|' . $user->id;
        $hardLockKey = 'frontend-hard-lock|' . $user->id;

        $this->checkHardLock($hardLockKey);

        if (! Hash::check($password, $user->password)) {
            $this->handleFailedPassword($user, $attemptKey, $lockLevelKey, $hardLockKey);
        }

        RateLimiter::clear($attemptKey);
        Cache::forget($lockLevelKey);
        Cache::forget($hardLockKey);

        return $user;
    }

    // Seconds left on the login lock, 0 when the account isn't locked
    public function lockedSeconds(User $user): int
    {
        return $this->remainingLockSeconds('frontend-hard-lock|' . $user->id);
    }

    // Same limit the reminder service uses (config/verification.php)
    private function banIfStillUnverified(User $user): void
    {
        if ($user->email_verified_at || $user->is_banned) {
            return;
        }

        $noticeMins = config('verification.ban_after_minutes') - config('verification.reminder_after_minutes');

        if (! $user->verification_reminder_sent_at || $user->verification_reminder_sent_at->diffInMinutes(now()) < $noticeMins) {
            return;
        }

        $user->is_banned = 1;
        $this->users->save($user);

        $this->emailService->sendBannedEmail($user);
    }

    private function checkHardLock(string $hardLockKey): void
    {
        $secondsLeft = $this->remainingLockSeconds($hardLockKey);

        if ($secondsLeft > 0) {
            throw $this->lockedResponse($secondsLeft);
        }
    }

    private function remainingLockSeconds(string $hardLockKey): int
    {
        $unlockAt = Cache::get($hardLockKey);

        if (! is_numeric($unlockAt)) {
            return 0;
        }

        $remaining = (int) $unlockAt - now()->timestamp;

        if ($remaining <= 0) {
            Cache::forget($hardLockKey);

            return 0;
        }

        return $remaining;
    }

    private function handleFailedPassword(User $user, string $attemptKey, string $lockLevelKey, string $hardLockKey): void
    {
        $maxAttempts = SecuritySetting::valueOf('frontend_login_max_attempts', 5);

        RateLimiter::hit($attemptKey, SecuritySetting::valueOf('frontend_login_attempt_window', 600));
        $retriesLeft = RateLimiter::retriesLeft($attemptKey, $maxAttempts);

        if ($retriesLeft > 0) {
            throw ValidationException::withMessages([
                'login_id' => trans('auth.failed') . " You have {$retriesLeft} attempts left.",
            ]);
        }

        // Every new lock goes one level higher (max 5), and each level has its own lock time
        $level = min((int) Cache::get($lockLevelKey, 0) + 1, 5);
        $lockDuration = SecuritySetting::valueOf('frontend_lock_level_' . $level, 60 * $level);

        Cache::put($lockLevelKey, $level, SecuritySetting::valueOf('frontend_lock_level_memory', 1200));
        Cache::put($hardLockKey, now()->addSeconds($lockDuration)->timestamp, $lockDuration);
        RateLimiter::clear($attemptKey);

        $this->emailService->sendAccountLockedEmail($user, $lockDuration);

        throw $this->lockedResponse($lockDuration);
    }

    private function lockedResponse(int $seconds): HttpResponseException
    {
        return new HttpResponseException(
            response()->json([
                'message' => 'Too many login attempts.',
                'locked_seconds' => $seconds,
            ], 429)->header('Retry-After', $seconds)
        );
    }
}