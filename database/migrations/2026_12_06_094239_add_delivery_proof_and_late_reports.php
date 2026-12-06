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
        Schema::table('order_fulfilments', function (Blueprint $table) {
            $table->string('delivery_proof_path')->nullable()->after('proof_mime');
            $table->string('delivery_proof_original_name')->nullable()->after('delivery_proof_path');
            $table->string('delivery_proof_mime')->nullable()->after('delivery_proof_original_name');
            $table->timestamp('delivery_claimed_at')->nullable()->after('delivery_proof_mime');
            $table->timestamp('not_received_at')->nullable()->after('delivery_claimed_at');
            $table->text('not_received_note')->nullable()->after('not_received_at');
            $table->index(['delivery_claimed_at', 'not_received_at']);
        });

        Schema::table('order_issues', function (Blueprint $table) {
            $table->boolean('reported_after_window')->default(false)->after('responsible_party');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_fulfilments', function (Blueprint $table) {
            $table->dropIndex(['delivery_claimed_at', 'not_received_at']);
            $table->dropColumn(['delivery_proof_path', 'delivery_proof_original_name', 'delivery_proof_mime', 'delivery_claimed_at', 'not_received_at', 'not_received_note']);
        });

        Schema::table('order_issues', function (Blueprint $table) {
            $table->dropColumn('reported_after_window');
        });
    }
};
