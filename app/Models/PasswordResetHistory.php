<?php

namespace App\Models;

use App\Support\SmartLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PasswordResetHistory extends Model
{
    // 120 = 2 minute
    public const LINK_EXPIRY_SECONDS = 120;

    public const STATUS_PENDING    = 'pending';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_EXPIRED    = 'expired';
    public const STATUS_COMPLETED  = 'completed';

    protected $table = 'password_reset_histories';

    protected $fillable = [
        'user_id',
        'token_hash',
        'ip_address',
        'status',
        'created_at',
    ];

    protected $casts = [
        'ip_address' => 'encrypted',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function syncExpiredStatuses(bool $force = false): void
    {
        try {
            if (!$force && !Cache::add('sync_password_reset_expired', true, 30)) {
                return;
            }

            if ($force) {
                Cache::put('sync_password_reset_expired', true, 30);
            }

            // $cutoff = now()->subSeconds(self::LINK_EXPIRY_SECONDS);
            $linkExpiry = SecuritySetting::valueOf('frontend_reset_link_expiry', self::LINK_EXPIRY_SECONDS);
            $adminLinkExpiry = SecuritySetting::valueOf('admin_reset_link_expiry', 120);

            // Overdue pending records ko 'expired' mark karo (users and admins have their own expiry)
            self::where('status', self::STATUS_PENDING)
                ->where('created_at', '<=', now()->subSeconds($linkExpiry))
                ->whereDoesntHave('user', function ($query) {
                    $query->admins();
                })
                ->update(['status' => self::STATUS_EXPIRED]);

            self::where('status', self::STATUS_PENDING)
                ->where('created_at', '<=', now()->subSeconds($adminLinkExpiry))
                ->whereHas('user', function ($query) {
                    $query->admins();
                })
                ->update(['status' => self::STATUS_EXPIRED]);

            // Dead tokens removal, Admin ke links zyada der chal sakte hain
            $tokenLifetime = max($linkExpiry, $adminLinkExpiry);

            DB::table('password_reset_tokens')
                ->where('created_at', '<=', now()->subSeconds($tokenLifetime))
                ->delete();

        } catch (\Throwable $e) {
            SmartLog::throttledError('PasswordResetHistory Sync Failed: ' . $e->getMessage(), [], 60);
        }
    }
}