<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designer_profiles', function (Blueprint $table): void {
            $table->string('business_email')->nullable()->after('categories');
            $table->string('business_phone', 30)->nullable()->after('business_email');
            $table->string('website_url')->nullable()->after('business_phone');
            $table->string('instagram_handle')->nullable()->after('website_url');
            $table->string('logo_path')->nullable()->after('instagram_handle');
            $table->string('cover_image_path')->nullable()->after('logo_path');
            $table->boolean('offers_ready_to_wear')->default(true)->after('cover_image_path');
            $table->boolean('offers_custom_orders')->default(false)->after('offers_ready_to_wear');
            $table->unsignedSmallInteger('turnaround_min_days')->nullable()->after('offers_custom_orders');
            $table->unsignedSmallInteger('turnaround_max_days')->nullable()->after('turnaround_min_days');
            $table->boolean('pickup_available')->default(false)->after('turnaround_max_days');
            $table->boolean('delivery_available')->default(true)->after('pickup_available');
            $table->text('pickup_address')->nullable()->after('delivery_available');
            $table->text('return_policy')->nullable()->after('pickup_address');
            $table->text('alteration_policy')->nullable()->after('return_policy');
            $table->boolean('is_published')->default(false)->index()->after('alteration_policy');
            $table->timestamp('profile_completed_at')->nullable()->after('is_published');
            $table->timestamp('published_at')->nullable()->after('profile_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('designer_profiles', function (Blueprint $table): void {
            $table->dropIndex(['is_published']);
            $table->dropColumn([
                'business_email', 'business_phone', 'website_url', 'instagram_handle',
                'logo_path', 'cover_image_path', 'offers_ready_to_wear', 'offers_custom_orders',
                'turnaround_min_days', 'turnaround_max_days', 'pickup_available',
                'delivery_available', 'pickup_address', 'return_policy', 'alteration_policy',
                'is_published', 'profile_completed_at', 'published_at',
            ]);
        });
    }
};
