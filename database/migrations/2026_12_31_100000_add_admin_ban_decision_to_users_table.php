<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Last ban decision by an admin; null = admin never changed it
            $table->enum('admin_ban_decision', ['banned', 'unbanned'])->nullable()->after('is_banned');
        });

        // Old bans: verified users were banned by an admin. Deleted ones can't be told apart, so treat them as admin bans.
        DB::table('users')->where('is_banned', 1)
            ->where(fn ($q) => $q->whereNotNull('email_verified_at')->orWhereNotNull('deleted_at'))
            ->update(['admin_ban_decision' => 'banned']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('admin_ban_decision');
        });
    }
};