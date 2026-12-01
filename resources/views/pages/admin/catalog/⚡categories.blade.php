<?php

use App\Models\Category;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Product categories')] class extends Component {
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public int|string $sort_order = 0;
    public bool $is_active = true;

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('categories', 'name')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
        ]);

        $category = $this->editingId ? Category::findOrFail($this->editingId) : new Category;
        $category->fill($data);
        $category->slug = $this->uniqueSlug($this->name, $category->id);
        $isNew = ! $category->exists;
        $category->save();
        app(AuditLogger::class)->record(Auth::user(), $isNew ? 'category.created' : 'category.updated', $category, ['name' => $category->name]);

        $this->resetForm();
        Flux::toast(variant: 'success', text: 'Category saved.');
    }

    public function edit(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->sort_order = $category->sort_order;
        $this->is_active = $category->is_active;
        $this->resetValidation();
    }

    public function toggleActive(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $category->update(['is_active' => ! $category->is_active]);
        app(AuditLogger::class)->record(Auth::user(), $category->is_active ? 'category.activated' : 'category.hidden', $category, ['name' => $category->name]);
        Flux::toast(variant: 'success', text: $category->is_active ? 'Category activated.' : 'Category hidden.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'description']);
        $this->sort_order = 0;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function categories()
    {
        return Category::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();
    }

    private function uniqueSlug(string $name, ?int $exceptId): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (Category::query()->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}; ?>

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Catalogue setup</p>
        <h1 class="designer-page-title">Product categories</h1>
        <p class="designer-page-copy">Control how designers organise products and how customers browse.</p>
    </header>

    <div class="grid gap-8 lg:grid-cols-[22rem_1fr]">
        <form wire:submit="save" class="designer-panel h-fit p-6">
            <h2 class="designer-section-title">{{ $editingId ? 'Edit category' : 'New category' }}</h2>
            <div class="mt-6 space-y-5">
                <flux:input wire:model="name" label="Category name" placeholder="e.g. Womenswear" required />
                <flux:textarea wire:model="description" label="Description" rows="4" maxlength="500" />
                <flux:input wire:model="sort_order" label="Display order" type="number" min="0" max="999" />
                <flux:checkbox wire:model="is_active" label="Visible to designers" />
            </div>
            <div class="mt-7 flex gap-3">
                <flux:button type="submit" variant="primary">{{ $editingId ? 'Update category' : 'Add category' }}</flux:button>
                @if ($editingId)<flux:button wire:click="resetForm" type="button" variant="ghost">Cancel</flux:button>@endif
            </div>
        </form>

        <section class="designer-panel overflow-hidden">
            <div class="border-b border-asonex-gold/15 px-6 py-5">
                <h2 class="designer-section-title">Marketplace taxonomy</h2>
            </div>
            <div class="divide-y divide-asonex-gold/15">
                @forelse ($this->categories() as $category)
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div>
                            <div class="flex items-center gap-3">
                                <h3 class="font-semibold text-asonex-charcoal dark:text-white">{{ $category->name }}</h3>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-zinc-100 text-zinc-600' }}">{{ $category->is_active ? 'Active' : 'Hidden' }}</span>
                            </div>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $category->description ?: 'No description' }} · {{ $category->products_count }} products</p>
                        </div>
                        <div class="flex gap-2">
                            <flux:button wire:click="edit({{ $category->id }})" size="sm" variant="ghost">Edit</flux:button>
                            <flux:button wire:click="toggleActive({{ $category->id }})" size="sm" variant="filled">{{ $category->is_active ? 'Hide' : 'Activate' }}</flux:button>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-16 text-center text-sm text-zinc-500 dark:text-zinc-400">No categories yet. Add the first one to begin the catalogue.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
