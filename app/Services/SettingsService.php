<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;

class SettingsService
{
    use LocksRows;

    /** key => [default, label, help, min, max] */
    public const DEFINITIONS = [
        'max_loan_days' => [14, 'Maximum loan length (days)', 'Days between pickup and return.', 1, 365],
        'max_active_items' => [5, 'Maximum active items per borrower', 'Pending, reserved and borrowed units. Consumables are not counted.', 1, 100],
        'grace_period_days' => [0, 'Grace period (days)', 'Days after the due date before a loan counts as overdue.', 0, 30],
        'max_advance_days' => [30, 'Book ahead limit (days)', 'How far in the future a pickup date can be.', 0, 365],
        'auto_approve_low_risk' => [1, 'Auto-approve low-risk requests', '1 = requests containing only no-approval categories are approved at once.', 0, 1],
        'auto_approve_trusted' => [1, 'Auto-approve trusted borrowers', '1 = borrowers marked as trusted skip approval.', 0, 1],
    ];

    /** @var array<string, int>|null */
    private ?array $cache = null;

    /** @return array<string, int> */
    public function all(): array
    {
        return $this->cache ??= collect(self::DEFINITIONS)
            ->map(fn ($d) => $d[0])
            ->merge(Setting::pluck('value', 'key')->map(fn ($v) => (int) $v))
            ->all();
    }

    public function get(string $key): int
    {
        return $this->all()[$key];
    }

    /** A loan is overdue when its due date (Y-m-d) is earlier than this. */
    public function overdueCutoff(): string
    {
        return today()->subDays($this->get('grace_period_days'))->toDateString();
    }

    /** @param array<string, int|string> $values */
    public function update(array $values, User $actor, AuditLogger $audit): void
    {
        abort_unless($actor->isAdmin(), 403);

        $this->atomic(function () use ($values, $actor, $audit) {
            $this->cache = null;
            $before = $this->all();

            foreach (array_intersect_key($values, self::DEFINITIONS) as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) (int) $value]);
            }

            $this->cache = null;
            $changed = array_diff_assoc($this->all(), $before);

            if ($changed) {
                $audit->log($actor, 'settings.updated', 'settings', null, array_intersect_key($before, $changed), $changed);
            }
        });
    }
}
