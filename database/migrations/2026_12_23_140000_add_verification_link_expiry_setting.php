<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('security_settings')->insert([
            'key' => 'verification_link_expiry',
            'value' => 60,
            'description' => 'Seconds an email verification link stays valid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('security_settings');
    }

    public function down(): void
    {
        DB::table('security_settings')->where('key', 'verification_link_expiry')->delete();

        Cache::forget('security_settings');
    }
};
