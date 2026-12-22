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
        Schema::create('reports', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('reporter_user_id')->index('reports_reporter_user_id_foreign');
            $table->unsignedBigInteger('reported_user_id')->nullable()->index('reports_reported_user_id_foreign');
            $table->enum('reported_type', ['post', 'comment', 'user', 'group', 'page', 'event', 'blog'])->nullable();
            $table->unsignedBigInteger('report_reason_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable()->index('reports_post_id_foreign');
            $table->unsignedBigInteger('comment_id')->nullable()->index('reports_comment_id_foreign');
            $table->unsignedBigInteger('reported_group_id')->nullable()->index('reports_reported_group_id_foreign');
            $table->unsignedBigInteger('reported_page_id')->nullable()->index('reports_reported_page_id_foreign');
            $table->unsignedBigInteger('reported_event_id')->nullable()->index('reported_event_id');
            $table->unsignedBigInteger('reported_blog_id')->nullable()->index('reported_blog_id');
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'reviewed', 'resolved', 'dismissed'])->default('pending');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->index(['reported_type', 'report_reason_id', 'status'], 'idx_reports_type_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
