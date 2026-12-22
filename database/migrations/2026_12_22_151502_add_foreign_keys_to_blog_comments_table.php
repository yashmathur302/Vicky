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
        Schema::table('blog_comments', function (Blueprint $table) {
            $table->foreign(['blog_id'])->references(['id'])->on('blogs')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['parent_id'])->references(['id'])->on('blog_comments')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['user_id'])->references(['id'])->on('users')->onUpdate('restrict')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blog_comments', function (Blueprint $table) {
            $table->dropForeign('blog_comments_blog_id_foreign');
            $table->dropForeign('blog_comments_parent_id_foreign');
            $table->dropForeign('blog_comments_user_id_foreign');
        });
    }
};
