<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Writes provider requests, responses and resulting balances to storage/logs/payments.log.
 */
class PaymentLog
{
    private const HIDDEN = ['account_number', 'authorization', 'secret', 'email', 'customer'];

    /** @param array<string, mixed> $details */
    public function write(string $event, array $details): void
    {
        Log::channel('payments')->info($event, $this->hide($details));
    }

    public function naira(int $amountMinor): string
    {
        return ($amountMinor < 0 ? '-' : '').'₦'.number_format(abs($amountMinor) / 100, 2);
    }

    /**
     * @param  array<array-key, mixed>  $details
     * @return array<array-key, mixed>
     */
    private function hide(array $details): array
    {
        foreach ($details as $key => $value) {
            if (is_array($value) && $key !== 'customer') {
                $details[$key] = $this->hide($value);
            } elseif (in_array($key, self::HIDDEN, true)) {
                $details[$key] = $key === 'account_number' && is_string($value) ? '••••••'.substr($value, -4) : '[hidden]';
            }
        }

        return $details;
    }
}
