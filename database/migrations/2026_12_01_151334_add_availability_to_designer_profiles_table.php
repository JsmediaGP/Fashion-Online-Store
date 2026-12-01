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
        Schema::table('designer_profiles', function (Blueprint $table) {
            $table->boolean('is_accepting_orders')->default(true);
            $table->unsignedSmallInteger('custom_order_limit')->nullable();
            $table->date('away_from')->nullable();
            $table->date('away_until')->nullable();
            $table->string('availability_note', 200)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('designer_profiles', function (Blueprint $table) {
            $table->dropColumn(['is_accepting_orders', 'custom_order_limit', 'away_from', 'away_until', 'availability_note']);
        });
    }
};
