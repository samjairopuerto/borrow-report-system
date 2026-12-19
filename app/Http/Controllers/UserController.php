<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->paginate(20)]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $request)
    {
        $this->users->save(null, $this->validated($request), $request->user());

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $this->users->save($user, $this->validated($request, $user), $request->user());

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'department' => ['nullable', 'string', 'max:255'],
            'id_number' => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user)],
            'status' => ['required', 'in:active,suspended'],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ]) + ['is_trusted' => $request->boolean('is_trusted')];
    }
}
