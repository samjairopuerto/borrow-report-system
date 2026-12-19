<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\TrackingType;
use App\Exceptions\DomainRuleException;
use App\Models\BorrowItem;
use App\Models\BorrowRequest;
use App\Models\User;

/** Request, approval, rejection, cancellation and expiry. */
class BorrowRequestService
{
    use LocksRows;

    public function __construct(
        private AvailabilityService $availability,
        private LoanRules $rules,
        private SettingsService $settings,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<int, int>  $quantities  item id => units
     */
    public function submit(User $borrower, array $quantities, string $pickup, string $due, string $purpose): BorrowRequest
    {
        DomainRuleException::unless($quantities !== [], 'Select at least one item.');

        return $this->atomic(function () use ($borrower, $quantities, $pickup, $due, $purpose) {
            // Locking the borrower stops two parallel submissions from both passing the limit check.
            $borrower = $this->lockUser($borrower->id);
            $items = $this->lockItems(array_keys($quantities));

            $this->rules->assertDates($pickup, $due);

            $units = 0;
            $needsApproval = false;

            foreach ($quantities as $itemId => $quantity) {
                $item = $items->get($itemId);
                DomainRuleException::unless($item && ! $item->trashed(), 'One of the selected items no longer exists.');
                DomainRuleException::unless($quantity >= 1, "Quantity for {$item->name} must be at least 1.");
                DomainRuleException::unless(! $item->isSerialized() || $quantity === 1, "{$item->name} is a single asset.");

                $free = $this->availability->available($item, $pickup, $due);
                DomainRuleException::unless($free >= $quantity, $free === 0
                    ? "{$item->name} ({$item->asset_tag}) is not available for those dates."
                    : "Only {$free} of {$item->name} available for those dates.");

                $units += $item->tracking === TrackingType::Consumable ? 0 : $quantity;
                $needsApproval = $needsApproval || $item->category->requires_approval;
            }

            $this->rules->assertEligible($borrower, $units);

            $auto = ($borrower->is_trusted && $this->settings->get('auto_approve_trusted'))
                || (! $needsApproval && $this->settings->get('auto_approve_low_risk'));

            $request = BorrowRequest::create([
                'borrower_id' => $borrower->id,
                'status' => $auto ? RequestStatus::Approved : RequestStatus::Pending,
                'auto_approved' => $auto,
                'requested_at' => now(),
                'decided_at' => $auto ? now() : null,
                'pickup_date' => $pickup,
                'due_date' => $due,
                'purpose' => $purpose,
            ]);

            foreach ($quantities as $itemId => $quantity) {
                $request->lines()->create(['item_id' => $itemId, 'quantity' => $quantity]);
                $this->availability->syncStatus($items[$itemId]);
            }

            $this->audit->change($borrower, 'request.submitted', $request, null, [
                'status' => $request->status->value,
                'items' => $quantities,
                'pickup_date' => $pickup,
                'due_date' => $due,
            ], $purpose);

            if ($auto) {
                $this->audit->change(null, 'request.auto_approved', $request, ['status' => 'pending'], ['status' => 'approved']);
            }

            return $request;
        });
    }

    public function approve(BorrowRequest $request, User $actor, ?string $notes = null): BorrowRequest
    {
        return $this->decide($request, $actor, function (BorrowRequest $request, User $borrower, $items) {
            DomainRuleException::unless(
                $request->due_date->gte(today()),
                'The requested dates have passed. Reject it and ask for a new request.'
            );

            $units = 0;

            foreach ($request->lines->whereNull('released_at') as $line) {
                $item = $items[$line->item_id];
                $from = max(today()->toDateString(), $request->pickup_date->toDateString());

                DomainRuleException::unless(
                    $this->availability->available($item, $from, $request->due_date->toDateString(), $request->id) >= $line->quantity,
                    "{$item->name} ({$item->asset_tag}) is no longer available for those dates."
                );

                $units += $item->tracking === TrackingType::Consumable ? 0 : $line->quantity;
            }

            $this->rules->assertEligible($borrower, $units, $request->id);
        }, RequestStatus::Approved, 'request.approved', $notes);
    }

    public function reject(BorrowRequest $request, User $actor, string $reason): BorrowRequest
    {
        DomainRuleException::unless(filled($reason), 'Give a reason for the rejection.');

        return $this->decide($request, $actor, fn () => null, RequestStatus::Rejected, 'request.rejected', $reason);
    }

    public function cancel(BorrowRequest $request, User $actor, ?string $reason = null): BorrowRequest
    {
        return $this->atomic(function () use ($request, $actor, $reason) {
            $request = $this->lockRequest($request->id);
            $items = $this->lockItems($request->lines->pluck('item_id'));

            DomainRuleException::unless($actor->isStaff() || $request->borrower_id === $actor->id, 'You cannot cancel this request.');
            DomainRuleException::unless($request->isCancellable(), 'Only a request with nothing handed over can be cancelled.');

            $before = $request->status->value;
            $request->update(['status' => RequestStatus::Cancelled, 'cancelled_at' => now()]);
            $this->releaseAll($request, $items);
            $this->audit->change($actor, 'request.cancelled', $request, ['status' => $before], ['status' => 'cancelled'], $reason);

            return $request;
        });
    }

    /** Drop one uncollected line, e.g. because the unit broke before pickup. */
    public function releaseLine(BorrowItem $line, User $actor, string $reason): void
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can release a reserved item.');
        DomainRuleException::unless(filled($reason), 'Give a reason for releasing the item.');

        $this->atomic(function () use ($line, $actor, $reason) {
            $request = $this->lockRequest($line->borrow_request_id);
            $items = $this->lockItems($request->lines->pluck('item_id'));
            $line = $request->lines->firstWhere('id', $line->id);

            DomainRuleException::unless(
                in_array($request->status->value, RequestStatus::collectable(), true)
                    && $line->checked_out_at === null && $line->released_at === null,
                'That item is not waiting for pickup.'
            );

            $line->update(['released_at' => now()]);
            $this->availability->syncStatus($items[$line->item_id]);
            $this->refreshStatus($request);
            $this->audit->change($actor, 'line.released', $line, ['released_at' => null], ['released_at' => now()->toDateTimeString()], $reason);
        });
    }

