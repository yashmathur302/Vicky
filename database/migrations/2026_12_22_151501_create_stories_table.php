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
        Schema::create('stories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('stories_user_id_foreign');
            $table->unsignedBigInteger('page_id')->nullable()->index('stories_page_id_foreign');
            $table->enum('type', ['text', 'image', 'video'])->default('image');
            $table->string('media_url')->nullable();
            $table->text('content')->nullable();
            $table->string('bg_color', 50)->nullable();
            $table->string('link')->nullable();
            $table->string('location_name')->nullable();
            $table->enum('privacy_level', ['public', 'friends', 'custom', 'only_me'])->default('friends');
            $table->integer('views_count')->default(0);
            $table->boolean('allow_replies')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
