<?php

use App\Enums\DesignerApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designer_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->default(DesignerApplicationStatus::Draft->value)->index();
            $table->string('brand_name');
            $table->string('slug')->unique();
            $table->string('business_phone', 30);
            $table->string('city');
            $table->string('state');
            $table->unsignedSmallInteger('years_experience')->default(0);
            $table->json('categories');
            $table->text('bio');
            $table->string('portfolio_url')->nullable();
            $table->string('instagram_handle')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designer_applications');
    }
};
