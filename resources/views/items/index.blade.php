<x-layout title="Inventory">
    <div class="flex items-center justify-between"><h1>Inventory</h1><a class="btn btn-primary" href="{{ route('items.create') }}">Add item</a></div>
    <form method="GET" class="flex flex-wrap gap-2">
        <input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="Name, tag, serial, category" aria-label="Search">
        <select class="input max-w-44" name="status" aria-label="Status"><option value="">All statuses</option>
            @foreach (\App\Enums\ItemStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
        </select>
        <button class="btn">Filter</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Tag</th><th>Name</th><th>Category</th><th>Units</th><th>Location</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr><td>{{ $item->asset_tag }}</td><td><a class="link" href="{{ route('catalog.show', $item) }}">{{ $item->name }}</a></td><td>{{ $item->category->name }}</td><td>{{ $item->quantity_total }}</td><td>{{ $item->location }}</td><td><x-badge :value="$item->status" /></td><td class="text-right"><a class="link" href="{{ route('items.edit', $item) }}">Manage</a></td></tr>
        @empty
            <tr><td colspan="7" class="text-slate-500">No items found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $items->links() }}
</x-layout>
