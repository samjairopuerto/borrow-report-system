<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Exceptions\DomainRuleException;
use App\Models\BorrowRequest;
use App\Models\User;

/** Return and inspection. */
class ReturnService
{
    use LocksRows;

    public function __construct(
        private AvailabilityService $availability,
        private BorrowRequestService $requests,
        private SettingsService $settings,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<int, array{condition: string, checks?: list<string>, damaged?: bool, lost?: bool, written_off?: int}>  $lines
     */
    public function receive(BorrowRequest $request, User $staff, array $lines): BorrowRequest
    {
        DomainRuleException::unless($staff->isStaff(), 'Only staff can receive returns.');
        DomainRuleException::unless($request->borrower_id !== $staff->id, 'Another custodian must receive your own items.');
        DomainRuleException::unless($lines !== [], 'Select at least one item being returned.');

        return $this->atomic(function () use ($request, $staff, $lines) {
            $request = $this->lockRequest($request->id);
            $items = $this->lockItems($request->lines->pluck('item_id'));
            $cutoff = $this->settings->overdueCutoff();

            foreach ($lines as $lineId => $data) {
                $line = $request->lines->firstWhere('id', $lineId);
                DomainRuleException::unless($line !== null, 'That item is not part of this request.');

                $item = $items[$line->item_id];
                $label = "{$item->name} ({$item->asset_tag})";

                DomainRuleException::unless($line->checked_out_at !== null, "{$label} was never checked out, so it cannot be returned.");
                DomainRuleException::unless($line->returned_at === null, "{$label} has already been returned.");
                DomainRuleException::unless(filled($data['condition'] ?? null), "Record the return condition of {$label}.");

                $checklist = Checklist::record(
                    collect($line->checkout_checklist)->pluck('label', 'key')->all(),
                    $data['checks'] ?? []
                );

                // Missing = handed over at check-out but not ticked now.
                $handedOver = collect($line->checkout_checklist)->where('ok', true)->pluck('key');
                $lost = (bool) ($data['lost'] ?? false);
                $missing = ! $lost && collect($checklist)->contains(
                    fn ($c) => str_starts_with($c['key'], 'acc:') && ! $c['ok'] && $handedOver->contains($c['key'])
                );
                $damaged = (bool) ($data['damaged'] ?? false);

                $writtenOff = $item->isSerialized() ? (int) $lost : (int) ($data['written_off'] ?? 0);
                DomainRuleException::unless($writtenOff >= 0 && $writtenOff <= $line->quantity, "Written-off units for {$label} must be between 0 and {$line->quantity}.");

                $late = $request->due_date->toDateString() < $cutoff;

                $line->update([
                    'returned_at' => now(),
                    'returned_by' => $staff->id,
                    'return_condition' => $data['condition'],
                    'return_checklist' => $checklist,
                    'is_damaged' => $damaged,
                    'has_missing_accessories' => $missing,
                    'is_overdue' => $late,
                    'quantity_written_off' => $writtenOff,
                    'active_asset_id' => null,
                ]);

                $before = ['status' => $item->status->value, 'quantity_total' => $item->quantity_total];

                if ($item->isSerialized()) {
                    // Anything wrong with the unit keeps it off the shelf until staff clear it.
                    $item->forceFill(['status' => match (true) {
                        $lost => ItemStatus::Lost,
                        $damaged || $missing => ItemStatus::Maintenance,
                        default => ItemStatus::Available,
                    }])->save();
                } elseif ($writtenOff > 0) {
                    $item->forceFill(['quantity_total' => max(0, $item->quantity_total - $writtenOff)])->save();
                }

                if ($damaged || $missing) {
                    $item->forceFill(['condition_notes' => $data['condition']])->save();
                }

                $this->availability->syncStatus($item);

                $this->audit->change($staff, 'item.returned', $item, $before, [
                    'status' => $item->status->value,
                    'quantity_total' => $item->quantity_total,
                    'request_id' => $request->id,
                    'damaged' => $damaged,
                    'missing_accessories' => $missing,
                    'late' => $late,
                    'written_off' => $writtenOff,
                ], $data['condition']);
            }

            $previous = $request->status->value;
            $this->requests->refreshStatus($request);
            $this->audit->change($staff, 'request.returned', $request, ['status' => $previous], ['status' => $request->status->value, 'lines' => array_keys($lines)]);

            return $request;
        });
    }
}
