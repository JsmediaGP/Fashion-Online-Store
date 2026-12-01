<?php

use App\Services\NotificationLink;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public const PREVIEW_LIMIT = 6;

    public bool $loaded = false;

    private NotificationLink $links;

    public function boot(NotificationLink $links): void
    {
        $this->links = $links;
    }

    #[On('notifications-opened')]
    public function load(): void
    {
        $this->loaded = true;
        unset($this->notifications, $this->unreadCount);
    }

    /** @return Collection<int, DatabaseNotification> */
    #[Computed]
    public function notifications(): Collection
    {
        return $this->loaded
            ? Auth::user()->notifications()->limit(self::PREVIEW_LIMIT)->get()
            : collect();
    }

    #[Computed]
    public function unreadCount(): int
    {
        return $this->loaded ? Auth::user()->unreadNotifications()->count() : 0;
    }

    public function open(string $notificationId): void
    {
        $notification = Auth::user()->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->markAsRead();

        $this->redirect($this->links->path($notification->data) ?? route('account.notifications.index', absolute: false));
    }

    public function markAllRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
        unset($this->notifications, $this->unreadCount);

        $this->dispatch('notifications-changed');
    }
};
