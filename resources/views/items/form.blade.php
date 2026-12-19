<x-layout :title="$item->exists ? 'Manage item' : 'Add item'">
    <h1>{{ $item->exists ? "Manage {$item->asset_tag}" : 'Add item' }}</h1>
    <form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="card grid gap-3 md:grid-cols-2">
        @csrf @if ($item->exists) @method('PUT') @endif
        <label class="block"><span class="label">Category</span><select class="input" name="category_id" required>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
        <label class="block"><span class="label">Tracking</span><select class="input" name="tracking">
            @foreach (\App\Enums\TrackingType::cases() as $t)<option value="{{ $t->value }}" @selected(old('tracking', $item->tracking->value) === $t->value)>{{ $t->label() }}</option>@endforeach</select></label>
        <x-field name="asset_tag" label="Asset tag" :value="$item->asset_tag" required />
        <x-field name="serial_number" label="Serial number" :value="$item->serial_number" />
        <x-field name="name" label="Name" :value="$item->name" required />
        <x-field name="brand_model" label="Brand / model" :value="$item->brand_model" />
        <x-field name="location" label="Location" :value="$item->location" />
        <x-field name="quantity_total" type="number" label="Total units (1 for serialized)" :value="$item->quantity_total" min="0" required />
        <x-field name="accessories" label="Accessories (comma separated)" :value="implode(', ', $item->accessories ?? [])" />
        <label class="block md:col-span-2"><span class="label">Condition notes</span><textarea class="input" name="condition_notes" rows="2">{{ old('condition_notes', $item->condition_notes) }}</textarea></label>
        <div class="md:col-span-2"><button class="btn btn-primary">Save</button></div>
    </form>

    @if ($item->exists)
        <form method="POST" action="{{ route('items.status', $item) }}" class="card flex flex-wrap items-end gap-3">
            @csrf
            <div><span class="label">Current status</span><x-badge :value="$item->status" /></div>
            <label class="block"><span class="label">Change to</span><select class="input" name="status">
                @foreach (\App\Enums\ItemStatus::manual() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></label>
            <label class="block grow"><span class="label">Reason</span><input class="input" name="notes" required></label>
            <button class="btn">Update status</button>
        </form>
        <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Remove this item? Items with loan history are retired instead.')">
            @csrf @method('DELETE')<button class="btn btn-danger">Remove item</button>
        </form>
    @endif
</x-layout>
