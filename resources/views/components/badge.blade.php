@props(['value'])
@php
    $key = $value instanceof \BackedEnum ? $value->value : $value;
    $colour = match ($key) {
        'available', 'completed', 'active' => 'bg-emerald-100 text-emerald-800',
        'pending', 'reserved', 'due today' => 'bg-amber-100 text-amber-900',
        'approved', 'checked_out', 'partially_fulfilled', 'on loan' => 'bg-sky-100 text-sky-900',
        'maintenance' => 'bg-orange-100 text-orange-900',
        'rejected', 'lost', 'overdue', 'damaged', 'missing accessories', 'suspended', 'returned late' => 'bg-red-100 text-red-800',
        default => 'bg-slate-200 text-slate-700',
    };
    $text = $value instanceof \BackedEnum ? $value->label() : ucfirst($value);
@endphp
<span {{ $attributes->class(['inline-block whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium', $colour]) }}>{{ $text }}</span>
