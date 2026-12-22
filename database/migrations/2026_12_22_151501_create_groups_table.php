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
        Schema::create('groups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('creator_user_id')->index('groups_creator_user_id_foreign');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('category', ['technology', 'education', 'finance_and_trading', 'business', 'gaming', 'entertainment', 'sports', 'health_and_lifestyle', 'other'])->nullable()->default('other');
            $table->string('cover_image')->nullable();
            $table->enum('privacy_level', ['public', 'private', 'secret'])->default('public');
            $table->integer('member_count')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
