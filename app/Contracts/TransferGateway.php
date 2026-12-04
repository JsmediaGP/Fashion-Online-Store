<?php

namespace App\Contracts;

use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use App\Payments\TransferResult;

interface TransferGateway
{
    public function createRecipient(DesignerPayoutAccount $account): string;

    public function send(DesignerPayout $payout, string $recipientCode): TransferResult;

    public function verify(DesignerPayout $payout): TransferResult;
}
