<?php

namespace App\Console\Commands;

use App\Services\OrderIssueService;
use App\Services\ReportWindowService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:process-issues')]
#[Description('Send report reminders, release finished report periods and move overdue cases on')]
class ProcessOrderIssues extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ReportWindowService $reportWindows, OrderIssueService $issues): int
    {
        $reportWindows->startMissing();
        $reminded = $reportWindows->sendReminders();
        $closed = $reportWindows->closeExpired();
        $reportWindows->settleFinished();
        $overdue = $issues->processOverdue();

        $this->components->info("Sent {$reminded} reminders, closed {$closed} report periods and updated {$overdue} overdue cases.");

        return self::SUCCESS;
    }
}
