<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\TrackingType;
use App\Exceptions\DomainRuleException;
use App\Models\BorrowRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/** Handover: approved reservation -> items physically with the borrower. */
class CheckoutService
{
    use LocksRows;

    public function __construct(
        private AvailabilityService $availability,
        private BorrowRequestService $requests,
        private LoanRules $rules,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<int, array{condition: string, checks?: list<string>}>  $lines  line id => handover record
     */
    public function checkOut(BorrowRequest $request, User $staff, array $lines, bool $identityVerified): BorrowRequest
    {
        DomainRuleException::unless($staff->isStaff(), 'Only staff can check items out.');
        DomainRuleException::unless($request->borrower_id !== $staff->id, 'Another custodian must hand over your own items.');
        DomainRuleException::unless($identityVerified, "Verify the borrower's identity first.");
        DomainRuleException::unless($lines !== [], 'Select at least one item to hand over.');

        try {
            return $this->atomic(function () use ($request, $staff, $lines) {
                $borrower = $this->lockUser($request->borrower_id);
                $request = $this->lockRequest($request->id);
                $items = $this->lockItems($request->lines->pluck('item_id'));

                DomainRuleException::unless(
                    in_array($request->status->value, RequestStatus::collectable(), true),
                    "A {$request->status->label()} request cannot be checked out."
                );
                DomainRuleException::unless($request->pickup_date->lte(today()), 'Pickup is not until '.$request->pickup_date->format('M j, Y').'.');
                DomainRuleException::unless($request->due_date->gte(today()), 'The return date has already passed. A new request is needed.');
                DomainRuleException::unless($borrower->isActive(), 'This borrower account is suspended.');
                $this->rules->assertNoOverdue($borrower);

                foreach ($lines as $lineId => $data) {
                    $line = $request->lines->firstWhere('id', $lineId);
                    DomainRuleException::unless($line !== null, 'That item is not part of this request.');

                    $item = $items[$line->item_id];
                    $label = "{$item->name} ({$item->asset_tag})";

                    DomainRuleException::unless($line->checked_out_at === null, "{$label} is already checked out.");
                    DomainRuleException::unless($line->released_at === null, "{$label} was released from this request.");
                    DomainRuleException::unless(! $item->trashed() && ! $item->status->isUnloanable(), "{$label} is {$item->status->label()} and cannot be handed over.");
                    DomainRuleException::unless(filled($data['condition'] ?? null), "Record the condition of {$label}.");

                    // Both checks matter: physically present now, and not promised to someone else meanwhile.
                    DomainRuleException::unless($this->availability->onShelf($item) >= $line->quantity, "{$label} is not on the shelf.");
                    DomainRuleException::unless(
                        $this->availability->available($item, today()->toDateString(), $request->due_date->toDateString(), $request->id) >= $line->quantity,
                        "{$label} is committed to another loan."
                    );

                    $consumable = $item->tracking === TrackingType::Consumable;

                    $line->update([
                        'checked_out_at' => now(),
                        'checked_out_by' => $staff->id,
                        'checkout_condition' => $data['condition'],
                        'checkout_checklist' => Checklist::record(Checklist::for($item), $data['checks'] ?? []),
                        'active_asset_id' => $item->isSerialized() ? $item->id : null,
                        // Consumables are issued for good: the line closes immediately.
                        'returned_at' => $consumable ? now() : null,
                    ]);

                    $before = ['status' => $item->status->value, 'quantity_total' => $item->quantity_total];

                    if ($consumable) {
                        $item->decrement('quantity_total', $line->quantity);
                    }

                    $this->availability->syncStatus($item);

                    $this->audit->change($staff, 'item.checked_out', $item, $before, [
                        'status' => $item->status->value,
                        'quantity_total' => $item->quantity_total,
                        'request_id' => $request->id,
                        'quantity' => $line->quantity,
                    ], $data['condition']);
                }

                $previous = $request->status->value;
                $this->requests->refreshStatus($request);
                $this->audit->change($staff, 'request.checked_out', $request, ['status' => $previous], ['status' => $request->status->value, 'lines' => array_keys($lines)], 'Identity verified.');

                return $request;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainRuleException('That asset was just checked out by someone else.');
        }
    }
}
