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
        Schema::create('blogs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('blogs_user_id_foreign');
            $table->string('name');
            $table->string('slug')->unique();
            $table->longText('content');
            $table->string('video_url')->nullable();
            $table->string('image_url')->nullable();
            $table->string('cover_image')->nullable();
            $table->integer('like_counts')->default(0);
            $table->integer('comment_counts')->default(0);
            $table->integer('share_counts')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blogs');
    }
};
