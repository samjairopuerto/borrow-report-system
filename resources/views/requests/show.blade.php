<x-layout :title="'Request #'.$loan->id">
    @php $user = auth()->user(); $staff = $user->isStaff(); $mine = $loan->borrower_id === $user->id; @endphp
    <div class="flex flex-wrap items-center gap-3"><h1>Request #{{ $loan->id }}</h1><x-badge :value="$loan->status" /></div>

    <div class="card grid gap-2 text-sm md:grid-cols-2">
        <div><b>Borrower:</b> {{ $loan->borrower->name }} · {{ $loan->borrower->department }} · ID {{ $loan->borrower->id_number ?: '—' }}</div>
        <div><b>Requested:</b> {{ $loan->requested_at->format('M j, Y g:i A') }}</div>
        <div><b>Pickup:</b> {{ $loan->pickup_date->format('M j, Y') }}</div>
        <div><b>Return by:</b> {{ $loan->due_date->format('M j, Y') }}</div>
        <div class="md:col-span-2"><b>Purpose:</b> {{ $loan->purpose }}</div>
        @if ($loan->decided_at)
            <div class="md:col-span-2"><b>Decision:</b> {{ $loan->auto_approved ? 'Approved automatically' : ($loan->approver?->name ?? 'Rejected') }} on {{ $loan->decided_at->format('M j, Y g:i A') }}@if ($loan->decision_notes) · {{ $loan->decision_notes }}@endif</div>
        @endif
    </div>

    <div class="table-wrap"><table class="table">
        <thead><tr><th>Item</th><th>Handed over</th><th>Returned</th><th></th></tr></thead>
        <tbody>
        @foreach ($loan->lines as $line)
            <tr class="align-top">
                <td>{{ $line->item->name }}<div class="text-slate-500">{{ $line->item->asset_tag }}@if ($line->quantity > 1) × {{ $line->quantity }}@endif</div></td>
                <td>
                    @if ($line->checked_out_at)
                        {{ $line->checked_out_at->format('M j, g:i A') }} by {{ $line->checkedOutBy?->name }}
                        <div class="text-slate-500">{{ $line->checkout_condition }}</div>
                        @foreach ($line->checkout_checklist ?? [] as $c)<div class="text-xs text-slate-500">{{ $c['ok'] ? '✓' : '✗' }} {{ $c['label'] }}</div>@endforeach
                    @elseif ($line->released_at) <span class="text-slate-500">Released</span>
                    @else <span class="text-slate-500">Not yet</span> @endif
                </td>
                <td>
                    @if ($line->returned_at && $line->item->tracking === \App\Enums\TrackingType::Consumable)
                        <span class="text-slate-500">Issued (consumable)</span>
                    @elseif ($line->returned_at)
                        {{ $line->returned_at->format('M j, g:i A') }} by {{ $line->returnedBy?->name }}
                        <div class="text-slate-500">{{ $line->return_condition }}</div>
                        @foreach ($line->return_checklist ?? [] as $c)<div class="text-xs text-slate-500">{{ $c['ok'] ? '✓' : '✗' }} {{ $c['label'] }}</div>@endforeach
                    @else — @endif
                    <div class="space-x-1">
                        @if ($line->isOverdueNow()) <x-badge value="overdue" /> @endif
                        @if ($line->returned_at && $line->is_overdue) <x-badge value="returned late" /> @endif
                        @if ($line->is_damaged) <x-badge value="damaged" /> @endif
                        @if ($line->has_missing_accessories) <x-badge value="missing accessories" /> @endif
                        @if ($line->quantity_written_off) <x-badge value="lost">{{ $line->quantity_written_off }}</x-badge> @endif
                    </div>
                </td>
                <td class="text-right">
                    @if ($staff && ! $line->checked_out_at && ! $line->released_at && in_array($loan->status->value, \App\Enums\RequestStatus::collectable()))
                        <form method="POST" action="{{ route('lines.release', $line) }}" class="flex justify-end gap-1">@csrf
                            <input class="input w-40" name="reason" placeholder="Reason" required aria-label="Release reason">
                            <button class="btn btn-danger">Release</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>

    <div class="flex flex-wrap items-start gap-3">
        @if ($staff && ! $mine && in_array($loan->status->value, \App\Enums\RequestStatus::collectable()) && $loan->awaitingLines())
            <a class="btn btn-primary" href="{{ route('checkout.create', $loan) }}">Check out</a>
        @endif
        @if ($staff && ! $mine && $loan->outstandingLines())
            <a class="btn btn-primary" href="{{ route('returns.create', $loan) }}">Record return</a>
        @endif
        @if ($staff && ! $mine && $loan->status === \App\Enums\RequestStatus::Pending)
            <form method="POST" action="{{ route('requests.approve', $loan) }}" class="flex gap-2">@csrf
                <input class="input" name="notes" placeholder="Note (optional)" aria-label="Approval note"><button class="btn btn-primary">Approve</button></form>
            <form method="POST" action="{{ route('requests.reject', $loan) }}" class="flex gap-2">@csrf
                <input class="input" name="notes" placeholder="Reason" required aria-label="Rejection reason"><button class="btn btn-danger">Reject</button></form>
        @endif
        @if (($mine || $staff) && $loan->isCancellable())
            <form method="POST" action="{{ route('requests.cancel', $loan) }}" onsubmit="return confirm('Cancel this request?')">@csrf<button class="btn btn-danger">Cancel request</button></form>
        @endif
    </div>
</x-layout>
