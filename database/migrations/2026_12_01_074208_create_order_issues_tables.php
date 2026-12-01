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
            $table->timestamp('report_window_ends_at')->nullable()->after('delivered_at');
            $table->timestamp('report_reminder_sent_at')->nullable()->after('report_window_ends_at');
            $table->string('payout_status', 30)->nullable()->after('report_reminder_sent_at');
            $table->timestamp('payout_eligible_at')->nullable()->after('payout_status');
            $table->unsignedBigInteger('payout_deduction_minor')->default(0)->after('payout_eligible_at');
            $table->index(['payout_status', 'report_window_ends_at']);
        });

        Schema::create('order_issues', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('designer_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('opened_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('refunded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('alteration_designer_order_id')->nullable()->constrained('designer_orders')->nullOnDelete();
            $table->string('reason', 40);
            $table->string('remedy', 30);
            $table->string('responsible_party', 20);
            $table->string('status', 40);
            $table->text('description');
            $table->text('designer_response')->nullable();
            $table->text('decision_note')->nullable();
            $table->unsignedBigInteger('refund_amount_minor')->nullable();
            $table->unsignedBigInteger('alteration_fee_minor')->nullable();
            $table->unsignedBigInteger('return_cost_minor')->default(0);
            $table->string('return_provider', 120)->nullable();
            $table->string('return_tracking', 120)->nullable();
            $table->string('refund_reference', 120)->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
            $table->index(['designer_order_id', 'status']);
        });

        Schema::create('order_issue_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 30);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 120);
            $table->timestamps();
        });

        Schema::create('order_issue_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_issue_messages');
        Schema::dropIfExists('order_issue_attachments');
        Schema::dropIfExists('order_issues');

        Schema::table('designer_orders', function (Blueprint $table): void {
            $table->dropIndex(['payout_status', 'report_window_ends_at']);
            $table->dropColumn(['report_window_ends_at', 'report_reminder_sent_at', 'payout_status', 'payout_eligible_at', 'payout_deduction_minor']);
        });
    }
};
