@props(['requests', 'empty', 'action' => null])
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>#</th><th>Borrower</th><th>Items</th><th>Pickup → due</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($requests as $r)
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->borrower->name }}</td>
                <td>{{ $r->lines->map(fn ($l) => $l->item->name.($l->quantity > 1 ? " × {$l->quantity}" : ''))->join(', ') }}</td>
                <td class="whitespace-nowrap">{{ $r->pickup_date->format('M j') }} → {{ $r->due_date->format('M j, Y') }}</td>
                <td><x-badge :value="$r->status" /></td>
                <td class="whitespace-nowrap text-right">
                    @if ($action === 'checkout' && $r->pickup_date->lte(today()) && auth()->user()->isStaff())
                        <a class="link" href="{{ route('checkout.create', $r) }}">Check out</a> ·
                    @endif
                    <a class="link" href="{{ route('requests.show', $r) }}">{{ $action === 'review' && auth()->user()->isStaff() ? 'Review' : 'View' }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-slate-500">{{ $empty }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
