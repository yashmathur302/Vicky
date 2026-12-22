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
        Schema::create('user_infos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->unique();
            $table->longText('profile_picture')->nullable();
            $table->longText('cover_image')->nullable();
            $table->text('bio')->nullable();
            $table->longText('interests')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->longText('education')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->longText('work')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->string('facebook_link')->nullable();
            $table->string('instagram_link')->nullable();
            $table->string('linkedin_link')->nullable();
            $table->string('twitter_link')->nullable();
            $table->text('website')->nullable();
            $table->boolean('is_private')->default(false);
            $table->enum('gender', ['male', 'female', 'other', 'prefer_not_to_say'])->nullable();
            $table->text('dob')->nullable();
            $table->text('location')->nullable();
            $table->integer('friend_count')->default(0);
            $table->integer('follower_count')->default(0);
            $table->integer('following_count')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->boolean('is_verified')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_infos');
    }
};
