<x-layout title="Reports">
    <h1>Export reports</h1>
    <div class="card flex flex-wrap gap-2">@foreach ($types as $key => $label)<a class="btn" href="{{ route('reports.download', $key) }}">{{ $label }} (CSV)</a>@endforeach</div>
</x-layout>
