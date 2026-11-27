<?php

use App\Enums\OrderStatus;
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
        Schema::create('designer_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('designer_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('designer_brand_name');
            $table->string('status')->default(OrderStatus::AwaitingPayment->value)->index();
            $table->string('fulfilment_method')->index();
            $table->unsignedBigInteger('subtotal_minor');
            $table->unsignedBigInteger('delivery_fee_minor')->default(0);
            $table->unsignedBigInteger('total_minor');
            $table->text('pickup_address')->nullable();
            $table->timestamps();

            $table->index(['designer_profile_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('designer_orders');
    }
};
