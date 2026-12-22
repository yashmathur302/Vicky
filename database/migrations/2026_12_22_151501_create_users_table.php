<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->text('email');
            $table->string('email_hash', 64)->nullable()->unique();
            $table->text('username');
            $table->string('username_hash', 64)->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('verification_reminder_sent_at')->nullable();
            $table->enum('account_status', ['active', 'inactive'])->default('active');
            $table->boolean('is_banned')->default(false);
            $table->string('password');
            $table->enum('user_role', ['user', 'admin'])->nullable();
            $table->text('session')->nullable();
            $table->rememberToken();
            $table->text('browser')->nullable();
            $table->text('ip_address')->nullable();
            $table->text('operating_system')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
