<?php

namespace App\Support;

use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\URL;

class ReportLink
{
    public const LINK_EXPIRY_MINUTES = 1;

    public static function emailHash(User $user): string
    {
        return sha1(strtolower(trim((string) $user->email)));
    }

    // Signed GET URL banata hai jisme source aur context tamper-proof hote hain.
    public static function forEmail(User $user, string $context, ?int $expiryMinutes = null): ?string
    {
        if (!in_array($context, Report::ALLOWED_EMAIL_CONTEXTS, true)) {
            return null;
        }

        try {
            return URL::temporarySignedRoute(
                'account.report',
                now()->addMinutes($expiryMinutes ?? self::LINK_EXPIRY_MINUTES),
                [
                    'user'    => $user->id,
                    'hash'    => self::emailHash($user),
                    'source'  => Report::SOURCE_EMAIL,
                    'context' => $context,
                ]
            );
        } catch (\Throwable $e) {
            SmartLog::throttledError('Report URL Generation Error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'context' => $context,
            ], 60);

            return null;
        }
    }

     
    public static function makeSubmissionToken(int $userId, string $hash, string $source, string $context): string
    {
        $payload = implode('|', [$userId, $hash, $source, $context]);

        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    public static function verifySubmissionToken(
        string $token,
        int $userId,
        string $hash,
        string $source,
        string $context
    ): bool {
        $expected = self::makeSubmissionToken($userId, $hash, $source, $context);

        return hash_equals($expected, $token);
    }

    public static function contextMeta(?string $context): array
    {
        return match ($context) {
            Report::CONTEXT_PASSWORD_RESET_REQUEST => [
                'label' => 'Password Reset Request',
                'heading'=> 'Report Unauthorized Password Reset',
                'description'=> 'Let us know if you did not request a password reset. Submitting this report will invalidate active reset links.',
            ],
            Report::CONTEXT_PASSWORD_RESET_SUCCESS => [
                'label' => 'Password Changed Alert',
                'heading' => 'Report Unauthorized Password Change',
                'description'=> 'If you did not change your password, report it immediately. We will terminate active sessions and alert our security team.',
            ],
            Report::CONTEXT_EMAIL_VERIFICATION => [
                'label'=> 'Email Verification',
                'heading' =>'Report Unauthorized Registration',
                'description' => 'Report if someone used your email address to create an account without your permission.',
            ],
            Report::CONTEXT_VERIFICATION_REMINDER => [
                'label'=> 'Verification Reminder',
                'heading'=> 'Report Unauthorized Account Activity',
                'description'=> 'If you did not sign up for this account, submit this report so our team can review and remove it.',
            ],
            Report::CONTEXT_EMAIL_VERIFIED => [
                'label' => 'Email Verified Confirmation',
                'heading' => 'Report Unauthorized Email Verification',
                'description'=> 'If you did not verify this email address, report this activity so we can investigate immediately.',
            ],
            Report::CONTEXT_ACCOUNT_BANNED => [
                'label' => 'Account Suspension Appeal',
                'heading' => 'Appeal Account Suspension',
                'description' => 'If you believe your account was suspended by mistake or due to unauthorized activity, share the details below for review.',
            ],
            Report::CONTEXT_ACCOUNT_LOCKED => [
                'label' => 'Account Lock Appeal',
                'heading' => 'Appeal Account Lock',
                'description' => 'If you believe your account was locked by mistake or due to unauthorized activity, share the details below for review.',
            ],
            default => [
                'label'=> 'Security Report',
                'heading'=> 'Report Unauthorized Activity',
                'description'=>'Please describe the suspicious activity so our security team can inspect your account.',
            ],
        };
    }
}