<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Enums\TrackingType;
use App\Models\BorrowItem;
use App\Models\Item;
use Illuminate\Support\Collection;

/**
 * Single source of truth for "can this be booked?".
 *
 * Date ranges are inclusive: a unit due back on the 5th cannot be booked from the
 * 5th, because nobody can promise what time it will come back.
 *
 * These reads are only race-free when the caller has already locked the item row
 * (see LocksRows). Screens call them without locks, for display only.
 */
class AvailabilityService
{
    public function available(Item $item, string $pickup, string $due, ?int $exceptRequestId = null): int
    {
        if ($item->trashed() || $item->status->isUnloanable()) {
            return 0;
        }

        $lines = $this->holdingLines($item, $exceptRequestId);

        // Consumables never come back, so every reservation counts regardless of dates.
        if ($item->tracking === TrackingType::Consumable) {
            return max(0, $item->quantity_total - (int) $lines->sum('quantity'));
        }

        $today = today()->toDateString();

        // An item that is out past its due date blocks every window until it is back.
        [$late, $booked] = $lines->partition(
            fn (BorrowItem $l) => $l->checked_out_at !== null && $l->request->due_date->toDateString() < $today
        );

        $overlapping = $booked->filter(fn (BorrowItem $l) => $l->request->pickup_date->toDateString() <= $due
            && $l->request->due_date->toDateString() >= $pickup);

        // Peak concurrent demand inside the window. Demand only rises on a start date,
        // so checking the window start and each later start date is enough.
        $peak = $overlapping->toBase()
            ->map(fn (BorrowItem $l) => max($pickup, $l->request->pickup_date->toDateString()))
            ->push($pickup)->unique()
            ->max(fn (string $day) => $overlapping
                ->filter(fn (BorrowItem $l) => $l->request->pickup_date->toDateString() <= $day
                    && $l->request->due_date->toDateString() >= $day)
                ->sum('quantity'));

        return max(0, $item->quantity_total - (int) $late->sum('quantity') - (int) $peak);
    }

    /** Units physically in the store room right now. */
    public function onShelf(Item $item): int
    {
        $out = $item->tracking === TrackingType::Consumable ? 0 : (int) $item->borrowItems()->out()->sum('quantity');

        return max(0, $item->quantity_total - $out);
    }

    /** Units promised to someone: out, or reserved and not yet collected. */
    public function committed(Item $item): int
    {
        return (int) $this->holdingLines($item)->sum('quantity');
    }

    /**
     * Recalculate the displayed status from the loan records. Maintenance, lost and
     * retired are staff decisions and are never overwritten here.
     */
    public function syncStatus(Item $item): void
    {
        if ($item->status->isUnloanable()) {
            return;
        }

        $status = ItemStatus::Available;

        if ($item->isSerialized()) {
            $lines = $this->holdingLines($item);

            if ($lines->contains(fn (BorrowItem $l) => $l->checked_out_at !== null)) {
                $status = ItemStatus::CheckedOut;
            } elseif ($lines->isNotEmpty()) {
                $status = ItemStatus::Reserved;
            }
        }

        $item->forceFill(['status' => $status])->save();
    }

    /** @return Collection<int, BorrowItem> */
    private function holdingLines(Item $item, ?int $exceptRequestId = null): Collection
    {
        return $item->borrowItems()->holding()
            ->whereHas('request', fn ($r) => $r->whereIn('status', RequestStatus::open()))
            ->when($exceptRequestId, fn ($q) => $q->where('borrow_request_id', '!=', $exceptRequestId))
            ->with('request')
            ->get();
    }
}
