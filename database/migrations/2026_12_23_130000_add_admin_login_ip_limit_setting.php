<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('security_settings')->insert([
            'key' => 'admin_login_ip_per_minute',
            'value' => 10,
            'description' => 'Login attempts allowed per minute from one IP address (any username)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('security_settings');
    }

    public function down(): void
    {
        DB::table('security_settings')->where('key', 'admin_login_ip_per_minute')->delete();

        Cache::forget('security_settings');
    }
};
