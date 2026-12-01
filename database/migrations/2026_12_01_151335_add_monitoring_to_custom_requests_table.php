<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('custom_requests', function (Blueprint $table) {
            $table->timestamp('status_changed_at')->nullable()->index();
            $table->timestamp('attention_reminder_sent_at')->nullable();
        });

        DB::table('custom_requests')->update(['status_changed_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('custom_requests', function (Blueprint $table) {
            $table->dropIndex(['status_changed_at']);
            $table->dropColumn(['status_changed_at', 'attention_reminder_sent_at']);
        });
    }
};
