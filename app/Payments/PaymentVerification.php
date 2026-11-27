<?php

namespace App\Payments;

use Carbon\CarbonImmutable;

readonly class PaymentVerification
{
    public function __construct(
        public string $reference,
        public string $status,
        public int $amountMinor,
        public string $currency,
        public ?int $providerTransactionId,
        public ?CarbonImmutable $paidAt,
        public ?string $gatewayResponse,
    ) {}
}
