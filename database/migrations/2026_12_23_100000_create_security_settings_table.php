<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->unsignedInteger('value');
            $table->string('description');
            $table->timestamps();
        });

        // Starting values match what admin auth uses today; they will be editable from the admin panel.
        $now = now();
        $settings = [
            ['admin_login_max_attempts', 5, 'Wrong password attempts allowed before the account is locked'],
            ['admin_login_attempt_window', 600, 'Seconds in which wrong attempts are counted'],
            ['admin_lock_level_1', 60, 'Lock duration in seconds after the 1st lockout'],
            ['admin_lock_level_2', 120, 'Lock duration in seconds after the 2nd lockout'],
            ['admin_lock_level_3', 180, 'Lock duration in seconds after the 3rd lockout'],
            ['admin_lock_level_4', 240, 'Lock duration in seconds after the 4th lockout'],
            ['admin_lock_level_5', 300, 'Lock duration in seconds after the 5th and later lockouts'],
            ['admin_lock_level_memory', 1200, 'Seconds the lock level is remembered before it resets'],
            ['admin_reset_link_expiry', 120, 'Seconds a password reset link stays valid'],
            ['admin_reset_click_window', 60, 'Seconds allowed to submit the new password after opening the link'],
            ['admin_forgot_email_max_attempts', 3, 'Forgot password requests allowed per email'],
            ['admin_forgot_ip_max_attempts', 5, 'Forgot password requests allowed per IP address'],
            ['admin_forgot_decay', 60, 'Seconds before forgot password attempts are cleared'],
        ];

        DB::table('security_settings')->insert(array_map(fn ($row) => [
            'key' => $row[0],
            'value' => $row[1],
            'description' => $row[2],
            'created_at' => $now,
            'updated_at' => $now,
        ], $settings));
    }

    public function down(): void
    {
        Schema::dropIfExists('security_settings');
    }
};
