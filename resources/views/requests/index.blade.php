<x-layout title="Requests">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1>{{ auth()->user()->isStaff() ? 'Borrow requests' : 'My loans' }}</h1>
        <form method="GET" class="flex gap-2">
            <select name="status" class="input" aria-label="Status"><option value="">All statuses</option>
                @foreach (\App\Enums\RequestStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
            </select>
            <button class="btn">Filter</button>
        </form>
    </div>
    <x-request-table :requests="$requests" empty="No requests found." />
    {{ $requests->links() }}
</x-layout>
