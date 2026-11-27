<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Payments\PaymentInitialization;
use App\Payments\PaymentVerification;

interface PaymentGateway
{
    public function initialize(Order $order, PaymentTransaction $payment): PaymentInitialization;

    public function verify(string $reference): PaymentVerification;
}
