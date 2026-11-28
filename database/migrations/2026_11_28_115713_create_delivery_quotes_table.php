<?php

use App\Enums\DeliveryQuoteStatus;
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
        Schema::create('delivery_quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('designer_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->default(DeliveryQuoteStatus::Requested->value)->index();
            $table->string('fulfilment_method');
            $table->string('origin_state');
            $table->string('origin_city');
            $table->string('destination_state');
            $table->string('destination_city');
            $table->string('provider_name')->nullable();
            $table->string('service_name')->nullable();
            $table->string('origin_terminal')->nullable();
            $table->string('destination_terminal')->nullable();
            $table->unsignedBigInteger('delivery_fee_minor')->default(0);
            $table->unsignedBigInteger('packaging_fee_minor')->default(0);
            $table->unsignedBigInteger('service_fee_minor')->default(0);
            $table->unsignedBigInteger('total_fee_minor')->default(0);
            $table->unsignedSmallInteger('estimated_min_days')->nullable();
            $table->unsignedSmallInteger('estimated_max_days')->nullable();
            $table->text('designer_note')->nullable();
            $table->unsignedSmallInteger('revision')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_quotes');
    }
};
