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
        Schema::create('post_share', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('post_id')->index('post_share_post_id_foreign');
            $table->unsignedBigInteger('user_id')->index('post_share_user_id_foreign');
            $table->unsignedBigInteger('shared_to_user_id')->nullable()->index('post_share_shared_to_user_id_foreign');
            $table->unsignedBigInteger('shared_to_page_id')->nullable()->index('post_share_shared_to_page_id_foreign');
            $table->unsignedBigInteger('shared_to_group_id')->nullable()->index('post_share_shared_to_group_id_foreign');
            $table->unsignedBigInteger('shared_to_event_id')->nullable()->index('shared_to_event_id');
            $table->text('caption')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_share');
    }
};
