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
        Schema::create('group_members', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('group_id')->index('group_members_group_id_foreign');
            $table->unsignedBigInteger('user_id')->index('group_members_user_id_foreign');
            $table->enum('role', ['member', 'moderator', 'admin'])->default('member');
            $table->enum('status', ['pending', 'approved', 'blocked'])->default('approved');
            $table->timestamp('joined_at')->nullable()->useCurrent();

            $table->unique(['group_id', 'user_id'], 'unique_group_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_members');
    }
};
