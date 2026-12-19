<x-layout title="Users">
    <div class="flex items-center justify-between"><h1>Users</h1><a class="btn btn-primary" href="{{ route('users.create') }}">Add user</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th><th></th></tr></thead>
        <tbody>@foreach ($users as $u)<tr><td>{{ $u->name }}@if ($u->is_trusted) <x-badge value="trusted" />@endif</td><td>{{ $u->email }}</td><td>{{ $u->role->label() }}</td><td>{{ $u->department }}</td><td><x-badge :value="$u->status" /></td><td class="text-right"><a class="link" href="{{ route('users.edit', $u) }}">Edit</a></td></tr>@endforeach</tbody>
    </table></div>
    {{ $users->links() }}
</x-layout>
