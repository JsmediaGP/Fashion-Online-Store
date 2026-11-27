<?php

namespace App\Payments;

readonly class PaymentInitialization
{
    public function __construct(
        public string $authorizationUrl,
        public string $accessCode,
        public string $reference,
    ) {}
}
