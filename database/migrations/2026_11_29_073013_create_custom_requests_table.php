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
        Schema::create('custom_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('designer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('measurement_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('designer_order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('accepted_quote_id')->nullable();
            $table->string('reference')->unique();
            $table->string('status', 40)->index();
            $table->string('outfit_type', 120);
            $table->text('description');
            $table->string('occasion', 120)->nullable();
            $table->date('desired_date')->nullable();
            $table->string('color', 120)->nullable();
            $table->string('fabric_source', 40);
            $table->text('fabric_details')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedBigInteger('budget_min_minor')->nullable();
            $table->unsignedBigInteger('budget_max_minor')->nullable();
            $table->string('fulfilment_method', 40);
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 40);
            $table->string('address_line_one')->nullable();
            $table->string('address_line_two')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->text('customer_note')->nullable();
            $table->text('measurement_snapshot');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamps();
            $table->index(['designer_profile_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_requests');
    }
};
