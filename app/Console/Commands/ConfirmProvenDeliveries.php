<?php

namespace App\Console\Commands;

use App\Services\OrderFulfilmentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:confirm-deliveries')]
#[Description('Confirm orders whose delivery proof the customer did not dispute in time')]
class ConfirmProvenDeliveries extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(OrderFulfilmentService $fulfilment): int
    {
        $confirmed = $fulfilment->confirmProvenDeliveries();

        $this->components->info("Confirmed {$confirmed} deliveries from designer proof.");

        return self::SUCCESS;
    }
}
