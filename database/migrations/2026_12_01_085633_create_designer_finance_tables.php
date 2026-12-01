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
        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('platform_fee_minor')->default(0)->after('delivery_fee_minor');
        });

        Schema::table('order_cancellation_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('platform_fee_refund_minor')->default(0)->after('refund_amount_minor');
        });

        Schema::table('order_issues', function (Blueprint $table): void {
            $table->unsignedBigInteger('platform_fee_refund_minor')->default(0)->after('refund_amount_minor');
        });

        Schema::table('designer_orders', function (Blueprint $table): void {
            $table->string('advance_note')->nullable()->after('payout_deduction_minor');
            $table->timestamp('settled_at')->nullable()->after('advance_note');
            $table->bigInteger('settlement_minor')->nullable()->after('settled_at');
            $table->unsignedBigInteger('final_payable_minor')->nullable()->after('settlement_minor');
        });

        Schema::create('designer_payout_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('designer_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('bank_code', 20);
            $table->string('bank_name', 120);
            $table->text('account_number');
            $table->string('account_last_four', 4);
            $table->string('account_name');
            $table->string('identity_document', 30);
            $table->string('document_path');
            $table->string('document_original_name');
            $table->string('document_mime', 120);
            $table->string('status', 20)->index();
            $table->text('review_note')->nullable();
            $table->string('recipient_code', 120)->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('designer_payouts', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->foreignId('designer_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('designer_order_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('status', 30)->index();
            $table->unsignedBigInteger('amount_minor');
            $table->string('bank_name', 120)->nullable();
            $table->string('account_last_four', 4)->nullable();
            $table->string('account_name')->nullable();
            $table->string('transfer_code', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['designer_order_id', 'kind']);
        });

        Schema::create('designer_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('designer_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('designer_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('designer_payout_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('entry_key', 120)->unique();
            $table->string('type', 30);
            $table->bigInteger('amount_minor');
            $table->bigInteger('balance_after_minor');
            $table->string('description');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['designer_profile_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('designer_ledger_entries');
        Schema::dropIfExists('designer_payouts');
        Schema::dropIfExists('designer_payout_accounts');

        Schema::table('designer_orders', fn (Blueprint $table) => $table->dropColumn(['advance_note', 'settled_at', 'settlement_minor', 'final_payable_minor']));
        Schema::table('order_issues', fn (Blueprint $table) => $table->dropColumn('platform_fee_refund_minor'));
        Schema::table('order_cancellation_requests', fn (Blueprint $table) => $table->dropColumn('platform_fee_refund_minor'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('platform_fee_minor'));
    }
};
