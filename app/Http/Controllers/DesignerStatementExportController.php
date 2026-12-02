<?php

namespace App\Http\Controllers;

use App\Models\DesignerLedgerEntry;
use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DesignerStatementExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->designerProfile()->firstOrFail();

        return CsvExport::download('asonex-statement-'.now()->toDateString().'.csv', ['Date', 'Description', 'Type', 'Amount (NGN)', 'Balance (NGN)'], $profile->ledgerEntries()->lazyById(500)->map(fn (DesignerLedgerEntry $entry): array => [
            $entry->created_at->toDateTimeString(), $entry->description, $entry->type->label(), CsvExport::naira($entry->amount_minor), CsvExport::naira($entry->balance_after_minor),
        ]));
    }
}
