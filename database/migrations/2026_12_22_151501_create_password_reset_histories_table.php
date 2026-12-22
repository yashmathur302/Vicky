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
        Schema::create('password_reset_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('token_hash', 64)->nullable()->index('idx_prh_token_hash');
            $table->text('ip_address');
            $table->enum('status', ['pending', 'completed', 'superseded', 'expired'])->default('pending');
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_prh_status_created');
            $table->index(['user_id', 'status'], 'idx_prh_user_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('password_reset_histories');
    }
};
