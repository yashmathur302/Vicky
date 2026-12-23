<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('label', 100);
            $table->boolean('is_admin')->default(false); // can log in to the admin panel
            $table->timestamps();
        });

        $now = now();
        DB::table('roles')->insert([
            ['name' => 'user', 'label' => 'User', 'is_admin' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'admin', 'label' => 'Admin', 'is_admin' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // user_role keeps the role name, so existing queries keep working; the foreign key
        // only allows names that exist in roles
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_role', 50)->nullable()->change();
            $table->foreign('user_role')->references('name')->on('roles')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['user_role']);
            $table->enum('user_role', ['user', 'admin'])->nullable()->change();
        });

        Schema::dropIfExists('roles');
    }
};
