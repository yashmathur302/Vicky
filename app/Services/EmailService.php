<?php

namespace App\Services;

use App\Mail\VerifyUserEmail;
use App\Models\User;
use App\Support\SmartLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use App\Mail\FrontendAccountLockedMail;
use App\Mail\UserBannedMail;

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

    public function sendAccountLockedEmail(User $user, int $lockSeconds): bool
    {
        try {
            Mail::to($user->email)->send(new FrontendAccountLockedMail($user, $lockSeconds));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Frontend Lockout Mail Failed: ' . $e->getMessage(), [], 60);

            return false;
        }
    }
}