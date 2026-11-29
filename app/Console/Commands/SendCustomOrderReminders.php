<?php

namespace App\Console\Commands;

use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\FittingStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\FittingAppointment;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('custom-orders:send-reminders')]
#[Description('Send due quote, fitting and custom-order deadline reminders')]
class SendCustomOrderReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredQuotes = $this->expireQuotes();
        $quoteReminders = $this->sendQuoteReminders();
        $fittingReminders = $this->sendFittingReminders();
        $deadlineReminders = $this->sendDeadlineReminders();

        $this->components->info("Expired {$expiredQuotes} quotes. Sent {$quoteReminders} quote, {$fittingReminders} fitting and {$deadlineReminders} deadline reminders.");

        return self::SUCCESS;
    }

    private function expireQuotes(): int
    {
        $expired = 0;

        CustomQuote::query()
            ->with(['customRequest.user', 'customRequest.designerProfile.user'])
            ->where('status', CustomQuoteStatus::Sent)
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($quotes) use (&$expired): void {
                foreach ($quotes as $quote) {
                    $customRequest = $quote->customRequest;
                    $quote->update(['status' => CustomQuoteStatus::Expired]);
                    if ($customRequest->status === CustomRequestStatus::QuoteSent) {
                        $customRequest->update(['status' => CustomRequestStatus::Reviewing]);
                    }
                    $customRequest->user->notify(new CustomRequestUpdated(
                        'Your custom quote expired',
                        "The quote for {$customRequest->reference} expired. The designer can send a revised quote.",
                        route('account.custom-requests.show', $customRequest),
                    ));
                    $customRequest->designerProfile->user->notify(new CustomRequestUpdated(
                        'Custom quote expired',
                        "Quote v{$quote->version} for {$customRequest->reference} expired and needs attention.",
                        route('designer.custom-requests.show', $customRequest),
                    ));
                    $expired++;
                }
            });

        return $expired;
    }

    private function sendQuoteReminders(): int
    {
        $sent = 0;

        CustomQuote::query()
            ->with('customRequest.user')
            ->where('status', CustomQuoteStatus::Sent)
            ->whereNull('reminder_sent_at')
            ->whereBetween('expires_at', [now(), now()->addDay()])
            ->chunkById(100, function ($quotes) use (&$sent): void {
                foreach ($quotes as $quote) {
                    $customRequest = $quote->customRequest;
                    $customRequest->user->notify(new CustomRequestUpdated(
                        'Your custom quote expires soon',
                        "The quote for {$customRequest->reference} expires {$quote->expires_at->diffForHumans()}.",
                        route('account.custom-requests.show', $customRequest),
                    ));
                    $quote->update(['reminder_sent_at' => now()]);
                    $sent++;
                }
            });

        return $sent;
    }

    private function sendFittingReminders(): int
    {
        $sent = 0;

        FittingAppointment::query()
            ->with(['customRequest.user', 'customRequest.designerProfile.user'])
            ->whereIn('status', [FittingStatus::Proposed, FittingStatus::Accepted])
            ->whereNull('reminder_sent_at')
            ->whereBetween('scheduled_at', [now(), now()->addDay()])
            ->chunkById(100, function ($appointments) use (&$sent): void {
                foreach ($appointments as $appointment) {
                    $customRequest = $appointment->customRequest;
                    $formattedTime = $appointment->scheduled_at->format('D, j M Y g:i A');
                    $customRequest->user->notify(new CustomRequestUpdated(
                        'Fitting reminder',
                        "Your fitting for {$customRequest->reference} is scheduled for {$formattedTime}.",
                        route('account.custom-requests.show', $customRequest),
                    ));
                    $customRequest->designerProfile->user->notify(new CustomRequestUpdated(
                        'Fitting reminder',
                        "The fitting for {$customRequest->reference} is scheduled for {$formattedTime}.",
                        route('designer.custom-requests.show', $customRequest),
                    ));
                    $appointment->update(['reminder_sent_at' => now()]);
                    $sent++;
                }
            });

        return $sent;
    }

    private function sendDeadlineReminders(): int
    {
        $sent = 0;

        CustomRequest::query()
            ->with(['user', 'designerProfile.user'])
            ->whereIn('status', [
                CustomRequestStatus::Confirmed,
                CustomRequestStatus::InProduction,
                CustomRequestStatus::Fitting,
            ])
            ->whereNull('deadline_reminder_sent_at')
            ->whereBetween('desired_date', [today()->toDateString(), today()->addDays(3)->toDateString()])
            ->chunkById(100, function ($customRequests) use (&$sent): void {
                foreach ($customRequests as $customRequest) {
                    $formattedDate = $customRequest->desired_date->format('D, j M Y');
                    $customRequest->user->notify(new CustomRequestUpdated(
                        'Custom-order deadline approaching',
                        "{$customRequest->reference} is due on {$formattedDate}.",
                        route('account.custom-requests.show', $customRequest),
                    ));
                    $customRequest->designerProfile->user->notify(new CustomRequestUpdated(
                        'Production deadline approaching',
                        "{$customRequest->reference} is due on {$formattedDate}.",
                        route('designer.custom-requests.show', $customRequest),
                    ));
                    $customRequest->update(['deadline_reminder_sent_at' => now()]);
                    $sent++;
                }
            });

        return $sent;
    }
}
