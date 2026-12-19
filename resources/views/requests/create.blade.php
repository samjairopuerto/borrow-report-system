<x-layout title="New request">
    <h1>New borrow request</h1>
    @if ($items->isEmpty())
        <p class="card">Your selection is empty. <a class="link" href="{{ route('catalog') }}">Browse the catalog</a>.</p>
    @else
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Item</th><th>Category</th><th>Quantity</th><th></th></tr></thead>
            <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->name }} <span class="text-slate-500">{{ $item->asset_tag }}</span></td>
                    <td>{{ $item->category->name }}@if ($item->category->requires_approval) <x-badge value="needs approval" />@endif</td>
                    <td><input form="request-form" class="input w-24" type="number" name="quantities[{{ $item->id }}]" min="1" max="{{ $item->quantity_total }}" value="{{ old("quantities.{$item->id}", $cart[$item->id]) }}" @readonly($item->isSerialized()) aria-label="Quantity of {{ $item->name }}"></td>
                    <td class="text-right"><form method="POST" action="{{ route('cart.remove', $item->id) }}">@csrf @method('DELETE')<button class="btn btn-danger">Remove</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>

        <form id="request-form" method="POST" action="{{ route('requests.store') }}" class="card grid gap-3 md:grid-cols-2">
            @csrf
            <x-field name="pickup_date" type="date" label="Pickup date" :value="today()->toDateString()" :min="today()->toDateString()" :max="$maxDate" required />
            <x-field name="due_date" type="date" label="Return date (max {{ $maxDays }} days)" :value="$defaultDue" :min="today()->toDateString()" required />
            <label class="block md:col-span-2"><span class="label">Purpose</span><textarea name="purpose" class="input" rows="3" required maxlength="1000">{{ old('purpose') }}</textarea></label>
            <div class="md:col-span-2"><button class="btn btn-primary">Submit request</button></div>
        </form>
    @endif
</x-layout>
