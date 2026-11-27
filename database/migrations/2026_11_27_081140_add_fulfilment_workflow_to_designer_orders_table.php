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
        Schema::table('designer_orders', function (Blueprint $table): void {
            $table->string('tracking_reference')->nullable()->after('pickup_address');
            $table->text('fulfilment_note')->nullable()->after('tracking_reference');
            $table->text('cancellation_reason')->nullable()->after('fulfilment_note');
            $table->timestamp('confirmed_at')->nullable()->after('cancellation_reason');
            $table->timestamp('processing_at')->nullable()->after('confirmed_at');
            $table->timestamp('shipped_at')->nullable()->after('processing_at');
            $table->timestamp('ready_for_pickup_at')->nullable()->after('shipped_at');
            $table->timestamp('delivered_at')->nullable()->after('ready_for_pickup_at');
            $table->timestamp('cancelled_at')->nullable()->after('delivered_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('designer_orders', function (Blueprint $table): void {
            $table->dropColumn([
                'tracking_reference',
                'fulfilment_note',
                'cancellation_reason',
                'confirmed_at',
                'processing_at',
                'shipped_at',
                'ready_for_pickup_at',
                'delivered_at',
                'cancelled_at',
            ]);
        });
    }
};
