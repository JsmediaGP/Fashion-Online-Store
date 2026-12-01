<?php

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Products')] class extends Component
{
    #[Url(history: true)]
    public string $status = 'all';

    public function mount(): void
    {
        $this->normaliseStatus();
    }

    public function updatedStatus(): void
    {
        $this->normaliseStatus();
    }

    #[Computed]
    public function products(): Collection
    {
        return Auth::user()->designerProfile->products()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withSum('paidOrderItems as sold_count', 'quantity')
            ->with(['category', 'primaryImage', 'variants'])
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->latest()
            ->get();
    }

    #[Computed]
    public function statusCounts(): array
    {
        $counts = Auth::user()->designerProfile->products()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'all' => (int) $counts->sum(),
            'draft' => (int) ($counts[ProductStatus::Draft->value] ?? 0),
            'published' => (int) ($counts[ProductStatus::Published->value] ?? 0),
            'archived' => (int) ($counts[ProductStatus::Archived->value] ?? 0),
            'taken_down' => (int) ($counts[ProductStatus::TakenDown->value] ?? 0),
        ];
    }

    #[Computed]
    public function filters(): array
    {
        return [
            'all' => 'All products',
            'draft' => 'Drafts',
            'published' => 'Published',
            'archived' => 'Archived',
            'taken_down' => 'Taken down',
        ];
    }

    private function normaliseStatus(): void
    {
        if (! in_array($this->status, ['all', 'draft', 'published', 'archived', 'taken_down'], true)) {
            $this->status = 'all';
        }
    }
};
