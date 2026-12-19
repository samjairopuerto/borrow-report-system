<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\TrackingType;
use App\Exceptions\DomainRuleException;
use App\Models\BorrowItem;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Borrower limits and date rules. */
class LoanRules
{
    public function __construct(private SettingsService $settings) {}

    public function assertDates(string $pickup, string $due): void
    {
        $today = today();
        $from = Carbon::parse($pickup)->startOfDay();
        $to = Carbon::parse($due)->startOfDay();

        DomainRuleException::unless($from->gte($today), 'The pickup date cannot be in the past.');
        DomainRuleException::unless($to->gte($from), 'The return date cannot be before the pickup date.');

        $advance = $this->settings->get('max_advance_days');
        DomainRuleException::unless($from->lte($today->copy()->addDays($advance)), "Pickup can be booked at most {$advance} days ahead.");

        $max = $this->settings->get('max_loan_days');
        DomainRuleException::unless($from->diffInDays($to) <= $max, "A loan can last at most {$max} days.");
    }

    public function assertNoOverdue(User $borrower): void
    {
        $overdue = BorrowItem::query()->overdue()
            ->whereHas('request', fn ($r) => $r->where('borrower_id', $borrower->id))
            ->exists();

        DomainRuleException::unless(! $overdue, "{$borrower->name} has overdue items. They must be returned first.");
    }

    /** Units the borrower currently holds or has asked for. */
    public function activeUnits(User $borrower, ?int $exceptRequestId = null): int
    {
        return (int) BorrowItem::query()->holding()
            ->whereHas('item', fn ($i) => $i->where('tracking', '!=', TrackingType::Consumable->value))
            ->whereHas('request', fn ($r) => $r->where('borrower_id', $borrower->id)
                ->whereIn('status', RequestStatus::open())
                ->when($exceptRequestId, fn ($q) => $q->whereKeyNot($exceptRequestId)))
            ->sum('quantity');
    }

    public function assertEligible(User $borrower, int $addingUnits, ?int $exceptRequestId = null): void
    {
        DomainRuleException::unless($borrower->isActive(), 'This account is suspended.');
        $this->assertNoOverdue($borrower);

        $max = $this->settings->get('max_active_items');
        $current = $this->activeUnits($borrower, $exceptRequestId);

        DomainRuleException::unless(
            $current + $addingUnits <= $max,
            "Active item limit is {$max}. Already active: {$current}; this request adds {$addingUnits}."
        );
    }
}
