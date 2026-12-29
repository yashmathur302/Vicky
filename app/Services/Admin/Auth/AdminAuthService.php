<?php

namespace App\Services\Admin\Auth;

use App\Mail\AdminPasswordResetMail;
use App\Mail\FrontendAccountLockedMail;
use App\Mail\PasswordResetSuccessMail;
use App\Models\SecuritySetting;
use App\Models\User;
use App\Repositories\PasswordResetHistoryRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Support\SmartLog;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\EmailService;

class AdminAuthService
{
    public function __construct(
        private UserRepository $users,
        private EmailService $emailService,
        private PasswordResetRepository $passwordResets,
        private PasswordResetHistoryRepository $resetHistory,
    ) {
    }

    /* ---------- Login ---------- */

    public function login(string $loginId, string $password, bool $remember): void
    {
        $user = $this->users->findAdminByLogin($loginId);

        // Unknown login or not an admin: no attempts are tracked
        if (! $user) {
            throw ValidationException::withMessages([
                'login_id' => 'Invalid credentials or unauthorized access.',
            ]);
        }

        $this->ensureNotLocked($user);

        if (! Hash::check($password, $user->password)) {
            $this->recordFailedAttempt($user);
        }

        // Checked after the password, so a wrong guess can't find out the account is banned
        if ($user->is_banned) {
            throw ValidationException::withMessages([
                'login_id' => 'Your account has been banned. Please contact administration.',
            ]);
        }

        Auth::guard('admin')->login($user, $remember);
        $this->clearLockout($user);
    }

    private function ensureNotLocked(User $user): void
    {
        $hardLockKey = 'hard-lock|' . $user->id;

        if (! Cache::has($hardLockKey)) {
            return;
        }

        $secondsRemaining = Cache::get($hardLockKey) - now()->timestamp;

        if ($secondsRemaining > 0) {
            $this->throwLocked($secondsRemaining);
        }

        Cache::forget($hardLockKey);
    }

    // Always throws: either "attempts left" or a new lock
    private function recordFailedAttempt(User $user): void
    {
        $attemptKey = 'login-attempts|' . $user->id;
        $maxAttempts = SecuritySetting::valueOf('admin_login_max_attempts', 5);

        RateLimiter::hit($attemptKey, SecuritySetting::valueOf('admin_login_attempt_window', 600));
        $retriesLeft = RateLimiter::retriesLeft($attemptKey, $maxAttempts);

        if ($retriesLeft > 0) {
            throw ValidationException::withMessages([
                'login_id' => trans('auth.failed') . " You have {$retriesLeft} attempts left.",
            ]);
        }

        // Every new lock goes one level higher (max 5), and each level locks for longer
        $lockLevelKey = 'lock-level|' . $user->id;
        $level = min(Cache::get($lockLevelKey, 0) + 1, 5);
        Cache::put($lockLevelKey, $level, SecuritySetting::valueOf('admin_lock_level_memory', 1200));

        $lockDuration = SecuritySetting::valueOf('admin_lock_level_' . $level, 60 * $level);
        Cache::put('hard-lock|' . $user->id, now()->addSeconds($lockDuration)->timestamp, $lockDuration);

        try {
            // Admins get no "report" link in the lock email
            Mail::to($user->email)->send(new FrontendAccountLockedMail($user, $lockDuration, route('admin.forgot.password.index'), null));
        } catch (\Exception $e) {
            SmartLog::throttledError('Admin Lockout Mail Failed to send: ' . $e->getMessage(), ['user_id' => $user->id], 60);
        }

        $this->emailService->sendAccountLockedEmail($user, $lockDuration, route('admin.forgot.password.index'));
        // try {
        //     // Admins get no "report" link in the lock email
        //     Mail::to($user->email)->send(new FrontendAccountLockedMail($user, $lockDuration, route('admin.forgot.password.index'), null));
        // } catch (\Exception $e) {
        //     Log::error('Admin Lockout Mail Failed to send: ' . $e->getMessage(), ['user_id' => $user->id]);
        // }

        // Fresh attempts once the lock ends
        RateLimiter::clear($attemptKey);

        $this->throwLocked($lockDuration);
    }

