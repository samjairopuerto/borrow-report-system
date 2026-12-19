<?php

namespace App\Models;

use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BorrowItem extends Model
{
    /** Written only by the service layer, never from raw request input. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'checked_out_at' => 'datetime',
            'returned_at' => 'datetime',
            'released_at' => 'datetime',
            'checkout_checklist' => 'array',
            'return_checklist' => 'array',
            'is_overdue' => 'boolean',
            'is_damaged' => 'boolean',
            'has_missing_accessories' => 'boolean',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(BorrowRequest::class, 'borrow_request_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /** Physically with the borrower right now. */
    public function isOut(): bool
    {
        return $this->checked_out_at !== null && $this->returned_at === null;
    }

    public function scopeOut(Builder $query): Builder
    {
        return $query->whereNotNull('checked_out_at')->whereNull('returned_at');
    }

    /** Still holds stock: reserved and not collected, or collected and not returned. */
    public function scopeHolding(Builder $query): Builder
    {
        return $query->whereNull('returned_at')->whereNull('released_at');
    }

    /** Computed from dates, so it is right even if the scheduled job has not run. */
    public function scopeOverdue(Builder $query): Builder
    {
        $cutoff = app(SettingsService::class)->overdueCutoff();

        return $query->out()->whereHas('request', fn ($r) => $r->whereDate('due_date', '<', $cutoff));
    }

    public function isOverdueNow(): bool
    {
        return $this->isOut()
            && $this->request->due_date->toDateString() < app(SettingsService::class)->overdueCutoff();
    }
}
