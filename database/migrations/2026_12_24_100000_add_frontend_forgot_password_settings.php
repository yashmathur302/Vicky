<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $keys = [
        'frontend_forgot_email_max_attempts',
        'frontend_forgot_ip_max_attempts',
        'frontend_forgot_attempt_window',
        'frontend_forgot_lock_time',
    ];

    public function up(): void
    {
        $now = now();
        $settings = [
            ['frontend_forgot_email_max_attempts', 3, 'Frontend forgot password requests allowed per email before it is locked'],
            ['frontend_forgot_ip_max_attempts', 5, 'Frontend forgot password requests allowed per IP address before it is locked'],
            ['frontend_forgot_attempt_window', 300, 'Seconds in which frontend forgot password requests are counted'],
            ['frontend_forgot_lock_time', 300, 'Seconds an email or IP stays locked on the frontend forgot password page'],
        ];

        DB::table('security_settings')->insert(array_map(fn ($row) => [
            'key' => $row[0],
            'value' => $row[1],
            'description' => $row[2],
            'created_at' => $now,
            'updated_at' => $now,
        ], $settings));

        Cache::forget('security_settings');
    }

    public function down(): void
    {
        DB::table('security_settings')->whereIn('key', $this->keys)->delete();

        Cache::forget('security_settings');
    }
};