    private function throwLocked(int $seconds): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Too many login attempts.',
            'locked_seconds' => $seconds,
        ], 429));
    }

    private function clearLockout(User $user): void
    {
        RateLimiter::clear('login-attempts|' . $user->id);
        Cache::forget('lock-level|' . $user->id);
        Cache::forget('hard-lock|' . $user->id);
    }

    /* ---------- Forgot / reset password ---------- */

    public function sendResetLink(string $email, string $ipAddress): void
    {
        $user = $this->users->findAdminByEmail($email);

        // Unknown emails get the same response, so nobody can check which admin emails exist
        if (! $user) {
            return;
        }

        $token = Str::random(64);
        $this->passwordResets->save($email, Hash::make($token));

        // A new link gets a fresh window on the reset page
        Cache::forget($this->resetOpenedKey($email));

        // Older unused links are replaced by this one
        $this->resetHistory->supersedePending($user->id);

        if ($this->emailService->sendAdminPasswordResetLink($user, $token, $email)) {
            $this->resetHistory->recordRequest($user->id, $token, $ipAddress);
        }
        // try {
        //     Mail::to($email)->send(new AdminPasswordResetMail($token, $email, $user->name));
        // } catch (\Throwable $e) {
        //     SmartLog::throttledError('Mail Sending Failed: ' . $e->getMessage(), [], 60);
        // }
    }

    /*
     * Returns null when the link can be used, 'invalid' for a wrong or expired token,
     * or 'timeout' when too long has passed since the link was first opened.
     * Opening the reset page starts that timer; submitting the form only checks it.
     */
    public function checkResetLink(string $email, string $token, bool $startTimer): ?string
    {
        $record = $this->passwordResets->find($email);
        $linkExpiry = SecuritySetting::valueOf('admin_reset_link_expiry', 120);

        if (! $record || ! Hash::check($token, $record->token)) {
            return 'invalid';
        }

        if (now()->subSeconds($linkExpiry)->greaterThan($record->created_at)) {
            $this->resetHistory->markExpired($token);

            return 'invalid';
        }

        $openedAtKey = $this->resetOpenedKey($email);

        if (! Cache::has($openedAtKey)) {
            if ($startTimer) {
                Cache::put($openedAtKey, now()->timestamp, $linkExpiry);
            }

            return null;
        }

        $secondsSinceOpened = now()->timestamp - Cache::get($openedAtKey);

        if ($secondsSinceOpened > SecuritySetting::valueOf('admin_reset_click_window', 60)) {
            $this->passwordResets->delete($email);
            Cache::forget($openedAtKey);
            $this->resetHistory->markExpired($token);

            return 'timeout';
        }

        return null;
    }

    // Returns false when the new password is the same as the current one
    public function resetPassword(string $email, string $token, string $password, bool $logoutAllDevices): bool
    {
        $user = $this->users->findAdminByEmail($email);

        if ($user) {
            if (Hash::check($password, $user->password)) {
                return false;
            }

            $user->password = Hash::make($password);

            if ($logoutAllDevices) {
                $user->signOutEverywhere();
            }

            $user->save();
            $this->resetHistory->markCompleted($user->id, $token);

            $this->emailService->sendPasswordResetSuccessEmail($user);
            // try {
            //     Mail::to($user->email)->send(new PasswordResetSuccessMail($user));
            // } catch (\Throwable $e) {
            //     SmartLog::throttledError('Admin Password Reset Confirmation Mail Failed: ' . $e->getMessage(), [], 60);
            // }

            $this->clearLockout($user);
        }

        $this->passwordResets->delete($email);
        Cache::forget($this->resetOpenedKey($email));

        return true;
    }

    private function resetOpenedKey(string $email): string
    {
        return 'admin-reset-click|' . normalize_email($email);
    }
}
