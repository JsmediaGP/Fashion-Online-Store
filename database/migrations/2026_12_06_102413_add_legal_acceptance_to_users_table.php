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
        Schema::table('users', function (Blueprint $table) {
            $table->string('terms_version')->nullable()->after('onboarding_path');
            $table->timestamp('terms_accepted_at')->nullable()->after('terms_version');
            $table->string('designer_agreement_version')->nullable()->after('terms_accepted_at');
            $table->timestamp('designer_agreement_accepted_at')->nullable()->after('designer_agreement_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['terms_version', 'terms_accepted_at', 'designer_agreement_version', 'designer_agreement_accepted_at']);
        });
    }
};
