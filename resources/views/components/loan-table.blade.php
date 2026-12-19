@props(['lines', 'staff', 'empty'])
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Item</th>@if ($staff)<th>Borrower</th>@endif<th>Due</th><th></th></tr></thead>
        <tbody>
        @forelse ($lines as $line)
            <tr>
                <td>{{ $line->item->name }} <span class="text-slate-500">{{ $line->item->asset_tag }}@if ($line->quantity > 1) × {{ $line->quantity }}@endif</span></td>
                @if ($staff)<td>{{ $line->request->borrower->name }}</td>@endif
                <td class="whitespace-nowrap">
                    {{ $line->request->due_date->format('M j, Y') }}
                    @if ($line->isOverdueNow()) <x-badge value="overdue" /> @elseif ($line->request->due_date->isToday()) <x-badge value="due today" /> @endif
                </td>
                <td class="text-right"><a class="link" href="{{ $staff ? route('returns.create', $line->borrow_request_id) : route('requests.show', $line->borrow_request_id) }}">{{ $staff ? 'Return' : 'View' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-slate-500">{{ $empty }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
