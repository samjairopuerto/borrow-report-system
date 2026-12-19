<x-layout :title="$item->name">
    <div class="flex flex-wrap items-center gap-3"><h1>{{ $item->name }}</h1><x-badge :value="$item->status" /></div>
    <div class="card grid gap-2 text-sm md:grid-cols-2">
        <div><b>Asset tag:</b> {{ $item->asset_tag }}</div>
        <div><b>Serial:</b> {{ $item->serial_number ?: '—' }}</div>
        <div><b>Brand / model:</b> {{ $item->brand_model ?: '—' }}</div>
        <div><b>Category:</b> {{ $item->category->name }} ({{ $item->category->requires_approval ? 'approval needed' : 'low risk' }})</div>
        <div><b>Location:</b> {{ $item->location ?: '—' }}</div>
        <div><b>Free today:</b> {{ $free }} of {{ $item->quantity_total }}</div>
        <div><b>Accessories:</b> {{ implode(', ', $item->accessories ?? []) ?: '—' }}</div>
        <div><b>Condition:</b> {{ $item->condition_notes ?: '—' }}</div>
    </div>
    <div class="flex gap-2">
        @if ($free > 0 || ! $item->status->isUnloanable())
            <form method="POST" action="{{ route('cart.add', $item) }}">@csrf<button class="btn btn-primary">Add to request</button></form>
        @endif
        @if (auth()->user()->isStaff())<a class="btn" href="{{ route('items.edit', $item) }}">Manage item</a>@endif
    </div>

    <h2>Booked dates</h2>
    <ul class="card text-sm">
        @forelse ($bookings as $b)
            <li>{{ $b->request->pickup_date->format('M j') }} → {{ $b->request->due_date->format('M j, Y') }}@if ($b->quantity > 1) · {{ $b->quantity }} units @endif @if (auth()->user()->isStaff()) · {{ $b->request->borrower->name }} (<a class="link" href="{{ route('requests.show', $b->borrow_request_id) }}">#{{ $b->borrow_request_id }}</a>)@endif</li>
        @empty
            <li class="text-slate-500">No upcoming bookings.</li>
        @endforelse
    </ul>

    @if ($history->isNotEmpty())
        <h2>Loan history</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Borrower</th><th>Out</th><th>Returned</th><th>Return condition</th></tr></thead>
            <tbody>@foreach ($history as $h)<tr><td>{{ $h->request->borrower->name }}</td><td>{{ $h->checked_out_at->format('M j, Y') }}</td><td>{{ $h->returned_at?->format('M j, Y') ?? '—' }}</td><td>{{ $h->return_condition }}</td></tr>@endforeach</tbody>
        </table></div>
    @endif
</x-layout>
