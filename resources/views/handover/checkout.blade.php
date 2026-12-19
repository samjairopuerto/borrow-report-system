<x-layout title="Check out">
    <h1>Check out · Request #{{ $loan->id }}</h1>
    <div class="card text-sm">
        <b>{{ $loan->borrower->name }}</b> · {{ $loan->borrower->department }} · ID number <b>{{ $loan->borrower->id_number ?: 'not on file' }}</b><br>
        Return by {{ $loan->due_date->format('M j, Y') }}
    </div>
    <form method="POST" action="{{ route('checkout.store', $loan) }}" class="space-y-3">
        @csrf
        @forelse ($lines as $line)
            <fieldset class="card space-y-2">
                <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="lines[{{ $line->id }}][selected]" value="1" @checked(! $errors->any() || old("lines.{$line->id}.selected"))> {{ $line->item->name }} ({{ $line->item->asset_tag }})@if ($line->quantity > 1) × {{ $line->quantity }}@endif</label>
                <div class="grid gap-1 text-sm sm:grid-cols-2">
                    @foreach (\App\Services\Checklist::for($line->item) as $key => $label)
                        <label class="flex items-center gap-2"><input type="checkbox" name="lines[{{ $line->id }}][checks][]" value="{{ $key }}" @checked(in_array($key, old("lines.{$line->id}.checks", [])))> {{ $label }}</label>
                    @endforeach
                </div>
                <label class="block"><span class="label">Condition before loan</span>
                    <textarea class="input" rows="2" name="lines[{{ $line->id }}][condition]" maxlength="1000">{{ old("lines.{$line->id}.condition", $line->item->condition_notes) }}</textarea></label>
            </fieldset>
        @empty
            <p class="card">Nothing is waiting for pickup on this request.</p>
        @endforelse
        @if ($lines->isNotEmpty())
            <label class="card flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="identity_verified" value="1" required> I checked the borrower's ID and it matches.</label>
            <button class="btn btn-primary">Confirm handover</button>
        @endif
    </form>
</x-layout>
