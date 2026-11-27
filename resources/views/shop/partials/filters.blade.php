<form action="{{ route('home') }}" method="GET" class="space-y-6">
    <input type="hidden" name="q" value="{{ $filters['q'] }}" />
    <input type="hidden" name="sort" value="{{ $filters['sort'] }}" />

    <div>
        <label for="{{ $prefix }}-category" class="text-sm font-semibold text-[#332b27]">Category</label>
        <select id="{{ $prefix }}-category" name="category" class="mt-2 w-full appearance-none rounded-xl border border-black/15 bg-white px-4 py-3 text-sm text-[#201c1a] outline-none focus:border-[#70263d] focus:ring-2 focus:ring-[#70263d]/15">
            <option value="">All categories</option>
            @foreach ($categories as $category)<option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>@endforeach
        </select>
    </div>

    <div>
        <p class="text-sm font-semibold text-[#332b27]">Product type</p>
        <div class="mt-3 space-y-2 text-sm">
            <label class="flex items-center gap-3"><input type="radio" name="type" value="" @checked($filters['type'] === '') class="text-[#70263d] focus:ring-[#70263d]" /> All products</label>
            <label class="flex items-center gap-3"><input type="radio" name="type" value="ready_to_wear" @checked($filters['type'] === 'ready_to_wear') class="text-[#70263d] focus:ring-[#70263d]" /> Ready-to-wear</label>
            <label class="flex items-center gap-3"><input type="radio" name="type" value="made_to_order" @checked($filters['type'] === 'made_to_order') class="text-[#70263d] focus:ring-[#70263d]" /> Made-to-order</label>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div><label for="{{ $prefix }}-size" class="text-sm font-semibold text-[#332b27]">Size</label><select id="{{ $prefix }}-size" name="size" class="mt-2 w-full appearance-none rounded-xl border border-black/15 bg-white px-3 py-3 text-sm"><option value="">Any</option>@foreach ($sizes as $size)<option value="{{ $size }}" @selected($filters['size'] === $size)>{{ $size }}</option>@endforeach</select></div>
        <div><label for="{{ $prefix }}-colour" class="text-sm font-semibold text-[#332b27]">Colour</label><select id="{{ $prefix }}-colour" name="color" class="mt-2 w-full appearance-none rounded-xl border border-black/15 bg-white px-3 py-3 text-sm"><option value="">Any</option>@foreach ($colours as $colour)<option value="{{ $colour->color_name }}" @selected($filters['color'] === $colour->color_name)>{{ $colour->color_name }}</option>@endforeach</select></div>
    </div>

    <div>
        <p class="text-sm font-semibold text-[#332b27]">Price range</p>
        <div class="mt-2 grid grid-cols-2 gap-3">
            <input name="min_price" value="{{ $filters['min_price'] }}" type="number" min="0" placeholder="Min ₦" class="w-full rounded-xl border border-black/15 bg-white px-3 py-3 text-sm" />
            <input name="max_price" value="{{ $filters['max_price'] }}" type="number" min="0" placeholder="Max ₦" class="w-full rounded-xl border border-black/15 bg-white px-3 py-3 text-sm" />
        </div>
    </div>

    <label class="flex items-center gap-3 text-sm font-medium"><input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock']) class="rounded text-[#70263d] focus:ring-[#70263d]" /> Show available products only</label>

    <div class="grid grid-cols-2 gap-3">
        <button type="submit" class="rounded-xl bg-[#201c1a] px-4 py-3 text-sm font-semibold text-white">Apply filters</button>
        <a href="{{ route('home') }}" class="rounded-xl border border-black/15 px-4 py-3 text-center text-sm font-semibold">Clear</a>
    </div>
</form>
