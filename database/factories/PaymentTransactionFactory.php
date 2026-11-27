<?php

namespace Database\Factories;

use App\Enums\PaymentTransactionStatus;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider' => 'paystack',
            'reference' => 'FH-PAY-'.fake()->unique()->numerify('############'),
            'status' => PaymentTransactionStatus::Pending,
            'amount_minor' => 4500000,
            'currency' => 'NGN',
            'payer_email' => 'customer@gmail.com',
            'provider_transaction_id' => null,
            'authorization_url' => null,
            'access_code' => null,
            'gateway_response' => null,
            'failure_message' => null,
            'initialized_at' => null,
            'paid_at' => null,
            'verified_at' => null,
        ];
    }
}
