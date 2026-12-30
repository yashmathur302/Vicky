<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $settings = [
        ['frontend_login_max_attempts', 5, 'Frontend wrong password attempts allowed before the account is locked'],
        ['frontend_login_attempt_window', 600, 'Seconds in which frontend wrong password attempts are counted'],
        ['frontend_lock_level_1', 60, 'Frontend lock duration in seconds after the 1st lockout'],
        ['frontend_lock_level_2', 120, 'Frontend lock duration in seconds after the 2nd lockout'],
        ['frontend_lock_level_3', 180, 'Frontend lock duration in seconds after the 3rd lockout'],
        ['frontend_lock_level_4', 240, 'Frontend lock duration in seconds after the 4th lockout'],
        ['frontend_lock_level_5', 300, 'Frontend lock duration in seconds after the 5th and later lockouts'],
        ['frontend_lock_level_memory', 1200, 'Seconds the frontend lock level is remembered before it resets'],
        ['frontend_login_ip_per_minute', 10, 'Frontend login attempts allowed per minute from one IP address (any username)'],
        ['frontend_register_ip_per_minute', 10, 'Frontend registrations allowed per minute from one IP address'],
        ['frontend_reset_ip_per_minute', 10, 'Frontend reset password submits allowed per minute from one IP address'],
        ['frontend_feed_per_minute', 60, 'Feed page loads allowed per minute for one user'],
        ['frontend_resend_verification_cooldown', 60, 'Seconds a user waits before requesting another verification email'],
    ];

    public function up(): void
    {
        $now = now();

        // insertOrIgnore keeps the value of a setting that was already added by hand
        DB::table('security_settings')->insertOrIgnore(array_map(fn ($row) => [
            'key' => $row[0],
            'value' => $row[1],
            'description' => $row[2],
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->settings));

        Cache::forget('security_settings');
    }

    public function down(): void
    {
        DB::table('security_settings')->whereIn('key', array_column($this->settings, 0))->delete();

        Cache::forget('security_settings');
    }
};
