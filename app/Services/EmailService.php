<?php

namespace App\Services;


use App\Mail\AdminPasswordResetMail;
use App\Mail\FrontendAccountLockedMail;
use App\Mail\FrontendPasswordResetMail;
use App\Mail\PasswordResetSuccessMail;
use App\Mail\UserBannedMail;
use App\Mail\VerifyUserEmail;
use App\Models\SecurityAlert;
use App\Models\User;
use App\Support\SecurityAlertLink;
use App\Support\SmartLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;


class EmailService
{
    public function sendVerificationEmail(User $user): bool
    {
        try {
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(1),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            Mail::to($user->email)->send(new VerifyUserEmail($user, $verificationUrl));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Verification Mail Failed to Send: ' . $e->getMessage(), [], 60);

            return false;
        }
    }

    public function sendBannedEmail(User $user): bool
    {
        try {
            Mail::to($user->email)->send(new UserBannedMail($user));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('User Banned Mail Failed: ' . $e->getMessage(), [], 60);

            return false;
        }
    }

    // public function sendAccountLockedEmail(User $user, int $lockSeconds): bool
    public function sendAccountLockedEmail(User $user, int $lockSeconds, ?string $resetUrl = null): bool
    {
        try {
              Mail::to($user->email)->send(new FrontendAccountLockedMail($user, $lockSeconds, $resetUrl));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Frontend Lockout Mail Failed: ' . $e->getMessage(), [], 60);

            return false;
        }
    }

    public function sendPasswordResetLink(User $user, string $resetUrl): bool
    {
        $reportUrl = SecurityAlertLink::forEmail($user, SecurityAlert::TYPE_PASSWORD_RESET_REQUEST);

        try {
            Mail::to($user->email)->send(
                new FrontendPasswordResetMail($user->name, normalize_email($user->email), $resetUrl, $reportUrl)
            );

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Password Reset Mail Failed: ' . $e->getMessage(), ['user_id' => $user->id], 60);

            return false;
        }
    }

    // $email is the address the admin typed, the reset link in the mail is built from it
    public function sendAdminPasswordResetLink(User $user, string $token, string $email): bool
    {
        try {
            Mail::to($email)->send(new AdminPasswordResetMail($token, $email, $user->name));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Admin Password Reset Mail Failed: ' . $e->getMessage(), ['user_id' => $user->id], 60);

            return false;
        }
    }

    public function sendPasswordResetSuccessEmail(User $user): bool
    {
        try {
            Mail::to($user->email)->send(new PasswordResetSuccessMail($user));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Password Reset Confirmation Mail Failed: ' . $e->getMessage(), ['user_id' => $user->id], 60);

            return false;
        }
    }
}