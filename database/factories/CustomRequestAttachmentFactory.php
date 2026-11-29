<?php

namespace Database\Factories;

use App\Models\CustomRequest;
use App\Models\CustomRequestAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomRequestAttachment>
 */
class CustomRequestAttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'custom_request_id' => CustomRequest::factory(),
            'uploaded_by_user_id' => User::factory(),
            'kind' => 'reference',
            'path' => 'custom-requests/testing/reference.jpg',
            'original_name' => 'reference.jpg',
            'mime' => 'image/jpeg',
            'size' => 1024,
        ];
    }
}
