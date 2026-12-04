<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Bank details are now checked with Paystack only, so identity documents are no longer collected.
     */
    public function up(): void
    {
        Schema::table('designer_payout_accounts', function (Blueprint $table) {
            $table->boolean('name_matches')->default(true)->after('account_name');
        });

        Schema::table('designer_payout_accounts', function (Blueprint $table) {
            $table->dropColumn(['identity_document', 'document_path', 'document_original_name', 'document_mime', 'identity_verified_at']);
        });

        Storage::disk('local')->deleteDirectory('payout-accounts');
    }

    /**
     * Reverse the migrations. Deleted identity documents cannot be restored.
     */
    public function down(): void
    {
        Schema::table('designer_payout_accounts', function (Blueprint $table) {
            $table->string('identity_document', 30)->nullable();
            $table->string('document_path')->nullable();
            $table->string('document_original_name')->nullable();
            $table->string('document_mime', 120)->nullable();
            $table->timestamp('identity_verified_at')->nullable();
        });

        Schema::table('designer_payout_accounts', function (Blueprint $table) {
            $table->dropColumn('name_matches');
        });
    }
};
