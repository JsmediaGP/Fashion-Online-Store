<?php

namespace App\Payments;

use App\Enums\RefundStatus;

readonly class RefundResult
{
    public function __construct(
        public RefundStatus $status,
        public ?string $providerReference = null,
        public ?string $message = null,
    ) {}
}
