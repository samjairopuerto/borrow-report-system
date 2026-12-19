<x-layout title="Audit log">
    <h1>Audit log</h1>
    <form method="GET" class="flex flex-wrap gap-2">
        <select class="input max-w-56" name="action" aria-label="Action"><option value="">All actions</option>@foreach ($actions as $a)<option @selected(($filters['action'] ?? '') === $a)>{{ $a }}</option>@endforeach</select>
        <select class="input max-w-48" name="target_type" aria-label="Record type"><option value="">All records</option>@foreach ($types as $t)<option @selected(($filters['target_type'] ?? '') === $t)>{{ $t }}</option>@endforeach</select>
        <input class="input max-w-28" type="number" name="target_id" value="{{ $filters['target_id'] ?? '' }}" placeholder="ID" aria-label="Record ID">
        <button class="btn">Filter</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Record</th><th>Details</th></tr></thead>
        <tbody>
        @foreach ($logs as $log)
            <tr class="align-top"><td class="whitespace-nowrap">{{ $log->created_at->format('M j, Y g:i:s A') }}</td><td>{{ $log->actor?->name ?? 'System' }}</td><td>{{ $log->action }}</td><td class="whitespace-nowrap">{{ $log->target_type }} {{ $log->target_id }}</td>
                <td>@if ($log->metadata_json['notes'] ?? null)<div>{{ $log->metadata_json['notes'] }}</div>@endif
                    <details><summary class="cursor-pointer text-teal-700">Before / after</summary><pre class="max-w-md overflow-x-auto text-xs">{{ json_encode(['before' => $log->metadata_json['before'] ?? null, 'after' => $log->metadata_json['after'] ?? null], JSON_PRETTY_PRINT) }}</pre></details></td></tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $logs->links() }}
</x-layout>
