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
        Schema::create('post_likes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('likes_user_id_foreign');
            $table->unsignedBigInteger('post_id')->index('likes_post_id_foreign');
            $table->enum('likes_type', ['like', 'love', 'haha', 'wow', 'sad', 'angry'])->default('like');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['user_id', 'post_id'], 'unique_user_post_like');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_likes');
    }
};
