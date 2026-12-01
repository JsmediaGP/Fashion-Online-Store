<?php

namespace Database\Factories;

use App\Enums\IssueParty;
use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Models\DesignerOrder;
use App\Models\OrderIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderIssue>
 */
class OrderIssueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'ASX-CASE-'.fake()->unique()->bothify('########'),
            'designer_order_id' => DesignerOrder::factory(),
            'order_id' => fn (array $attributes): int => (int) DesignerOrder::query()->whereKey($attributes['designer_order_id'])->value('order_id'),
            'reason' => IssueReason::Faulty,
            'remedy' => IssueRemedy::Refund,
            'responsible_party' => IssueParty::Designer,
            'status' => IssueStatus::AwaitingDesigner,
            'description' => 'The seam opened the first time the dress was tried on.',
            'refund_amount_minor' => 4500000,
            'due_at' => now()->addDays(2),
        ];
    }
}
