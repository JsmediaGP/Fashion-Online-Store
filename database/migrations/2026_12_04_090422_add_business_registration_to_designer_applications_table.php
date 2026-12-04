<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designer_applications', function (Blueprint $table): void {
            $table->string('registration_type', 30)->nullable()->after('instagram_handle');
            $table->string('registration_number', 30)->nullable()->after('registration_type');
            $table->timestamp('registration_checked_at')->nullable()->after('registration_number');
            $table->foreignId('registration_checked_by')->nullable()->after('registration_checked_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('designer_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('registration_checked_by');
            $table->dropColumn(['registration_type', 'registration_number', 'registration_checked_at']);
        });
    }
};
