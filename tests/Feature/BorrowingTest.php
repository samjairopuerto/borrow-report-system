<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Exceptions\DomainRuleException;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BorrowRequestService;
use App\Services\Checklist;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\ReturnService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BorrowingTest extends TestCase
{
    use RefreshDatabase;

    private User $borrower;

    private User $other;

    private User $staff;

    private Category $laptops;

    private Category $cables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->borrower = User::factory()->create();
        $this->other = User::factory()->create();
        $this->staff = User::factory()->create(['role' => 'custodian']);
        $this->laptops = Category::create(['name' => 'Laptops', 'requires_approval' => true]);
        $this->cables = Category::create(['name' => 'Cables', 'requires_approval' => false]);
    }

    private function item(string $tag = 'LT-1', array $attributes = [], ?Category $category = null): Item
    {
        return Item::create($attributes + [
            'asset_tag' => $tag, 'name' => "Item {$tag}", 'category_id' => ($category ?? $this->laptops)->id, 'accessories' => ['Charger'],
        ]);
    }

    private function submit(User $who, array $quantities, int $from = 0, int $to = 2): BorrowRequest
    {
        return app(BorrowRequestService::class)->submit(
            $who, $quantities, today()->addDays($from)->toDateString(), today()->addDays($to)->toDateString(), 'Testing purpose'
        );
    }

    private function approved(Item $item, ?User $who = null): BorrowRequest
    {
        return app(BorrowRequestService::class)->approve($this->submit($who ?? $this->borrower, [$item->id => 1]), $this->staff);
    }

    private function checkOut(BorrowRequest $request): BorrowRequest
    {
        $lines = $request->lines()->with('item')->whereNull('checked_out_at')->get()
            ->mapWithKeys(fn ($l) => [$l->id => ['condition' => 'Good', 'checks' => array_keys(Checklist::for($l->item))]])->all();

        return app(CheckoutService::class)->checkOut($request, $this->staff, $lines, true);
    }

    private function giveBack(BorrowRequest $request, array $extra = []): BorrowRequest
    {
        $lines = $request->lines()->get()
            ->mapWithKeys(fn ($l) => [$l->id => $extra + ['condition' => 'Fine', 'checks' => collect($l->checkout_checklist)->pluck('key')->all()]])->all();

        return app(ReturnService::class)->receive($request, $this->staff, $lines);
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected refusal: {$message}");
        } catch (DomainRuleException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_full_lifecycle_updates_statuses_and_writes_the_audit_trail(): void
    {
        $item = $this->item();
        $request = $this->submit($this->borrower, [$item->id => 1]);
        $this->assertSame(RequestStatus::Pending, $request->status);
        $this->assertSame(ItemStatus::Reserved, $item->fresh()->status);

        $request = app(BorrowRequestService::class)->approve($request, $this->staff);
        $this->checkOut($request);
        $this->assertSame(ItemStatus::CheckedOut, $item->fresh()->status);

        $request = $this->giveBack($request);
        $this->assertSame(RequestStatus::Completed, $request->status);
        $this->assertSame(ItemStatus::Available, $item->fresh()->status);

        foreach (['request.submitted', 'request.approved', 'item.checked_out', 'item.returned'] as $action) {
            $this->assertTrue(AuditLog::where('action', $action)->exists(), $action);
        }
        $log = AuditLog::where('action', 'item.checked_out')->first();
        $this->assertSame('reserved', $log->metadata_json['before']['status']);
        $this->assertSame('checked_out', $log->metadata_json['after']['status']);
    }

    public function test_overlapping_dates_cannot_be_double_booked_but_later_dates_can(): void
    {
        $item = $this->item();
        $this->submit($this->borrower, [$item->id => 1], 0, 2);

        $this->assertRefused('not available', fn () => $this->submit($this->other, [$item->id => 1], 2, 4));
        $this->assertSame(RequestStatus::Pending, $this->submit($this->other, [$item->id => 1], 3, 4)->status);
    }

    public function test_quantity_stock_uses_peak_demand_not_the_sum_of_bookings(): void
    {
        $cable = $this->item('CB2', ['tracking' => 'quantity', 'quantity_total' => 2], $this->cables);
        $this->submit($this->borrower, [$cable->id => 1], 0, 1);
        $this->submit($this->other, [$cable->id => 1], 3, 4);

        $availability = app(AvailabilityService::class);
        $this->assertSame(1, $availability->available($cable, today()->toDateString(), today()->addDays(5)->toDateString()));
    }

    public function test_item_still_out_after_its_due_date_blocks_future_bookings(): void
    {
        $item = $this->item();
        $this->checkOut($this->approved($item));
        $this->travel(5)->days();

        $this->assertRefused('not available', fn () => $this->submit($this->other, [$item->id => 1], 3, 4));
    }

    public function test_overdue_borrower_is_blocked_and_late_return_is_flagged(): void
    {
        $item = $this->item();
        $request = $this->approved($item);
        $this->checkOut($request);
        $this->travel(5)->days();

        $this->assertRefused('overdue', fn () => $this->submit($this->borrower, [$this->item('LT-2')->id => 1]));

        $this->giveBack($request);
        $this->assertTrue($request->lines()->first()->is_overdue);
    }

    public function test_active_item_limit_and_date_rules(): void
    {
        $cable = $this->item('CB', ['tracking' => 'quantity', 'quantity_total' => 20], $this->cables);

        $this->assertRefused('limit is 5', fn () => $this->submit($this->borrower, [$cable->id => 6]));
        $this->assertRefused('at most 14 days', fn () => $this->submit($this->borrower, [$cable->id => 1], 0, 15));
        $this->assertRefused('past', fn () => $this->submit($this->borrower, [$cable->id => 1], -1, 1));
        $this->assertRefused('before the pickup', fn () => $this->submit($this->borrower, [$cable->id => 1], 3, 1));
    }

    public function test_low_risk_requests_are_auto_approved(): void
    {
        $cable = $this->item('CB', [], $this->cables);
        $this->assertSame(RequestStatus::Approved, $this->submit($this->borrower, [$cable->id => 1])->status);
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $item = $this->item();
        $pending = $this->submit($this->borrower, [$item->id => 1]);
        $line = $pending->lines()->first();
        $record = [$line->id => ['condition' => 'x']];

        $this->assertRefused('cannot be checked out', fn () => app(CheckoutService::class)->checkOut($pending, $this->staff, $record, true));
        $this->assertRefused('never checked out', fn () => app(ReturnService::class)->receive($pending, $this->staff, $record));

        $request = app(BorrowRequestService::class)->approve($pending, $this->staff);
        $this->assertRefused('already been decided', fn () => app(BorrowRequestService::class)->approve($request, $this->staff));
        $this->assertRefused('identity', fn () => app(CheckoutService::class)->checkOut($request, $this->staff, $record, false));

        $this->checkOut($request);
        $this->assertRefused('already checked out', fn () => app(CheckoutService::class)->checkOut($request->fresh(), $this->staff, $record, true));
        $this->assertRefused('nothing handed over', fn () => app(BorrowRequestService::class)->cancel($request->fresh(), $this->borrower));

        $this->giveBack($request);
        $this->assertRefused('already been returned', fn () => $this->giveBack($request->fresh()));
    }

    public function test_staff_cannot_approve_their_own_request(): void
    {
        $request = $this->submit($this->staff, [$this->item()->id => 1]);
        $this->assertRefused('your own request', fn () => app(BorrowRequestService::class)->approve($request, $this->staff));
    }

    public function test_missing_accessory_or_damage_sends_item_to_maintenance(): void
    {
        $item = $this->item();
        $request = $this->approved($item);
        $this->checkOut($request);
        $this->giveBack($request, ['checks' => ['intact', 'works']]);

        $this->assertTrue($request->lines()->first()->has_missing_accessories);
        $this->assertSame(ItemStatus::Maintenance, $item->fresh()->status);
        $this->assertRefused('not available', fn () => $this->submit($this->other, [$item->id => 1]));
    }

    public function test_partial_handover_and_partial_return(): void
    {
        [$a, $b] = [$this->item('A'), $this->item('B')];
        $request = app(BorrowRequestService::class)->approve($this->submit($this->borrower, [$a->id => 1, $b->id => 1]), $this->staff);
        [$first, $second] = $request->lines()->orderBy('id')->get()->all();

        $request = app(CheckoutService::class)->checkOut($request, $this->staff, [$first->id => ['condition' => 'ok']], true);
        $this->assertSame(RequestStatus::PartiallyFulfilled, $request->status);

        app(BorrowRequestService::class)->releaseLine($second, $this->staff, 'Not needed');
        $this->assertSame(ItemStatus::Available, $b->fresh()->status);

        $request = app(ReturnService::class)->receive($request->fresh(), $this->staff, [$first->id => ['condition' => 'ok']]);
        $this->assertSame(RequestStatus::Completed, $request->status);
    }

    public function test_consumables_are_deducted_and_lost_stock_is_written_off(): void
    {
        $battery = $this->item('AA', ['tracking' => 'consumable', 'quantity_total' => 10, 'accessories' => []], $this->cables);
        $cable = $this->item('CB', ['tracking' => 'quantity', 'quantity_total' => 10, 'accessories' => []], $this->cables);

        $issued = $this->checkOut($this->submit($this->borrower, [$battery->id => 4]));
        $this->assertSame(RequestStatus::Completed, $issued->status);
        $this->assertSame(6, $battery->fresh()->quantity_total);

        $lent = $this->submit($this->borrower, [$cable->id => 3]);
        $this->checkOut($lent);
        $this->giveBack($lent, ['written_off' => 1]);
        $this->assertSame(9, $cable->fresh()->quantity_total);
    }

    public function test_items_with_history_are_retired_and_unused_items_soft_deleted(): void
    {
        $used = $this->item('USED');
        $unused = $this->item('NEW');
        $request = $this->approved($used);
        $inventory = app(InventoryService::class);

        $this->assertRefused('reserved or checked out', fn () => $inventory->removeItem($used, $this->staff));
        $this->checkOut($request);
        $this->assertRefused('checked out', fn () => $inventory->setStatus($used, ItemStatus::Maintenance, $this->staff, 'x'));
        $this->giveBack($request);

        $this->assertSame('retired', $inventory->removeItem($used, $this->staff));
        $this->assertSame('deleted', $inventory->removeItem($unused, $this->staff));
        $this->assertSoftDeleted($unused);
    }

    public function test_uncollected_reservations_expire(): void
    {
        $item = $this->item();
        $request = $this->approved($item);
        $this->travel(3)->days();
        $this->artisan('loans:refresh')->assertSuccessful();

        $this->assertSame(RequestStatus::Cancelled, $request->fresh()->status);
        $this->assertSame(ItemStatus::Available, $item->fresh()->status);
    }

    public function test_database_rejects_two_open_checkouts_of_one_asset(): void
    {
        $item = $this->item();
        $first = $this->approved($item);
        $this->checkOut($first);
        $second = BorrowRequest::create($first->only(['borrower_id', 'requested_at', 'pickup_date', 'due_date', 'purpose']) + ['status' => 'approved']);

        $this->expectException(QueryException::class);
        $second->lines()->create(['item_id' => $item->id, 'active_asset_id' => $item->id]);
    }

    public function test_audit_log_cannot_be_changed_even_with_raw_queries(): void
    {
        $this->submit($this->borrower, [$this->item()->id => 1]);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->delete();
    }
}
