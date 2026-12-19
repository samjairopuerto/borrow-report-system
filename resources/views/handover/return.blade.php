<x-layout title="Return">
    <h1>Return and inspection · Request #{{ $loan->id }}</h1>
    <p class="text-sm text-slate-600">{{ $loan->borrower->name }} · due {{ $loan->due_date->format('M j, Y') }}. Tick only what actually came back.</p>
    <form method="POST" action="{{ route('returns.store', $loan) }}" class="space-y-3">
        @csrf
        @forelse ($lines as $line)
            <fieldset class="card space-y-2">
                <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="lines[{{ $line->id }}][selected]" value="1" @checked(old("lines.{$line->id}.selected"))> Returning: {{ $line->item->name }} ({{ $line->item->asset_tag }})@if ($line->quantity > 1) × {{ $line->quantity }}@endif
                    @if ($line->isOverdueNow()) <x-badge value="overdue" /> @endif</label>
                <div class="text-sm text-slate-500">At handover: {{ $line->checkout_condition }}</div>
                <div class="grid gap-1 text-sm sm:grid-cols-2">
                    @foreach ($line->checkout_checklist ?? [] as $c)
                        <label class="flex items-center gap-2"><input type="checkbox" name="lines[{{ $line->id }}][checks][]" value="{{ $c['key'] }}" @checked(in_array($c['key'], old("lines.{$line->id}.checks", [])))> {{ $c['label'] }}@unless ($c['ok']) <span class="text-slate-400">(not ticked at handover)</span>@endunless</label>
                    @endforeach
                </div>
                <label class="block"><span class="label">Condition after loan</span><textarea class="input" rows="2" name="lines[{{ $line->id }}][condition]" maxlength="1000">{{ old("lines.{$line->id}.condition") }}</textarea></label>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="lines[{{ $line->id }}][damaged]" value="1" @checked(old("lines.{$line->id}.damaged"))> Damaged</label>
                    @if ($line->item->isSerialized())
                        <label class="flex items-center gap-2"><input type="checkbox" name="lines[{{ $line->id }}][lost]" value="1" @checked(old("lines.{$line->id}.lost"))> Lost (not coming back)</label>
                    @else
                        <label class="flex items-center gap-2">Units lost or unusable <input class="input w-20" type="number" min="0" max="{{ $line->quantity }}" name="lines[{{ $line->id }}][written_off]" value="{{ old("lines.{$line->id}.written_off", 0) }}"></label>
                    @endif
                </div>
            </fieldset>
        @empty
            <p class="card">Nothing on this request is checked out.</p>
        @endforelse
        @if ($lines->isNotEmpty())<button class="btn btn-primary">Record return</button>@endif
    </form>
</x-layout>
