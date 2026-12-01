<?php

namespace App\Services;

use App\Enums\CustomOrderAttention;
use App\Enums\CustomRequestStatus;
use App\Models\CustomRequest;
use App\Models\User;
use App\Notifications\CustomOrderReminder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomOrderMonitor
{
    private const IN_PRODUCTION = [CustomRequestStatus::Confirmed, CustomRequestStatus::InProduction, CustomRequestStatus::Fitting];

    private const WITH_DESIGNER = [CustomRequestStatus::Submitted, CustomRequestStatus::Reviewing, CustomRequestStatus::ChangesRequested, CustomRequestStatus::AwaitingDeliveryQuote];

    private const WITH_CUSTOMER = [CustomRequestStatus::QuoteSent, CustomRequestStatus::AwaitingPayment, CustomRequestStatus::Ready];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Find the requests that need attention for one reason.
     *
     * @return Builder<CustomRequest>
     */
    public function query(CustomOrderAttention $attention): Builder
    {
        $query = CustomRequest::query();

        match ($attention) {
            CustomOrderAttention::Late => $this->dueBetween($query, null, today()->subDay()),
            CustomOrderAttention::DueSoon => $this->dueBetween($query, today(), today()->addDays($this->days('due_soon_days'))),
            CustomOrderAttention::ProductionQuiet => $this->quietSince($query, self::IN_PRODUCTION, 'production_update_days', 'designer', withUpdates: true),
            CustomOrderAttention::WaitingForDesigner => $this->quietSince($query, self::WITH_DESIGNER, 'designer_reply_days', 'designer'),
            CustomOrderAttention::WaitingForCustomer => $this->quietSince($query, self::WITH_CUSTOMER, 'customer_reply_days', 'customer'),
        };

        return $query;
    }

    /**
     * Find every request that is late or stuck.
     *
     * @return Builder<CustomRequest>
     */
    public function needingAttention(): Builder
    {
        return CustomRequest::query()->where(function (Builder $query): void {
            foreach (CustomOrderAttention::cases() as $attention) {
                if ($attention !== CustomOrderAttention::DueSoon) {
                    $query->orWhereIn('id', $this->query($attention)->select('id'));
                }
            }
        });
    }

    /**
     * List the reasons each of the given requests needs attention, most urgent first.
     *
     * @param  list<int>  $ids
     * @return array<int, list<CustomOrderAttention>>
     */
    public function reasonsFor(array $ids): array
    {
        $reasons = array_fill_keys($ids, []);

        foreach (CustomOrderAttention::cases() as $attention) {
            foreach ($this->query($attention)->whereIn('id', $ids)->pluck('id') as $id) {
                $reasons[$id][] = $attention;
            }
        }

        return $reasons;
    }

    /**
     * Remind whoever the request is waiting for.
     */
    public function remind(CustomRequest $customRequest, User $actor): CustomOrderAttention
    {
        return DB::transaction(function () use ($customRequest, $actor): CustomOrderAttention {
            $locked = CustomRequest::query()->lockForUpdate()->findOrFail($customRequest->id);
            $attention = $this->reasonsFor([$locked->id])[$locked->id][0] ?? null;

            if ($attention === null) {
                throw ValidationException::withMessages(['reminder' => 'This request does not need a reminder.']);
            }

            if (! $this->canRemind($locked)) {
                throw ValidationException::withMessages(['reminder' => 'A reminder was already sent. Please wait before sending another.']);
            }

            $locked->update(['attention_reminder_sent_at' => now()]);
            $recipient = $attention->remindsCustomer() ? $locked->user : $locked->designerProfile->user;
            $recipient->notify(new CustomOrderReminder($locked->id, $locked->reference, $attention));
            $this->audit->record($actor, 'custom_request.reminder_sent', $locked, ['reason' => $attention->value, 'recipient' => $attention->remindsCustomer() ? 'customer' : 'designer']);

            return $attention;
        });
    }

    public function canRemind(CustomRequest $customRequest): bool
    {
        return $customRequest->attention_reminder_sent_at === null
            || $customRequest->attention_reminder_sent_at->addHours($this->days('reminder_hours'))->isPast();
    }

    /** @param Builder<CustomRequest> $query */
    private function dueBetween(Builder $query, ?CarbonImmutable $from, CarbonImmutable $until): void
    {
        $within = fn (Builder $query, string $column): Builder => $query
            ->when($from, fn (Builder $query, CarbonImmutable $from) => $query->whereDate($column, '>=', $from))
            ->whereDate($column, '<=', $until);

        $query->whereIn('status', self::IN_PRODUCTION)->where(fn (Builder $query) => $query
            ->whereHas('acceptedQuote', fn (Builder $query) => $within($query, 'expected_completion_date'))
            ->orWhere(fn (Builder $query) => $within($query, 'desired_date')
                ->whereDoesntHave('acceptedQuote', fn (Builder $query) => $query->whereNotNull('expected_completion_date'))));
    }

    /**
     * @param  Builder<CustomRequest>  $query
     * @param  list<CustomRequestStatus>  $statuses
     */
    private function quietSince(Builder $query, array $statuses, string $setting, string $party, bool $withUpdates = false): void
    {
        $cutoff = now()->subDays($this->days($setting));

        $query->whereIn('status', $statuses)
            ->where('status_changed_at', '<=', $cutoff)
            ->whereDoesntHave('messages', fn (Builder $query) => $query
                ->where('created_at', '>', $cutoff)
                ->where('user_id', $party === 'customer' ? '=' : '!=', DB::raw('custom_requests.user_id')))
            ->when($withUpdates, fn (Builder $query) => $query
                ->whereDoesntHave('productionUpdates', fn (Builder $query) => $query->where('created_at', '>', $cutoff))
                ->whereDoesntHave('fittingAppointments', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('created_at', '>', $cutoff)
                    ->orWhere('scheduled_at', '>', now()))));
    }

    private function days(string $setting): int
    {
        return (int) config("marketplace.custom_monitoring.{$setting}");
    }
}
