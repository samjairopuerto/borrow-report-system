<x-layout title="Sign in">
    <form method="POST" action="{{ route('login') }}" class="card mx-auto mt-12 max-w-sm space-y-4">
        @csrf
        <h1>IT Equipment Borrowing</h1>
        <x-field name="email" type="email" label="Email" required autofocus autocomplete="username" />
        <x-field name="password" type="password" label="Password" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="btn btn-primary w-full">Sign in</button>
    </form>
</x-layout>
