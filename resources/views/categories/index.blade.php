<x-layout title="Categories">
    <h1>Categories</h1>
    @foreach ($categories->concat([new \App\Models\Category(['default_loan_days' => 3, 'requires_approval' => true])]) as $c)
        <div class="card space-y-2">
            <h2>{{ $c->exists ? $c->name : 'New category' }} @if ($c->exists)<span class="text-sm font-normal text-slate-500">{{ $c->items_count }} item(s)</span>@endif</h2>
            <form method="POST" action="{{ $c->exists ? route('categories.update', $c) : route('categories.store') }}" class="grid gap-3 md:grid-cols-[1fr_2fr_auto_auto_auto] md:items-end">
                @csrf @if ($c->exists) @method('PUT') @endif
                <label><span class="label">Name</span><input class="input" name="name" value="{{ $c->name }}" required></label>
                <label><span class="label">Description</span><input class="input" name="description" value="{{ $c->description }}"></label>
                <label><span class="label">Default days</span><input class="input w-24" type="number" min="1" name="default_loan_days" value="{{ $c->default_loan_days }}" required></label>
                <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="requires_approval" value="1" @checked($c->requires_approval)> Needs approval</label>
                <button class="btn btn-primary">{{ $c->exists ? 'Save' : 'Add' }}</button>
            </form>
            @if ($c->exists && ! $c->items_count)
                <form method="POST" action="{{ route('categories.destroy', $c) }}">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form>
            @endif
        </div>
    @endforeach
</x-layout>
