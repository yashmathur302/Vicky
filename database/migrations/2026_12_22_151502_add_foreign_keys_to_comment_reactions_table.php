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
        Schema::table('comment_reactions', function (Blueprint $table) {
            $table->foreign(['comment_id'], 'fk_comment_reactions_post_comment')->references(['id'])->on('post_comments')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['user_id'], 'fk_comment_reactions_user')->references(['id'])->on('users')->onUpdate('restrict')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comment_reactions', function (Blueprint $table) {
            $table->dropForeign('fk_comment_reactions_post_comment');
            $table->dropForeign('fk_comment_reactions_user');
        });
    }
};
