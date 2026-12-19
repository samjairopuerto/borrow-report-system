<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\DomainRuleException;
use App\Models\User;

/** Account and role management (admin only). */
class UserService
{
    use LocksRows;

    private const AUDITED = ['name', 'email', 'role', 'department', 'id_number', 'status', 'is_trusted'];

    public function __construct(private AuditLogger $audit) {}

    public function save(?User $user, array $data, User $actor): User
    {
        DomainRuleException::unless($actor->isAdmin(), 'Only an admin can manage users.');

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $this->atomic(function () use ($user, $data, $actor) {
            $before = null;

            if ($user) {
                // Lock every admin row so two admins cannot demote each other at once.
                $admins = User::query()->where('role', Role::Admin->value)->where('status', 'active')->lockForUpdate()->pluck('id');
                $user = User::query()->lockForUpdate()->findOrFail($user->id);
                $before = $this->snapshot($user);

                $losesAdmin = $user->isAdmin() && ($data['role'] !== Role::Admin->value || $data['status'] !== 'active');
                DomainRuleException::unless(! ($losesAdmin && $user->is($actor)), 'You cannot demote or suspend your own account.');
                DomainRuleException::unless(! ($losesAdmin && $admins->count() <= 1), 'There must be at least one active admin.');
            }

            $user ??= new User;
            $user->fill($data)->save();

            $this->audit->change($actor, $before ? 'user.updated' : 'user.created', $user, $before, $this->snapshot($user), isset($data['password']) ? 'Password set.' : null);

            return $user;
        });
    }

    private function snapshot(User $user): array
    {
        return collect($user->only(self::AUDITED))
            ->map(fn ($v) => $v instanceof Role ? $v->value : $v)->all();
    }
}
