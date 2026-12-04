<?php

namespace Tests\Feature;

use App\Exceptions\PaymentGatewayException;
use App\Payments\PaystackBankDirectory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaystackBankDirectoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.paystack.secret_key' => 'sk_test_directory', 'services.paystack.base_url' => 'https://api.paystack.test']);
    }

    public function test_bank_list_is_read_across_pages_sorted_and_cached(): void
    {
        Http::fake([
            'api.paystack.test/bank?*' => Http::sequence()
                ->push(['status' => true, 'data' => [
                    ['name' => 'Zenith Bank', 'code' => '057', 'active' => true, 'is_deleted' => false],
                    ['name' => 'Closed Bank', 'code' => '999', 'active' => false, 'is_deleted' => false],
                ], 'meta' => ['next' => 'cursor-2']])
                ->push(['status' => true, 'data' => [
                    ['name' => 'Access Bank', 'code' => '044', 'active' => true, 'is_deleted' => false],
                    ['name' => 'Duplicate Name', 'code' => '057', 'active' => true, 'is_deleted' => false],
                ], 'meta' => ['next' => null]]),
        ]);
        $directory = app(PaystackBankDirectory::class);

        $this->assertSame(['001' => 'Test Bank (Paystack test mode)', '044' => 'Access Bank', '057' => 'Zenith Bank'], $directory->banks());
        $this->assertSame(['001' => 'Test Bank (Paystack test mode)', '044' => 'Access Bank', '057' => 'Zenith Bank'], $directory->banks());

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'next=cursor-2') && $request->hasHeader('Authorization', 'Bearer sk_test_directory'));
    }

    public function test_built_in_bank_list_is_used_when_paystack_fails(): void
    {
        Http::fake(['api.paystack.test/bank?*' => Http::response(['status' => false], 500)]);

        $this->assertSame(['001' => 'Test Bank (Paystack test mode)'] + config('marketplace.banks'), app(PaystackBankDirectory::class)->banks());
    }

    public function test_live_keys_do_not_offer_the_test_bank(): void
    {
        config(['services.paystack.secret_key' => 'sk_live_directory']);
        Http::fake(['api.paystack.test/bank?*' => Http::response(['status' => true, 'data' => [
            ['name' => 'Access Bank', 'code' => '044', 'active' => true, 'is_deleted' => false],
        ], 'meta' => ['next' => null]])]);

        $this->assertSame(['044' => 'Access Bank'], app(PaystackBankDirectory::class)->banks());
    }

    public function test_account_name_comes_from_the_bank(): void
    {
        Http::fake(['api.paystack.test/bank/resolve?*' => Http::response(['status' => true, 'data' => ['account_number' => '0123456789', 'account_name' => 'JOSHUA ADEDOYIN']])]);

        $this->assertSame('JOSHUA ADEDOYIN', app(PaystackBankDirectory::class)->resolveAccountName('058', '0123456789'));
        Http::assertSent(fn (Request $request): bool => $request['account_number'] === '0123456789' && $request['bank_code'] === '058');
    }

    public function test_unknown_account_gives_a_clear_message(): void
    {
        Http::fake(['api.paystack.test/bank/resolve?*' => Http::response(['status' => false, 'message' => 'Could not resolve account name. Check parameters or try again.'], 422)]);

        $this->expectException(PaymentGatewayException::class);
        $this->expectExceptionMessage('We could not find this account. Check the bank and the account number.');

        app(PaystackBankDirectory::class)->resolveAccountName('058', '0000000000');
    }

    public function test_test_mode_daily_limit_explains_how_to_keep_testing(): void
    {
        Http::fake(['api.paystack.test/bank/resolve?*' => Http::response(['status' => false, 'message' => 'Test mode daily limit of 3 live bank resolves exceeded. Use test bank codes 001 or upgrade to live mode.'], 429)]);

        $this->expectException(PaymentGatewayException::class);
        $this->expectExceptionMessage('Paystack test mode only checks 3 real bank accounts a day.');

        app(PaystackBankDirectory::class)->resolveAccountName('058', '0123456789');
    }
}
