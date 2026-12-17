<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityAlert extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_RESOLVED  = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    public const TYPE_PASSWORD_RESET_REQUEST = 'password_reset_request';
    public const TYPE_PASSWORD_RESET_SUCCESS = 'password_reset_success';
    public const TYPE_EMAIL_VERIFICATION     = 'email_verification';
    public const TYPE_VERIFICATION_REMINDER  = 'verification_reminder';
    public const TYPE_EMAIL_VERIFIED         = 'email_verified';
    public const TYPE_ACCOUNT_BANNED         = 'account_banned';
    public const TYPE_ACCOUNT_LOCKED         = 'account_locked';

    public const ALLOWED_TYPES = [
        self::TYPE_PASSWORD_RESET_REQUEST,
        self::TYPE_PASSWORD_RESET_SUCCESS,
        self::TYPE_EMAIL_VERIFICATION,
        self::TYPE_VERIFICATION_REMINDER,
        self::TYPE_EMAIL_VERIFIED,
        self::TYPE_ACCOUNT_BANNED,
        self::TYPE_ACCOUNT_LOCKED,
    ];

    protected $table = 'security_alerts';

    protected $fillable = [
        'user_id',
        'email',
        'alert_type',
        'description',
        'ip_address',
        'device_info',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'email'      => 'encrypted',
            'ip_address' => 'encrypted',
            'device_info' => 'encrypted',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}