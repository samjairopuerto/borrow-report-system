<?php

namespace App\Services;

use App\Models\BorrowItem;

/** Persists the overdue flag. Screens compute overdue from dates and do not depend on this. */
class OverdueService
{
    use LocksRows;

    public function __construct(private AuditLogger $audit) {}

    public function flag(): int
    {
        return $this->atomic(function () {
            $lines = BorrowItem::query()->overdue()->where('is_overdue', false)->lockForUpdate()->get();

            foreach ($lines as $line) {
                $line->update(['is_overdue' => true]);
                $this->audit->change(null, 'loan.overdue', $line, ['is_overdue' => false], ['is_overdue' => true]);
            }

            return $lines->count();
        });
    }
}
