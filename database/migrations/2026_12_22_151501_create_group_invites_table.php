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
        Schema::create('group_invites', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('group_id')->index('group_invites_group_id_foreign');
            $table->unsignedBigInteger('inviter_id')->index('group_invites_inviter_id_foreign');
            $table->unsignedBigInteger('invitee_id')->index('group_invites_invitee_id_foreign');
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['group_id', 'invitee_id'], 'unique_group_invite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_invites');
    }
};
