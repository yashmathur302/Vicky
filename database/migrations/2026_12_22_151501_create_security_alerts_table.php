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
        Schema::create('security_alerts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->text('email');
            $table->enum('alert_type', ['password_reset_request', 'password_reset_success', 'email_verification', 'verification_reminder', 'email_verified', 'account_banned', 'account_locked']);
            $table->text('description');
            $table->text('ip_address')->nullable();
            $table->text('device_info')->nullable();
            $table->enum('status', ['pending', 'in_review', 'resolved', 'dismissed'])->default('pending');
            $table->timestamps();

            $table->index(['user_id', 'alert_type', 'status', 'created_at'], 'idx_security_alerts_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_alerts');
    }
};
