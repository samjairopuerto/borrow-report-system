<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BorrowRequest extends Model
{
    /** Written only by the service layer, never from raw request input. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'auto_approved' => 'boolean',
            'requested_at' => 'datetime',
            'pickup_date' => 'date',
            'due_date' => 'date',
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BorrowItem::class);
    }

    /** Lines awaiting handover. */
    public function scopeAwaitingPickup(Builder $query): Builder
    {
        return $query->whereIn('status', RequestStatus::collectable())
            ->whereHas('lines', fn ($l) => $l->whereNull('checked_out_at')->whereNull('released_at'));
    }

    public function awaitingLines(): bool
    {
        return $this->lines->contains(fn (BorrowItem $l) => $l->checked_out_at === null && $l->released_at === null);
    }

    public function outstandingLines(): bool
    {
        return $this->lines->contains(fn (BorrowItem $l) => $l->isOut());
    }

    /** Nothing has been handed over yet, so the borrower may still withdraw. */
    public function isCancellable(): bool
    {
        return in_array($this->status, [RequestStatus::Pending, RequestStatus::Approved], true)
            && $this->lines->every(fn (BorrowItem $l) => $l->checked_out_at === null);
    }
}
