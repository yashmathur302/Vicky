<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('security_settings')->insert([
            [
                'key' => 'frontend_reset_link_expiry',
                'value' => 120,
                'description' => 'Seconds a frontend password reset link stays valid',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'frontend_reset_click_window',
                'value' => 60,
                'description' => 'Seconds allowed to submit the new password after opening the frontend reset link',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Cache::forget('security_settings');
    }

    public function down(): void
    {
        DB::table('security_settings')->whereIn('key', ['frontend_reset_link_expiry', 'frontend_reset_click_window'])->delete();

        Cache::forget('security_settings');
    }
};