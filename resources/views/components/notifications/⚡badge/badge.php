<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public bool $floating = false;

    #[Computed]
    public function count(): int
    {
        return Auth::user()?->unreadNotifications()->count() ?? 0;
    }

    #[On('notifications-changed')]
    public function refreshCount(): void
    {
        unset($this->count);
    }
};
