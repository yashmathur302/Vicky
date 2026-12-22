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
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('notifications_user_id_foreign');
            $table->unsignedBigInteger('actor_id')->index('notifications_actor_id_foreign');
            $table->enum('notification_type', ['like', 'comment', 'reply', 'mention', 'share', 'event_invite', 'group_invite', 'follow']);
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['entity_type', 'entity_id'], 'notifications_entity_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
