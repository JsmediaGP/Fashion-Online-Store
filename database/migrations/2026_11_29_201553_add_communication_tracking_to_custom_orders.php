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
        Schema::table('custom_request_messages', function (Blueprint $table) {
            $table->timestamp('read_at')->nullable()->after('body');
            $table->index(['custom_request_id', 'read_at']);
        });

        Schema::table('fitting_appointments', function (Blueprint $table) {
            $table->dateTime('requested_scheduled_at')->nullable()->after('scheduled_at');
            $table->text('response_note')->nullable()->after('instructions');
            $table->timestamp('reminder_sent_at')->nullable()->after('responded_at');
            $table->index(['status', 'scheduled_at']);
        });

        Schema::table('custom_quotes', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('accepted_at');
            $table->index(['status', 'expires_at']);
        });

        Schema::table('custom_requests', function (Blueprint $table) {
            $table->timestamp('deadline_reminder_sent_at')->nullable()->after('declined_at');
            $table->index(['status', 'desired_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('custom_requests', function (Blueprint $table) {
            $table->dropIndex(['status', 'desired_date']);
            $table->dropColumn('deadline_reminder_sent_at');
        });

        Schema::table('custom_quotes', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn('reminder_sent_at');
        });

        Schema::table('fitting_appointments', function (Blueprint $table) {
            $table->dropIndex(['status', 'scheduled_at']);
            $table->dropColumn(['requested_scheduled_at', 'response_note', 'reminder_sent_at']);
        });

        Schema::table('custom_request_messages', function (Blueprint $table) {
            $table->dropIndex(['custom_request_id', 'read_at']);
            $table->dropColumn('read_at');
        });
    }
};
