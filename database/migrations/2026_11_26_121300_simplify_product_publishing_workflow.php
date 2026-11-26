<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')->where('status', 'approved')->update(['status' => 'published']);
        DB::table('products')->whereNotIn('status', ['published', 'archived'])->update(['status' => 'draft']);

        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['review_notes', 'submitted_at', 'reviewed_at', 'reviewed_by']);
            $table->timestamp('published_at')->nullable();
        });

        DB::table('products')->where('status', 'published')->update(['published_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('published_at');
            $table->text('review_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::table('products')->where('status', 'published')->update(['status' => 'approved']);
    }
};
