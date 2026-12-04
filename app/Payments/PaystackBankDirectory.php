<?php

namespace App\Payments;

use App\Contracts\BankDirectory;
use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Reads the bank list and account names from Paystack. Both calls only read data, so they are
 * safe with test keys even while payouts themselves are simulated.
 */
class PaystackBankDirectory implements BankDirectory
{
    private const CACHE_KEY = 'paystack.banks.ng';

    private const MAXIMUM_PAGES = 10;

    private const TEST_BANK_CODE = '001';

    public function banks(): array
    {
        return $this->withTestBank($this->liveBanks());
    }

    /** @return array<string, string> */
    private function liveBanks(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && $cached !== []) {
            /** @var array<string, string> $cached */
            return $cached;
        }

        try {
            $banks = $this->fetchBanks();
        } catch (PaymentGatewayException $exception) {
            report($exception);

            return $this->fallbackBanks();
        }

        Cache::put(self::CACHE_KEY, $banks, now()->addDay());

        return $banks;
    }

    /**
     * Paystack test keys can only look up three real accounts a day, but its test bank has no limit.
     *
     * @param  array<string, string>  $banks
     * @return array<string, string>
     */
    private function withTestBank(array $banks): array
    {
        if (! str_starts_with((string) config('services.paystack.secret_key'), 'sk_test_')) {
            return $banks;
        }

        return [self::TEST_BANK_CODE => 'Test Bank (Paystack test mode)'] + $banks;
    }

    public function resolveAccountName(string $bankCode, string $accountNumber): string
    {
        $response = $this->send(fn (PendingRequest $client): Response => $client->get('/bank/resolve', [
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
        ]));
        $accountName = $response->json('data.account_name');

        if ($response->status() === 429) {
            throw new PaymentGatewayException(str_contains(strtolower((string) $response->json('message')), 'daily limit')
                ? 'Paystack test mode only checks 3 real bank accounts a day. To keep testing, choose "Test Bank (Paystack test mode)" with any 10-digit number, or try again tomorrow.'
                : 'Paystack is busy. Wait a minute and try again.');
        }

        if (! $response->successful() || $response->json('status') !== true || ! is_string($accountName) || trim($accountName) === '') {
            Log::info('Paystack could not resolve a bank account.', ['http_status' => $response->status(), 'message' => $response->json('message')]);

            throw new PaymentGatewayException('We could not find this account. Check the bank and the account number.');
        }

        return trim($accountName);
    }

    /**
     * @return array<string, string>
     *
     * @throws PaymentGatewayException
     */
    private function fetchBanks(): array
    {
        $banks = [];
        $cursor = null;
        $page = 0;

        do {
            $response = $this->send(fn (PendingRequest $client): Response => $client->get('/bank', array_filter([
                'country' => 'nigeria',
                'currency' => 'NGN',
                'perPage' => 100,
                'use_cursor' => 'true',
                'next' => $cursor,
            ])));

            if (! $response->successful() || ! is_array($response->json('data'))) {
                throw new PaymentGatewayException('Paystack did not return the bank list.');
            }

            foreach ((array) $response->json('data') as $bank) {
                if (! is_array($bank) || ($bank['active'] ?? false) !== true || ($bank['is_deleted'] ?? false) === true) {
                    continue;
                }

                $code = (string) ($bank['code'] ?? '');
                $name = trim((string) ($bank['name'] ?? ''));

                if ($code !== '' && $name !== '' && ! isset($banks[$code])) {
                    $banks[$code] = $name;
                }
            }

            $cursor = $response->json('meta.next');
            $page++;
        } while (is_string($cursor) && $cursor !== '' && $page < self::MAXIMUM_PAGES);

        if ($banks === []) {
            throw new PaymentGatewayException('Paystack returned an empty bank list.');
        }

        natcasesort($banks);

        return $banks;
    }

    /** @return array<string, string> */
    private function fallbackBanks(): array
    {
        /** @var array<string, string> $banks */
        $banks = (array) config('marketplace.banks');

        return $banks;
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     *
     * @throws PaymentGatewayException
     */
    private function send(callable $request): Response
    {
        $secretKey = (string) config('services.paystack.secret_key');

        if ($secretKey === '') {
            throw new PaymentGatewayException('Paystack is not configured yet.');
        }

        try {
            return $request(Http::baseUrl((string) config('services.paystack.base_url'))->withToken($secretKey)->acceptJson()->connectTimeout(3)->timeout(15));
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('We could not reach the bank. Check your connection and try again.', previous: $exception);
        }
    }
}
