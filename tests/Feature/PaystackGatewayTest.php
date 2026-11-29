<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PaystackGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_initializes_transaction_with_server_controlled_order_values(): void
    {
        config()->set('app.url', 'https://fashionhub.test');
        URL::forceRootUrl('https://fashionhub.test');
        URL::forceScheme('https');
        config()->set('services.paystack.secret_key', 'sk_test_secret');
        config()->set('services.paystack.base_url', 'https://api.paystack.co');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/test-code',
                    'access_code' => 'test-code',
                    'reference' => 'FH-PAY-TEST123',
                ],
            ]),
        ]);
        $order = Order::factory()->create([
            'contact_email' => 'ada@example.com',
            'total_minor' => 7250000,
            'currency' => 'NGN',
            'order_number' => 'FH-ORDER-1001',
        ]);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-TEST123',
            'amount_minor' => 7250000,
            'payer_email' => 'payer@gmail.com',
        ]);

        $result = app(PaymentGateway::class)->initialize($order, $payment);

        $this->assertSame('https://checkout.paystack.com/test-code', $result->authorizationUrl);
        $this->assertSame('test-code', $result->accessCode);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.paystack.co/transaction/initialize'
                && $request->hasHeader('Authorization', 'Bearer sk_test_secret')
                && $request['email'] === 'payer@gmail.com'
                && $request['amount'] === 7250000
                && $request['currency'] === 'NGN'
                && $request['reference'] === 'FH-PAY-TEST123'
                && $request['callback_url'] === 'https://fashionhub.test/payments/paystack/callback'
                && $request['metadata']['order_number'] === 'FH-ORDER-1001';
        });
    }

    public function test_maps_verified_transaction_response(): void
    {
        config()->set('services.paystack.secret_key', 'sk_test_secret');
        config()->set('services.paystack.base_url', 'https://api.paystack.co');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/verify/FH-PAY-TEST123' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 4099260516,
                    'status' => 'success',
                    'reference' => 'FH-PAY-TEST123',
                    'amount' => 7250000,
                    'currency' => 'NGN',
                    'paid_at' => '2026-11-27T10:30:00.000Z',
                    'gateway_response' => 'Successful',
                ],
            ]),
        ]);

        $result = app(PaymentGateway::class)->verify('FH-PAY-TEST123');

        $this->assertSame('success', $result->status);
        $this->assertSame(7250000, $result->amountMinor);
        $this->assertSame(4099260516, $result->providerTransactionId);
        $this->assertSame('2026-11-27 10:30:00', $result->paidAt?->format('Y-m-d H:i:s'));
    }

    public function test_rejects_unsuccessful_gateway_response(): void
    {
        config()->set('services.paystack.secret_key', 'sk_test_secret');
        config()->set('services.paystack.base_url', 'https://api.paystack.co');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => false,
                'message' => 'Invalid key',
            ], 401),
        ]);
        $order = Order::factory()->create();
        $payment = PaymentTransaction::factory()->for($order)->create();

        $this->expectException(PaymentGatewayException::class);
        $this->expectExceptionMessage('Paystack could not initialize this payment.');

        app(PaymentGateway::class)->initialize($order, $payment);
    }
}