    /**
     * Close reservations nobody collected before their return date passed.
     *
     * @return int number of requests touched
     */
    public function expireStale(): int
    {
        $ids = BorrowRequest::query()->whereIn('status', RequestStatus::open())
            ->whereDate('due_date', '<', today()->toDateString())
            ->whereHas('lines', fn ($l) => $l->whereNull('checked_out_at')->whereNull('released_at'))
            ->pluck('id');

        foreach ($ids as $id) {
            $this->atomic(function () use ($id) {
                $request = $this->lockRequest($id);
                $items = $this->lockItems($request->lines->pluck('item_id'));
                $before = $request->status->value;

                if ($request->lines->every(fn ($l) => $l->checked_out_at === null)) {
                    $request->update(['status' => RequestStatus::Cancelled, 'cancelled_at' => now()]);
                    $this->releaseAll($request, $items);
                } else {
                    foreach ($request->lines->whereNull('checked_out_at')->whereNull('released_at') as $line) {
                        $line->update(['released_at' => now()]);
                        $this->availability->syncStatus($items[$line->item_id]);
                    }
                    $this->refreshStatus($request);
                }

                $this->audit->change(null, 'request.expired', $request, ['status' => $before], ['status' => $request->status->value], 'Not collected in time.');
            });
        }

        return $ids->count();
    }

    /** Derive the status of an approved request from its lines. */
    public function refreshStatus(BorrowRequest $request): void
    {
        $live = $request->lines()->whereNull('released_at')->get();
        $out = $live->whereNotNull('checked_out_at');

        $status = match (true) {
            $live->isEmpty() => RequestStatus::Cancelled,
            $live->every(fn ($l) => $l->returned_at !== null) => RequestStatus::Completed,
            $out->isNotEmpty() && ($out->count() < $live->count() || $live->whereNotNull('returned_at')->isNotEmpty()) => RequestStatus::PartiallyFulfilled,
            default => RequestStatus::Approved,
        };

        $request->update(['status' => $status]);
    }

    private function decide(BorrowRequest $request, User $actor, callable $check, RequestStatus $status, string $action, ?string $notes): BorrowRequest
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can decide on requests.');
        DomainRuleException::unless($request->borrower_id !== $actor->id, 'You cannot decide on your own request.');

        return $this->atomic(function () use ($request, $actor, $check, $status, $action, $notes) {
            $borrower = $this->lockUser($request->borrower_id);
            $request = $this->lockRequest($request->id);
            $items = $this->lockItems($request->lines->pluck('item_id'));

            DomainRuleException::unless($request->status === RequestStatus::Pending, 'This request has already been decided or cancelled.');

            $check($request, $borrower, $items);

            $request->update([
                'status' => $status,
                'approved_by' => $status === RequestStatus::Approved ? $actor->id : null,
                'decided_at' => now(),
                'decision_notes' => $notes,
            ]);

            if ($status === RequestStatus::Rejected) {
                $this->releaseAll($request, $items);
            }

            $this->audit->change($actor, $action, $request, ['status' => 'pending'], ['status' => $status->value], $notes);

            return $request;
        });
    }

    private function releaseAll(BorrowRequest $request, $items): void
    {
        $request->lines()->whereNull('checked_out_at')->whereNull('released_at')->update(['released_at' => now()]);

        foreach ($items as $item) {
            $this->availability->syncStatus($item);
        }
    }
}
