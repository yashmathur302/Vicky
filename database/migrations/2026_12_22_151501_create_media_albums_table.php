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
        Schema::create('media_albums', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('media_albums_user_id_foreign');
            $table->unsignedBigInteger('group_id')->nullable()->index('media_albums_group_id_foreign');
            $table->unsignedBigInteger('page_id')->nullable()->index('media_albums_page_id_foreign');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->integer('media_count')->default(0);
            $table->enum('privacy_level', ['public', 'friends', 'only_me'])->default('public');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_albums');
    }
};
