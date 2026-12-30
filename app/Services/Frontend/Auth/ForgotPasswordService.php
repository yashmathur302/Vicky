<?php

namespace App\Services\Frontend\Auth;

use App\Repositories\PasswordResetHistoryRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Services\EmailService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ForgotPasswordService
{
    public function __construct(
        private UserRepository $users,
        private PasswordResetRepository $passwordResets,
        private PasswordResetHistoryRepository $resetHistory,
        private LoginService $loginService,
        private ResetPasswordService $resetPasswordService,
        private EmailService $emailService,
    ) {
    }

    // Sends nothing for unknown, admin or banned emails; the caller shows the same message either way
    public function sendResetLink(string $email, string $ipAddress): void
    {
        $user = $this->users->findUserByEmail($email);

        if (! $user || $user->is_banned) {
            return;
        }

        $lockedSeconds = $this->loginService->lockedSeconds($user);

        if ($lockedSeconds > 0) {
            throw new HttpResponseException(response()->json([
                'message' => 'Your account is locked due to multiple failed logins.',
                'locked_seconds' => $lockedSeconds,
            ], 429));
        }

        $token = Str::random(64);
        $this->passwordResets->save($email, Hash::make($token));

        // A new link gets a fresh window on the reset page
        $this->resetPasswordService->forgetClickWindow($email);

        $this->resetHistory->supersedePending($user->id);

        $resetUrl = route('frontend.password.reset.index', ['token' => $token, 'email' => $email]);

        if ($this->emailService->sendPasswordResetLink($user, $resetUrl)) {
            $this->resetHistory->recordRequest($user->id, $token, $ipAddress);
        }
    }
}