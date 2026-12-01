<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="max-sm:!p-4">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
