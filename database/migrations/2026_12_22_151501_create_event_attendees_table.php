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
        Schema::create('event_attendees', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('event_id')->index('event_attendees_event_id_foreign');
            $table->unsignedBigInteger('inviter_id')->nullable()->index('event_attendees_inviter_id_foreign');
            $table->unsignedBigInteger('invitee_id')->index('event_attendees_user_id_foreign');
            $table->enum('rsvp_status', ['invited', 'going', 'interested', 'not_going'])->default('invited');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->unique(['event_id', 'invitee_id'], 'unique_event_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_attendees');
    }
};
