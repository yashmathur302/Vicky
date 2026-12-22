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
        Schema::create('pages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('creator_id')->index('pages_creator_id_foreign');
            $table->string('name');
            $table->string('username', 100)->unique();
            $table->enum('user_role', ['admin', 'member', 'moderator'])->default('admin');
            $table->string('contact_email')->nullable()->unique();
            $table->string('contact_phone', 50)->nullable();
            $table->enum('category', ['technology', 'education', 'finance_and_trading', 'business', 'gaming', 'entertainment', 'sports', 'health_and_lifestyle', 'other'])->nullable()->default('other');
            $table->text('bio')->nullable();
            $table->string('profile_picture')->nullable();
            $table->string('cover_picture')->nullable();
            $table->string('website_url')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->integer('followers_count')->default(0);
            $table->integer('following_count')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
