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
        Schema::create('media_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index('media_items_user_id_foreign');
            $table->unsignedBigInteger('album_id')->nullable()->index('media_items_album_id_foreign');
            $table->enum('media_type', ['image', 'video', 'gif'])->default('image');
            $table->string('media_url');
            $table->text('caption')->nullable();
            $table->integer('reaction_count')->default(0);
            $table->integer('comment_count')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_items');
    }
};
