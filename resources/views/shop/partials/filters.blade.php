<form action="{{ route('home') }}" method="GET" class="space-y-6">
    <input type="hidden" name="q" value="{{ $filters['q'] }}" />
    <input type="hidden" name="sort" value="{{ $filters['sort'] }}" />

    <div>
        <label for="{{ $prefix }}-category" class="text-sm font-semibold text-asonex-charcoal">Category</label>
        <select id="{{ $prefix }}-category" name="category" class="mt-2 designer-input">
            <option value="">All categories</option>
            @foreach ($categories as $category)<option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>@endforeach
        </select>
    </div>

    <div>
        <p class="text-sm font-semibold text-asonex-charcoal">Product type</p>
        <div class="mt-1 text-sm">
            <label class="flex min-h-10 items-center gap-3"><input type="radio" name="type" value="" @checked($filters['type'] === '') class="accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /> All products</label>
            <label class="flex min-h-10 items-center gap-3"><input type="radio" name="type" value="ready_to_wear" @checked($filters['type'] === 'ready_to_wear') class="accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /> Ready-to-wear</label>
            <label class="flex min-h-10 items-center gap-3"><input type="radio" name="type" value="made_to_order" @checked($filters['type'] === 'made_to_order') class="accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /> Made-to-order</label>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div><label for="{{ $prefix }}-size" class="text-sm font-semibold text-asonex-charcoal">Size</label><select id="{{ $prefix }}-size" name="size" class="mt-2 designer-input"><option value="">Any</option>@foreach ($sizes as $size)<option value="{{ $size }}" @selected($filters['size'] === $size)>{{ $size }}</option>@endforeach</select></div>
        <div><label for="{{ $prefix }}-colour" class="text-sm font-semibold text-asonex-charcoal">Colour</label><select id="{{ $prefix }}-colour" name="color" class="mt-2 designer-input"><option value="">Any</option>@foreach ($colours as $colour)<option value="{{ $colour->color_name }}" @selected($filters['color'] === $colour->color_name)>{{ $colour->color_name }}</option>@endforeach</select></div>
    </div>

    <div>
        <p class="text-sm font-semibold text-asonex-charcoal">Price range</p>
        <div class="mt-2 grid grid-cols-2 gap-3">
            <input name="min_price" aria-label="Lowest price in naira" value="{{ $filters['min_price'] }}" type="number" min="0" placeholder="Min ₦" class="designer-input" />
            <input name="max_price" aria-label="Highest price in naira" value="{{ $filters['max_price'] }}" type="number" min="0" placeholder="Max ₦" class="designer-input" />
        </div>
    </div>

    <label class="flex min-h-10 items-center gap-3 text-sm font-medium"><input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock']) class="rounded accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /> Show available products only</label>

    <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3">
        <button type="submit" class="designer-button whitespace-nowrap px-4">Apply filters</button>
        <a href="{{ route('home') }}" class="designer-button-outline px-4">Clear</a>
    </div>
</form>
