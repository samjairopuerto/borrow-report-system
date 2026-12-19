<x-layout title="Catalog">
    <h1>Catalog</h1>

    <form method="GET" class="card grid gap-3 md:grid-cols-4">
        <x-field name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Name, asset tag, serial, category" />
        <label class="block"><span class="label">Category</span>
            <select name="category" class="input"><option value="">All</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></label>
        <label class="block"><span class="label">Location</span>
            <select name="location" class="input"><option value="">All</option>
                @foreach ($locations as $l)<option @selected(($filters['location'] ?? '') === $l)>{{ $l }}</option>@endforeach
            </select></label>
        <label class="block"><span class="label">Availability</span>
            <select name="availability" class="input"><option value="">All</option>
                <option value="available" @selected(($filters['availability'] ?? '') === 'available')>Available</option>
                <option value="unavailable" @selected(($filters['availability'] ?? '') === 'unavailable')>Unavailable</option>
            </select></label>
        <x-field name="from" type="date" label="From" :value="$from" :min="today()->toDateString()" />
        <x-field name="to" type="date" label="To" :value="$to" :min="today()->toDateString()" />
        <div class="flex items-end gap-2 md:col-span-2"><button class="btn btn-primary">Search</button><a class="btn" href="{{ route('catalog') }}">Clear</a></div>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($items as $item)
            <article class="card flex flex-col gap-2">
                <div class="flex items-start justify-between gap-2">
                    <a class="font-semibold hover:underline" href="{{ route('catalog.show', $item) }}">{{ $item->name }}</a>
                    @if ($item->status->isUnloanable())
                        <x-badge :value="$item->status" />
                    @elseif ($item->free > 0)
                        <x-badge value="available" />
                    @else
                        <x-badge :value="$item->status === \App\Enums\ItemStatus::CheckedOut ? $item->status : \App\Enums\ItemStatus::Reserved" />
                    @endif
                </div>
                <div class="text-sm text-slate-600">{{ $item->brand_model }}</div>
                <div class="text-xs text-slate-500">{{ $item->asset_tag }} · {{ $item->category->name }} · {{ $item->location }}</div>
                @unless ($item->isSerialized())<div class="text-sm">{{ $item->free }} of {{ $item->quantity_total }} free</div>@endunless
                <div class="mt-auto pt-2">
                    @if ($item->free > 0 && ! (isset($cart[$item->id]) && $item->isSerialized()))
                        <form method="POST" action="{{ route('cart.add', $item) }}">@csrf<button class="btn w-full">Add to request</button></form>
                    @else
                        <span class="text-sm text-slate-500">{{ isset($cart[$item->id]) ? 'In your selection' : 'Not free for these dates' }}</span>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-slate-500">No items match.</p>
        @endforelse
    </div>
    {{ $items->links() }}
</x-layout>
