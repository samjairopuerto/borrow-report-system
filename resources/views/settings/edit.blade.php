<x-layout title="Settings">
    <h1>System settings</h1>
    <form method="POST" action="{{ route('settings.update') }}" class="card max-w-xl space-y-4">
        @csrf @method('PUT')
        @foreach ($definitions as $key => [$default, $label, $help, $min, $max])
            <div><x-field :name="$key" type="number" :label="$label" :value="$values[$key]" :min="$min" :max="$max" required /><p class="mt-1 text-xs text-slate-500">{{ $help }}</p></div>
        @endforeach
        <button class="btn btn-primary">Save settings</button>
    </form>
</x-layout>
