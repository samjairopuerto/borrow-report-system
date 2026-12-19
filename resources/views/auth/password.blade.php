<x-layout title="Change password">
    <form method="POST" action="{{ route('password.update') }}" class="card max-w-sm space-y-4">
        @csrf @method('PUT')
        <h1>Change password</h1>
        <x-field name="current_password" type="password" label="Current password" required />
        <x-field name="password" type="password" label="New password (8+ characters)" required />
        <x-field name="password_confirmation" type="password" label="Repeat new password" required />
        <button class="btn btn-primary">Save</button>
    </form>
</x-layout>
