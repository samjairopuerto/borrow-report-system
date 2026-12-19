<x-layout :title="$user->exists ? 'Edit user' : 'Add user'">
    <h1>{{ $user->exists ? "Edit {$user->name}" : 'Add user' }}</h1>
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card grid gap-3 md:grid-cols-2">
        @csrf @if ($user->exists) @method('PUT') @endif
        <x-field name="name" label="Name" :value="$user->name" required />
        <x-field name="email" type="email" label="Email" :value="$user->email" required />
        <label class="block"><span class="label">Role</span><select class="input" name="role">
            @foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role->value) === $r->value)>{{ $r->label() }}</option>@endforeach</select></label>
        <label class="block"><span class="label">Status</span><select class="input" name="status">
            @foreach (['active', 'suspended'] as $s)<option value="{{ $s }}" @selected(old('status', $user->status) === $s)>{{ ucfirst($s) }}</option>@endforeach</select></label>
        <x-field name="department" label="Department / unit" :value="$user->department" />
        <x-field name="id_number" label="Student / employee number" :value="$user->id_number" />
        <x-field name="password" type="password" :label="$user->exists ? 'New password (leave blank to keep)' : 'Temporary password'" autocomplete="new-password" />
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_trusted" value="1" @checked(old('is_trusted', $user->is_trusted))> Trusted borrower (auto-approve)</label>
        <div class="md:col-span-2"><button class="btn btn-primary">Save</button></div>
    </form>
</x-layout>
