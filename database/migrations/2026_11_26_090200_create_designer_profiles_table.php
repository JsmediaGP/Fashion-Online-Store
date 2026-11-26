<?php

use App\Enums\DesignerProfileStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designer_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('designer_application_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status')->default(DesignerProfileStatus::Active->value)->index();
            $table->string('brand_name');
            $table->string('slug')->unique();
            $table->text('bio');
            $table->string('city');
            $table->string('state');
            $table->json('categories');
            $table->timestamp('approved_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designer_profiles');
    }
};
