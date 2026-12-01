<?php

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\AccountModerationService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Users')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = '';

    #[Url]
    public string $status = '';

    #[Locked]
    public ?int $suspendingId = null;

    public string $reason = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function confirmSuspension(int $userId): void
    {
        $this->suspendingId = User::query()->findOrFail($userId)->id;
        $this->reset('reason');
        $this->resetValidation();
        Flux::modal('suspend-user')->show();
    }

    public function suspend(AccountModerationService $moderation): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);
        $user = User::query()->findOrFail($this->suspendingId);
        $moderation->suspend($user, Auth::user(), $this->reason);

        $this->reset('suspendingId', 'reason');
        Flux::modal('suspend-user')->close();
        Flux::toast(variant: 'success', text: $user->name.' has been suspended.');
    }

    public function reactivate(int $userId, AccountModerationService $moderation): void
    {
        $user = User::query()->findOrFail($userId);
        $moderation->reactivate($user, Auth::user());
        Flux::toast(variant: 'success', text: $user->name.' can sign in again.');
    }

    public function suspendingUser(): ?User
    {
        return $this->suspendingId ? User::query()->with('designerProfile')->find($this->suspendingId) : null;
    }

    public function openDesignerOrders(User $user): int
    {
        return $user->designerProfile?->orders()->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])->count() ?? 0;
    }

    public function users(): LengthAwarePaginator
    {
        return User::query()
            ->with('designerProfile:id,user_id,brand_name')
            ->withCount('orders')
            ->when(UserRole::tryFrom($this->role), fn ($query, UserRole $role) => $query->where('role', $role))
            ->when(AccountStatus::tryFrom($this->status), fn ($query, AccountStatus $status) => $query->where('status', $status))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('phone', 'like', $search)
                    ->orWhereHas('designerProfile', fn ($query) => $query->where('brand_name', 'like', $search)));
            })
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php
    $users = $this->users();
    $suspendingUser = $this->suspendingUser();
@endphp

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Marketplace operations</p>
        <h1 class="designer-page-title">Users</h1>
        <p class="designer-page-copy">Find any account, and suspend or reactivate it when needed.</p>
    </header>

    @error('reason')
        @unless ($suspendingUser)<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $message }}</div>@endunless
    @enderror

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[1fr_11rem_11rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search name, email, phone or brand" aria-label="Search users" clearable />
            <flux:select wire:model.live="role" aria-label="Filter by role">
                <flux:select.option value="">All roles</flux:select.option>
                @foreach (UserRole::cases() as $roleOption)<flux:select.option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</flux:select.option>@endforeach
            </flux:select>
            <flux:select wire:model.live="status" aria-label="Filter by status">
                <flux:select.option value="">All statuses</flux:select.option>
                @foreach (AccountStatus::cases() as $statusOption)<flux:select.option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        @if ($users->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.users class="size-6" /></span>
                <p class="designer-section-title mt-4 !text-xl">No users found</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Try another search or clear the filters.</p>
            </div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($users as $user)
                    <div wire:key="user-{{ $user->id }}" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-semibold text-asonex-charcoal dark:text-white">{{ $user->name }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold bg-asonex-ivory text-asonex-wine dark:bg-white/10 dark:text-asonex-gold">{{ $user->role->label() }}</span>
                                @if ($user->status !== AccountStatus::Active)<span class="rounded-full px-2.5 py-1 text-xs font-bold bg-red-100 text-red-800">{{ $user->status->label() }}</span>@endif
                                @unless ($user->email_verified_at)<span class="rounded-full px-2.5 py-1 text-xs font-bold bg-amber-100 text-amber-900">Email not verified</span>@endunless
                            </div>
                            <p class="mt-1 break-words text-sm text-zinc-500 dark:text-zinc-400">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</p>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">@if ($user->designerProfile){{ $user->designerProfile->brand_name }} · @endif{{ $user->orders_count }} {{ str('order')->plural($user->orders_count) }} · Joined {{ $user->created_at->format('d M Y') }}</p>
                            @if ($user->suspension_reason)<p class="mt-2 text-sm text-red-700 dark:text-red-300">Reason: {{ $user->suspension_reason }}</p>@endif
                        </div>
                        <div class="shrink-0">
                            @if ($user->status === AccountStatus::Suspended)
                                <button type="button" wire:click="reactivate({{ $user->id }})" wire:confirm="Let this user sign in again?" wire:loading.attr="disabled" class="designer-button-outline">Reactivate</button>
                            @elseif ($user->status === AccountStatus::Active && $user->role !== UserRole::Administrator && ! $user->is(auth()->user()))
                                <button type="button" wire:click="confirmSuspension({{ $user->id }})" class="designer-button-danger">Suspend</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($users->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $users->links() }}</div>@endif
        @endif
    </section>

    <flux:modal name="suspend-user" class="!min-w-0 w-[calc(100%-2rem)] max-w-lg">
        <form wire:submit="suspend" class="space-y-5">
            <div>
                <h2 class="designer-section-title">Suspend {{ $suspendingUser?->name }}</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">They will be signed out and emailed this reason.@if ($suspendingUser?->designerProfile) Their storefront and products will also be hidden.@endif</p>
                @if ($suspendingUser && ($openOrders = $this->openDesignerOrders($suspendingUser)) > 0)
                    <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-900">This designer has {{ $openOrders }} open {{ str('order')->plural($openOrders) }} that will need support.</p>
                @endif
            </div>
            <flux:textarea wire:model="reason" label="Reason" rows="4" maxlength="1000" required />
            <div class="flex justify-end gap-3">
                <flux:modal.close><button type="button" class="designer-button-outline">Cancel</button></flux:modal.close>
                <button type="submit" wire:loading.attr="disabled" class="designer-button-danger">Suspend account</button>
            </div>
        </form>
    </flux:modal>
</div>
