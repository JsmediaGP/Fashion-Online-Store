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
        Schema::table('designer_payout_accounts', function (Blueprint $table): void {
            $table->timestamp('identity_verified_at')->nullable()->after('reviewed_at');
            $table->boolean('verified_automatically')->default(false)->after('identity_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('designer_payout_accounts', function (Blueprint $table): void {
            $table->dropColumn(['identity_verified_at', 'verified_automatically']);
        });
    }
};
