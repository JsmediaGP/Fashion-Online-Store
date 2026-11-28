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
        Schema::create('order_fulfilments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('designer_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider_name')->nullable();
            $table->string('service_name')->nullable();
            $table->string('tracking_reference')->nullable();
            $table->string('waybill_number')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->string('proof_mime', 100)->nullable();
            $table->text('confirmation_code');
            $table->string('confirmation_code_hash');
            $table->unsignedTinyInteger('confirmation_attempts')->default(0);
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('confirmation_method')->nullable();
            $table->date('expected_delivery_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('ready_for_pickup_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_fulfilments');
    }
};
