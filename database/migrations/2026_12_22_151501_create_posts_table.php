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
        Schema::create('posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('posts_user_id_foreign');
            $table->unsignedBigInteger('group_id')->nullable()->index('posts_group_id_foreign');
            $table->unsignedBigInteger('page_id')->nullable();
            $table->unsignedBigInteger('event_id')->nullable();
            $table->unsignedBigInteger('tagged_user_id')->nullable();
            $table->enum('post_type', ['text', 'image', 'video', 'document'])->default('text');
            $table->text('caption')->nullable();
            $table->enum('privacy', ['public', 'friends', 'private'])->default('public');
            $table->string('feeling', 50)->nullable();
            $table->string('link')->nullable();
            $table->string('location_name')->nullable();
            $table->integer('likes_count')->default(0);
            $table->integer('comments_count')->default(0);
            $table->integer('share_count')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
