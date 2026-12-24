<?php

namespace App\Services\Frontend\Auth;

use App\Models\PasswordResetHistory;
use App\Models\SecuritySetting;
use App\Repositories\PasswordResetHistoryRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Services\EmailService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class ResetPasswordService
{
    public const LINK_INVALID = 'invalid';
    public const WINDOW_EXPIRED = 'window_expired';

    public function __construct(
        private UserRepository $users,
        private PasswordResetRepository $passwordResets,
        private PasswordResetHistoryRepository $resetHistory,
        private EmailService $emailService,
    ) {
    }

    /*
     *Returns null when the link can be used, LINK_INVALID for a wrong, expired or no longer usable link,
     * or WINDOW_EXPIRED when the form wasn't submitted in time after the link was first opened.
     * Only opening the reset page ($startWindow) starts that window.
     */
    public function checkResetLink(string $email, string $token, bool $startWindow = false): ?string
    {
        $record = $this->passwordResets->find($email);

        if (! $record || ! Hash::check($token, $record->token)) {
            return self::LINK_INVALID;
        }

        // Account deleted or banned after the link was sent. The row is left alone,
        // the token table is shared with admin links and the cleanup removes it later.
        $user = $this->users->findUserByEmail($email);

        if (! $user || $user->is_banned) {
            return self::LINK_INVALID;
        }

        if (Carbon::parse($record->created_at)->addSeconds($this->linkExpiry())->isPast()) {
            $this->expireLink($email, $token);

            return self::LINK_INVALID;
        }

        $openedAt = Cache::get($this->clickWindowKey($email));

        if ($openedAt === null) {
            if ($startWindow) {
                Cache::put($this->clickWindowKey($email), now()->timestamp, $this->linkExpiry());
            }

            return null;
        }

        if (now()->timestamp - $openedAt > $this->clickWindow()) {
            $this->expireLink($email, $token);

            return self::WINDOW_EXPIRED;
        }

        return null;
    }

    public function isCurrentPassword(string $email, string $password): bool
    {
        $user = $this->users->findUserByEmail($email);

        return $user && Hash::check($password, $user->password);
    }

    // Returns false when the account is gone or banned by now, nothing is changed then
    public function resetPassword(string $email, string $token, string $password, bool $logoutAllDevices): bool
    {
        $user = $this->users->findUserByEmail($email);

        if (! $user || $user->is_banned) {
            return false;
        }

        $user->password = Hash::make($password);

        if ($logoutAllDevices) {
            $user->signOutEverywhere();
        }

        $this->users->save($user);
        $this->resetHistory->markCompleted($user->id, $token);
        $this->emailService->sendPasswordResetSuccessEmail($user);

        $this->passwordResets->delete($email);
        $this->forgetClickWindow($email);

        return true;
    }

    // Seconds the user has to submit the form after first opening the link
    public function clickWindow(): int
    {
        return SecuritySetting::valueOf('frontend_reset_click_window', 60);
    }

    public function forgetClickWindow(string $email): void
    {
        Cache::forget($this->clickWindowKey($email));
    }

    private function linkExpiry(): int
    {
        return SecuritySetting::valueOf('frontend_reset_link_expiry', PasswordResetHistory::LINK_EXPIRY_SECONDS);
    }

    private function expireLink(string $email, string $token): void
    {
        $this->passwordResets->delete($email);
        $this->forgetClickWindow($email);
        $this->resetHistory->markExpired($token);
    }

    private function clickWindowKey(string $email): string
    {
        return 'reset-click|' . $email;
    }
}