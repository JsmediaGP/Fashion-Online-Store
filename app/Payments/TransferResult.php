<?php

namespace App\Payments;

use App\Enums\TransferStatus;

readonly class TransferResult
{
    public function __construct(
        public TransferStatus $status,
        public ?string $transferCode = null,
        public ?string $message = null,
    ) {}
}
