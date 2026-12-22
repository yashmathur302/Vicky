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
        Schema::create('blog_likes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('blog_id')->index('blog_likes_blog_id_foreign');
            $table->unsignedBigInteger('user_id')->index('blog_likes_user_id_foreign');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['blog_id', 'user_id'], 'unique_blog_user_like');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blog_likes');
    }
};
