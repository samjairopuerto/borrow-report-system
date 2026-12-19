<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Writes the audit trail. Always call inside the same transaction as the change,
 * so a change and its log entry are committed (or rolled back) together.
 */
class AuditLogger
{
    public function log(
        ?User $actor,
        string $action,
        Model|string $target,
        ?int $targetId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $notes = null,
    ): void {
        AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'target_type' => $target instanceof Model ? Str::snake(class_basename($target)) : $target,
            'target_id' => $target instanceof Model ? $target->getKey() : $targetId,
            'metadata_json' => ['before' => $before, 'after' => $after, 'notes' => $notes],
        ]);
    }

    /** Shorthand for "this model changed". */
    public function change(?User $actor, string $action, Model $target, ?array $before, ?array $after, ?string $notes = null): void
    {
        $this->log($actor, $action, $target, null, $before, $after, $notes);
    }
}
