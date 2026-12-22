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
        Schema::create('blog_shares', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('blog_id')->index('blog_shares_blog_id_foreign');
            $table->unsignedBigInteger('user_id')->index('blog_shares_user_id_foreign');
            $table->enum('share_place', ['timeline', 'group', 'page', 'message', 'external'])->default('timeline');
            $table->text('caption')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blog_shares');
    }
};
