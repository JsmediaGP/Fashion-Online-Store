<?php

use App\Models\SupportMessage;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Messages')] class extends Component {
    use WithPagination;

    #[Url]
    public string $show = 'open';

    #[Url]
    public string $search = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['show', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function close(int $id, AuditLogger $audit): void
    {
        $message = SupportMessage::query()->whereNull('closed_at')->findOrFail($id);
        $message->update(['closed_at' => now(), 'closed_by_user_id' => Auth::id()]);
        $audit->record(Auth::user(), 'support_message.closed', $message);
        Flux::toast(variant: 'success', text: "{$message->reference} closed.");
    }

    public function reopen(int $id): void
    {
        SupportMessage::query()->findOrFail($id)->update(['closed_at' => null, 'closed_by_user_id' => null]);
    }

    public function messages(): LengthAwarePaginator
    {
        return SupportMessage::query()
            ->with('closedBy:id,name')
            ->when($this->show === 'open', fn ($query) => $query->whereNull('closed_at'))
            ->when($this->show === 'closed', fn ($query) => $query->whereNotNull('closed_at'))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query->where('reference', 'like', $search)->orWhere('email', 'like', $search)->orWhere('name', 'like', $search)->orWhere('order_reference', 'like', $search));
            })
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php($messages = $this->messages())

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Support</p>
        <h1 class="designer-page-title">Messages</h1>
        <p class="designer-page-copy">Messages sent from the contact page. Reply by email, then close them.</p>
    </header>

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[minmax(0,1fr)_12rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search name, email or reference" aria-label="Search messages" clearable />
            <flux:select wire:model.live="show" aria-label="Show messages"><flux:select.option value="open">Open</flux:select.option><flux:select.option value="closed">Closed</flux:select.option><flux:select.option value="all">All</flux:select.option></flux:select>
        </div>
        <div class="divide-y divide-asonex-gold/15">
            @forelse ($messages as $message)
                <article wire:key="message-{{ $message->id }}" class="p-5 sm:p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><h2 class="font-semibold break-words text-asonex-charcoal dark:text-white">{{ $message->name }}</h2><span class="rounded-full bg-asonex-ivory px-2.5 py-1 text-xs font-bold text-asonex-wine dark:bg-white/10 dark:text-asonex-gold">{{ $message->topic->label() }}</span></div>
                            <p class="mt-1 text-sm break-all text-zinc-500 dark:text-zinc-400">{{ $message->reference }} · {{ $message->email }}@if ($message->order_reference) · {{ $message->order_reference }}@endif · {{ $message->created_at->diffForHumans() }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-2">
                            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->reference) }}" class="designer-button-outline">Reply by email</a>
                            @if ($message->closed_at)
                                <button type="button" wire:click="reopen({{ $message->id }})" class="designer-button-outline">Reopen</button>
                            @else
                                <button type="button" wire:click="close({{ $message->id }})" wire:loading.attr="disabled" class="designer-button">Close</button>
                            @endif
                        </div>
                    </div>
                    <p class="mt-4 text-sm leading-6 whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $message->message }}</p>
                    @if ($message->closed_at)<p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">Closed {{ $message->closed_at->diffForHumans() }}@if ($message->closedBy) by {{ $message->closedBy->name }}@endif</p>@endif
                </article>
            @empty
                <p class="px-6 py-16 text-center text-sm text-zinc-500 dark:text-zinc-400">No messages here.</p>
            @endforelse
        </div>
        @if ($messages->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $messages->links() }}</div>@endif
    </section>
</div>
