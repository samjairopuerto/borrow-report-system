<x-layout title="Dashboard">
    <h1>{{ $staff ? 'Custodian dashboard' : 'My dashboard' }}</h1>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ([['Active loans', $active->count(), 'text-slate-900'], ['Due today', $dueToday->count(), 'text-amber-700'], ['Overdue', $overdue->count(), 'text-red-700'], ['Pending approval', $pending->count(), 'text-sky-700']] as [$label, $value, $colour])
            <div class="card"><div class="text-sm text-slate-500">{{ $label }}</div><div class="text-3xl font-semibold {{ $value ? $colour : 'text-slate-400' }}">{{ $value }}</div></div>
        @endforeach
    </div>

    @if (! $staff && $overdue->isNotEmpty())
        <p class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">You have overdue items. Return them before requesting anything else.</p>
    @endif

    @if ($overdue->isNotEmpty())
        <h2>Overdue</h2>
        <x-loan-table :lines="$overdue" :staff="$staff" empty="" />
    @endif

    <h2>{{ $staff ? 'Pending approvals' : 'Waiting for approval' }}</h2>
    <x-request-table :requests="$pending" empty="Nothing is waiting." action="review" />

    <h2>Ready or scheduled for pickup</h2>
    <x-request-table :requests="$pickups" empty="No approved reservations waiting." action="checkout" />

    @if ($blocked->isNotEmpty())
        <h2>Reservations needing attention</h2>
        <ul class="card space-y-1 text-sm">
            @foreach ($blocked as $line)
                <li>{{ $line->item->name }} ({{ $line->item->asset_tag }}) is <x-badge :value="$line->item->status" /> but reserved by {{ $line->request->borrower->name }} · <a class="link" href="{{ route('requests.show', $line->borrow_request_id) }}">Request #{{ $line->borrow_request_id }}</a></li>
            @endforeach
        </ul>
    @endif

    <h2>Active loans</h2>
    <x-loan-table :lines="$active" :staff="$staff" empty="Nothing is checked out." />
</x-layout>
