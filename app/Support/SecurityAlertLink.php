<?php

namespace App\Support;

use App\Models\SecurityAlert;
use App\Models\User;
use Illuminate\Support\Facades\URL;

class SecurityAlertLink
{
   public const EXPIRY_MINUTES = 1; // 1 minute

    public static function emailHash(User $user): string
    {
      return sha1(strtolower(trim((string) $user->email)));
    }

    public static function forEmail(User $user, string $alertType, ?int $expiryMinutes = null): ?string
    {
     if (! in_array($alertType, SecurityAlert::ALLOWED_TYPES, true)) {
         return null;
     }

       try {
            return URL::temporarySignedRoute(
                'account.report',
                now()->addMinutes($expiryMinutes ?? self::EXPIRY_MINUTES),
                [
                 'user' => $user->id,
                  'hash' => self::emailHash($user),
                 'type' => $alertType,
                ]
            );
        }
        catch (\Throwable $e) 
        {
                 SmartLog::throttledError('Security Alert URL Error: ' . $e->getMessage(), 
                [
                     'user_id' => $user->id,
                    'alert_type' => $alertType,
                ], 60);

            return null;
        }
    }

    public static function makeToken(int $userId, string $hash, string $alertType): string
    {
        return hash_hmac('sha256', "{$userId}|{$hash}|{$alertType}", (string) config('app.key'));
    }

    public static function verifyToken(string $token, int $userId, string $hash, string $alertType): bool
    {
        return hash_equals(self::makeToken($userId, $hash, $alertType), $token);
    }

    public static function meta(string $alertType): array
    {
        return match ($alertType) {
            SecurityAlert::TYPE_PASSWORD_RESET_REQUEST => 
            [
                'heading'=> 'Report Unauthorized Password Reset',
                'description' => 'Let us know if you did not request a password reset. Active reset links will be cancelled immediately.',
            ],

            SecurityAlert::TYPE_PASSWORD_RESET_SUCCESS => [
                'heading'=> 'Report Unauthorized Password Change',
                'description' =>'If you did not change your password, report it now so we can sign out active sessions and review your account.',
            ],

            SecurityAlert::TYPE_EMAIL_VERIFICATION => [
                'heading'=> 'Report Unauthorized Registration',
                'description' => 'Report if someone used your email address to sign up without your permission.',
            ],

            SecurityAlert::TYPE_VERIFICATION_REMINDER => [  
                'heading'  => 'Report Unauthorized Account Activity',
                'description' => 'If you did not create this account, let us know so our team can inspect and remove it.',
            ],

            SecurityAlert::TYPE_EMAIL_VERIFIED => [
                'heading' => 'Report Unauthorized Email Verification',
                'description' => 'If you did not verify this email, report this activity so our security team can look into it.',
            ],

            SecurityAlert::TYPE_ACCOUNT_BANNED => [
                'heading' => 'Appeal Account Suspension',
                'description' => 'If you think your account was suspended by mistake or due to unauthorized access, share the details below.',
            ],

            SecurityAlert::TYPE_ACCOUNT_LOCKED => [
                'heading'=> 'Report Unauthorized Login Attempts',
                'description' => 'If you did not try to sign in and your account got locked, report it here for our security team.',
            ],

            default => [
                'heading' => 'Report Suspicious Activity',
                'description' => 'Share the details below so our security team can review your account.',
            ],

        };
    }
}