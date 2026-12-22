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
        Schema::table('post_comments', function (Blueprint $table) {
            $table->foreign(['parent_id'], 'fk_post_comments_parent_cascade')->references(['id'])->on('post_comments')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['post_id'], 'fk_post_comments_post')->references(['id'])->on('posts')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['user_id'], 'fk_post_comments_user_cascade')->references(['id'])->on('users')->onUpdate('restrict')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('post_comments', function (Blueprint $table) {
            $table->dropForeign('fk_post_comments_parent_cascade');
            $table->dropForeign('fk_post_comments_post');
            $table->dropForeign('fk_post_comments_user_cascade');
        });
    }
};
