<?php

namespace App\Contracts;

use App\Models\Refund;
use App\Payments\RefundResult;

interface RefundGateway
{
    public function send(Refund $refund): RefundResult;

    public function verify(Refund $refund): RefundResult;
}
