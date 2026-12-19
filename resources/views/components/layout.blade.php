<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Home' }} · IT Equipment Borrowing</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
@auth
    @php
        $user = auth()->user();
        $nav = [['dashboard', 'Dashboard', 'dashboard'], ['catalog', 'Catalog', 'catalog*'], ['requests.index', $user->isStaff() ? 'Requests' : 'My loans', 'requests.*']];
        if ($user->isStaff()) {
            array_push($nav, ['items.index', 'Inventory', 'items.*'], ['categories.index', 'Categories', 'categories.*'], ['reports.index', 'Reports', 'reports.*']);
        }
        if ($user->isAdmin()) {
            array_push($nav, ['users.index', 'Users', 'users.*'], ['settings.edit', 'Settings', 'settings.*'], ['audit.index', 'Audit log', 'audit.*']);
        }
        $count = count(session('cart', []));
    @endphp
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="font-semibold text-teal-800">IT Borrowing</a>
            <nav class="flex flex-wrap gap-1 text-sm" aria-label="Main">
                @foreach ($nav as [$route, $label, $pattern])
                    <a href="{{ route($route) }}" @class(['rounded-md px-2 py-1', 'bg-teal-50 font-medium text-teal-800' => request()->routeIs($pattern), 'text-slate-600 hover:bg-slate-100' => ! request()->routeIs($pattern)])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-3 text-sm">
                <a class="link" href="{{ route('cart') }}">Selection ({{ $count }})</a>
                <a class="text-slate-600 hover:underline" href="{{ route('password.edit') }}" title="Change password">{{ $user->name }} · {{ $user->role->label() }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn">Sign out</button></form>
            </div>
        </div>
    </header>
@endauth
<main class="mx-auto max-w-6xl space-y-4 px-4 py-6">
    @if (session('success'))
        <div role="status" class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div role="alert" class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
            @if (session('error'))<p>{{ session('error') }}</p>@endif
            @foreach (array_unique($errors->all()) as $message)<p>{{ $message }}</p>@endforeach
        </div>
    @endif
    {{ $slot }}
</main>
</body>
</html>
