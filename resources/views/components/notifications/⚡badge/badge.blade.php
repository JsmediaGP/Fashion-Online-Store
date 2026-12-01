<span wire:poll.60s.visible @class(['inline-flex', 'absolute right-1 top-1' => $floating])>
    @if ($this->count > 0)
        <span class="inline-flex min-w-4 items-center justify-center rounded-full bg-asonex-wine px-1 text-[0.65rem] font-bold leading-4 text-white">
            {{ $this->count > 99 ? '99+' : $this->count }}<span class="sr-only"> unread notifications</span>
        </span>
    @endif
</span>
