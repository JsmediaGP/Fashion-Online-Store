<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_start_payment(): void
    {
        $order = Order::factory()->create();

        $this->post(route('account.orders.payment.store', $order->order_number))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_start_payment_for_another_customers_order(): void
    {
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = Order::factory()->for($owner)->create();

        $this->actingAs($otherCustomer)
            ->post(route('account.orders.payment.store', $order->order_number))
            ->assertNotFound();

        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_customer_is_redirected_to_paystack_checkout(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => fn (Request $request) => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/secure-code',
                    'access_code' => 'secure-code',
                    'reference' => $request['reference'],
                ],
            ]),
        ]);
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);

        $this->actingAs($customer)
            ->post(route('account.orders.payment.store', $order->order_number), [
                'payment_email' => 'payer@gmail.com',
            ])
            ->assertRedirect('https://checkout.paystack.com/secure-code');

        $payment = PaymentTransaction::query()->sole();
        $this->assertSame($order->id, $payment->order_id);
        $this->assertSame(PaymentTransactionStatus::Initialized, $payment->status);
        $this->assertSame($order->total_minor, $payment->amount_minor);
        $this->assertSame('NGN', $payment->currency);
        $this->assertSame('payer@gmail.com', $payment->payer_email);
        $this->assertSame('secure-code', $payment->access_code);
        Http::assertSent(fn (Request $request): bool => $request['email'] === 'payer@gmail.com');
    }

    public function test_existing_initialized_payment_is_reused(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        PaymentTransaction::factory()->for($order)->create([
            'status' => PaymentTransactionStatus::Initialized,
            'authorization_url' => 'https://checkout.paystack.com/existing-code',
            'access_code' => 'existing-code',
            'amount_minor' => $order->total_minor,
        ]);

        $this->actingAs($customer)
            ->post(route('account.orders.payment.store', $order->order_number), [
                'payment_email' => 'payer@gmail.com',
            ])
            ->assertRedirect('https://checkout.paystack.com/existing-code');

        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_gateway_initialization_failure_is_saved_and_shown_to_customer(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response(['status' => false], 503),
        ]);
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.payment.store', $order->order_number), [
                'payment_email' => 'payer@gmail.com',
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('payment_error', 'Paystack could not initialize this payment.');

        $this->assertSame(PaymentStatus::Failed, $order->refresh()->payment_status);
        $this->assertSame(PaymentTransactionStatus::Failed, PaymentTransaction::query()->sole()->status);
    }

    public function test_placeholder_email_is_rejected_before_contacting_paystack(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.payment.store', $order->order_number), [
                'payment_email' => 'customer@fashionhub.test',
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors([
                'payment_email' => 'Enter a real email address that can receive Paystack payment updates.',
            ]);

        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_customer_can_reconcile_a_successful_payment_that_missed_the_callback(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/verify/FH-PAY-RECONCILE01' => Http::response(
                $this->successfulVerification('FH-PAY-RECONCILE01'),
            ),
        ]);
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $designerOrder = $order->designerOrders()->sole();
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-RECONCILE01',
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
            'authorization_url' => 'https://checkout.paystack.com/reconcile-code',
        ]);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.payment.verify', $order->order_number))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Payment confirmed. Your order is now with the designer.');

        $this->assertSame(PaymentTransactionStatus::Successful, $payment->refresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(OrderStatus::Confirmed, $designerOrder->refresh()->status);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transaction/verify/FH-PAY-RECONCILE01');
    }

    public function test_customer_cannot_reconcile_another_customers_payment(): void
    {
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = $this->unpaidOrder($owner);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
            'authorization_url' => 'https://checkout.paystack.com/private-code',
        ]);

        $this->actingAs($otherCustomer)
            ->post(route('account.orders.payment.verify', $order->order_number))
            ->assertNotFound();

        Http::assertNothingSent();
        $this->assertSame(PaymentTransactionStatus::Initialized, $payment->refresh()->status);
        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);
    }

    public function test_reconciliation_reports_when_paystack_has_not_confirmed_payment(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/verify/FH-PAY-PENDING001' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 4099260517,
                    'status' => 'ongoing',
                    'reference' => 'FH-PAY-PENDING001',
                    'amount' => 4500000,
                    'currency' => 'NGN',
                    'paid_at' => null,
                    'gateway_response' => 'Processing',
                ],
            ]),
        ]);
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-PENDING001',
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
            'authorization_url' => 'https://checkout.paystack.com/pending-code',
        ]);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.payment.verify', $order->order_number))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('payment_error', 'Paystack has not confirmed this payment yet. If you just paid, wait a moment and try again.');

        $this->assertSame(PaymentTransactionStatus::Pending, $payment->refresh()->status);
        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
    }

    public function test_successful_callback_confirms_order_and_designer_orders_once(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/verify/FH-PAY-VERIFY1001' => Http::response($this->successfulVerification('FH-PAY-VERIFY1001')),
        ]);
        $this->travelTo('2026-11-27 11:00:00');
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $designerOrder = $order->designerOrders()->sole();
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-VERIFY1001',
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
            'authorization_url' => 'https://checkout.paystack.com/verify-code',
        ]);

        $this->actingAs($customer)
            ->get(route('payments.paystack.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Payment confirmed. Your order is now with the designer.');
        $this->actingAs($customer)
            ->get(route('payments.paystack.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('account.orders.show', $order->order_number));

        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentTransactionStatus::Successful, $payment->refresh()->status);
        $this->assertSame('2026-11-27 11:30:00', $payment->paid_at?->format('Y-m-d H:i:s'));
        $this->assertSame(OrderStatus::Confirmed, $designerOrder->refresh()->status);
        $this->assertSame('2026-11-27 11:00:00', $designerOrder->confirmed_at?->format('Y-m-d H:i:s'));
    }

    public function test_amount_mismatch_does_not_confirm_order(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/verify/FH-PAY-MISMATCH01' => Http::response($this->successfulVerification('FH-PAY-MISMATCH01', amount: 100)),
        ]);
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-MISMATCH01',
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
        ]);

        $this->actingAs($customer)
            ->get(route('payments.paystack.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('payment_error', 'Payment was not completed. You can try again.');

        $this->assertSame(PaymentStatus::Failed, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame(PaymentTransactionStatus::Failed, $payment->refresh()->status);
        $this->assertSame('Payment amount or currency did not match this order.', $payment->failure_message);
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        $this->configurePaystack();
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-WEBHOOK01',
            'amount_minor' => $order->total_minor,
        ]);
        $payload = $this->webhookPayload($payment);

        $this->postWebhook($payload, ['HTTP_X_PAYSTACK_SIGNATURE' => str_repeat('0', 128)])
            ->assertUnauthorized();

        $this->assertSame(PaymentTransactionStatus::Pending, $payment->refresh()->status);
        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);
    }

    public function test_legacy_signed_webhook_confirms_payment(): void
    {
        $this->configurePaystack();
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-WEBHOOK02',
            'amount_minor' => $order->total_minor,
        ]);
        $payload = $this->webhookPayload($payment);
        $signature = hash_hmac('sha512', $payload, 'sk_test_secret');

        $this->postWebhook($payload, ['HTTP_X_PAYSTACK_SIGNATURE' => $signature])
            ->assertOk();

        $this->assertSame(PaymentTransactionStatus::Successful, $payment->refresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
    }

    public function test_timestamped_webhook_signature_is_verified_and_stale_signature_is_rejected(): void
    {
        $this->configurePaystack();
        config()->set('services.paystack.webhook_secret', 'whsec_test_secret');
        $this->travelTo('2026-11-27 12:00:00');
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-WEBHOOK03',
            'amount_minor' => $order->total_minor,
        ]);
        $payload = $this->webhookPayload($payment);
        $timestamp = now()->getTimestamp();
        $signature = hash_hmac('sha512', $timestamp.'.'.$payload, 'whsec_test_secret');

        $this->postWebhook($payload, [
            'HTTP_PAYSTACK_SIGNATURE' => "t={$timestamp},v1=whk_test:{$signature}",
        ])->assertOk();

        $this->assertSame(PaymentTransactionStatus::Successful, $payment->refresh()->status);

        $staleTimestamp = $timestamp - 301;
        $staleSignature = hash_hmac('sha512', $staleTimestamp.'.'.$payload, 'whsec_test_secret');
        $this->postWebhook($payload, [
            'HTTP_PAYSTACK_SIGNATURE' => "t={$staleTimestamp},v1=whk_test:{$staleSignature}",
        ])->assertUnauthorized();
    }

    public function test_order_page_shows_payment_action_then_confirmation(): void
    {
        $customer = User::factory()->create();
        $order = $this->unpaidOrder($customer);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Payment required')
            ->assertSee('Payment email')
            ->assertSee('name="payment_email"', false)
            ->assertSee('Pay '.$order->formattedTotal());

        PaymentTransaction::factory()->for($order)->create([
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
            'authorization_url' => 'https://checkout.paystack.com/page-code',
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Verify my payment');

        $order->update(['payment_status' => PaymentStatus::Paid, 'status' => OrderStatus::Confirmed]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Payment confirmed')
            ->assertDontSee('Payment required');
    }

    private function configurePaystack(): void
    {
        config()->set('services.paystack.secret_key', 'sk_test_secret');
        config()->set('services.paystack.webhook_secret', null);
        config()->set('services.paystack.base_url', 'https://api.paystack.co');
    }

    private function unpaidOrder(User $customer): Order
    {
        $order = Order::factory()->for($customer)->create([
            'status' => OrderStatus::AwaitingPayment,
            'payment_status' => PaymentStatus::Pending,
            'order_number' => 'FH-UNPAID-1001',
            'total_minor' => 4500000,
        ]);
        DesignerOrder::factory()->for($order)->create([
            'status' => OrderStatus::AwaitingPayment,
            'confirmed_at' => null,
        ]);

        return $order;
    }

    /** @return array<string, mixed> */
    private function successfulVerification(string $reference, int $amount = 4500000): array
    {
        return [
            'status' => true,
            'data' => [
                'id' => 4099260516,
                'status' => 'success',
                'reference' => $reference,
                'amount' => $amount,
                'currency' => 'NGN',
                'paid_at' => '2026-11-27T10:30:00.000Z',
                'gateway_response' => 'Successful',
            ],
        ];
    }

    private function webhookPayload(PaymentTransaction $payment): string
    {
        return (string) json_encode([
            'event' => 'charge.success',
            'data' => [
                'id' => 4099260516,
                'status' => 'success',
                'reference' => $payment->reference,
                'amount' => $payment->amount_minor,
                'currency' => $payment->currency,
                'paid_at' => '2026-11-27T10:30:00.000Z',
                'gateway_response' => 'Successful',
            ],
        ], JSON_THROW_ON_ERROR);
    }

    /** @param array<string, string> $headers */
    private function postWebhook(string $payload, array $headers): TestResponse
    {
        return $this->call(
            'POST',
            route('payments.paystack.webhook'),
            server: array_merge(['CONTENT_TYPE' => 'application/json'], $headers),
            content: $payload,
        );
    }
}
