<?php

namespace Database\Seeders;

use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\BorrowRequestService;
use App\Services\Checklist;
use App\Services\CheckoutService;
use App\Services\OverdueService;
use App\Services\ReturnService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Demo data. Loans are created through the real services (with the clock moved
 * back) so statuses and audit history are exactly what the app would produce.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data has known passwords. Use `php artisan app:create-admin` in production.');
        }

        $users = $this->users();
        $items = $this->inventory();
        $this->loans($users, $items);
    }

    /** @return array<string, User> */
    private function users(): array
    {
        $rows = [
            'admin' => ['Ada Admin', 'admin@example.com', 'admin', 'IT Office', 'EMP-001'],
            'custodian' => ['Carlo Custodian', 'custodian@example.com', 'custodian', 'IT Office', 'EMP-002'],
            'maria' => ['Maria Santos', 'maria@example.com', 'borrower', 'BSIT', '2023-0001'],
            'juan' => ['Juan Dela Cruz', 'juan@example.com', 'borrower', 'BSCS', '2023-0002'],
            'liza' => ['Liza Reyes', 'liza@example.com', 'borrower', 'QA Team', 'EMP-014'],
            'paolo' => ['Paolo Garcia', 'paolo@example.com', 'borrower', 'Faculty', 'EMP-020'],
        ];

        return array_map(fn ($r) => User::create([
            'name' => $r[0], 'email' => $r[1], 'role' => $r[2], 'department' => $r[3], 'id_number' => $r[4],
            'password' => 'password', 'is_trusted' => $r[1] === 'paolo@example.com',
        ]), $rows);
    }

    /** @return array<string, Item> keyed by asset tag */
    private function inventory(): array
    {
        $categories = [];
        foreach ([
            'Laptops' => [3, true], 'Test Devices' => [7, true], 'Cameras & AV' => [3, true],
            'Peripherals' => [5, false], 'Cables & Adapters' => [7, false], 'Consumables' => [1, false],
        ] as $name => [$days, $approval]) {
            $categories[$name] = Category::create(['name' => $name, 'default_loan_days' => $days, 'requires_approval' => $approval]);
        }

        $rows = [
            // tag, category, name, brand/model, serial, location, accessories, tracking, quantity
            ['LT-001', 'Laptops', 'Dev laptop A', 'Lenovo ThinkPad T14', 'PF3X1001', 'IT Room', ['Charger', 'Laptop bag']],
            ['LT-002', 'Laptops', 'Dev laptop B', 'Lenovo ThinkPad T14', 'PF3X1002', 'IT Room', ['Charger', 'Laptop bag']],
            ['LT-003', 'Laptops', 'MacBook (iOS builds)', 'Apple MacBook Pro 14', 'C02XK003', 'IT Room', ['Charger']],
            ['TD-001', 'Test Devices', 'Android test phone', 'Samsung Galaxy A55', 'R58T001', 'QA Lab', ['USB-C cable']],
            ['TD-002', 'Test Devices', 'iOS test phone', 'Apple iPhone 15', 'F2LX002', 'QA Lab', ['Lightning/USB-C cable']],
            ['TD-003', 'Test Devices', 'Test tablet', 'Apple iPad 10th gen', 'DMPX003', 'QA Lab', ['Charger']],
            ['AV-001', 'Cameras & AV', 'DSLR camera', 'Canon EOS 250D', 'CN250001', 'AV Cabinet', ['Battery', 'Charger', 'SD card']],
            ['AV-002', 'Cameras & AV', 'Portable projector', 'Epson EB-FH06', 'EPFH002', 'AV Cabinet', ['Power cord', 'HDMI cable', 'Remote']],
            ['PR-001', 'Peripherals', 'Mechanical keyboard', 'Keychron K8', 'KC8001', 'IT Room', []],
            ['PR-002', 'Peripherals', 'External monitor', 'Dell P2424H', 'DL24002', 'IT Room', ['Power cord', 'DisplayPort cable']],
            ['CB-HDMI', 'Cables & Adapters', 'HDMI cable 2m', 'Generic', null, 'Cable Drawer', [], 'quantity', 20],
            ['CB-USBC', 'Cables & Adapters', 'USB-C multiport adapter', 'Anker 7-in-1', null, 'Cable Drawer', [], 'quantity', 8],
            ['CS-AA', 'Consumables', 'AA battery', 'Energizer', null, 'Cable Drawer', [], 'consumable', 48],
        ];

        $items = [];
        foreach ($rows as $r) {
            $items[$r[0]] = Item::create([
                'asset_tag' => $r[0], 'category_id' => $categories[$r[1]]->id, 'name' => $r[2], 'brand_model' => $r[3],
                'serial_number' => $r[4], 'location' => $r[5], 'accessories' => $r[6],
                'tracking' => $r[7] ?? 'serialized', 'quantity_total' => $r[8] ?? 1,
            ]);
        }

        return $items;
    }

    private function loans(array $u, array $items): void
    {
        $requests = app(BorrowRequestService::class);
        $today = today();

        // Submit (and optionally approve / collect) as of N days ago.
        $loan = function (string $who, array $tags, int $startedDaysAgo, int $length, string $purpose, bool $approve = true, bool $collect = true) use ($u, $items, $requests, $today): BorrowRequest {
            Carbon::setTestNow($today->copy()->subDays($startedDaysAgo)->setTime(9, 0));

            $quantities = [];
            foreach ($tags as $tag => $qty) {
                $quantities[$items[$tag]->id] = $qty;
            }
            $request = $requests->submit($u[$who], $quantities, today()->toDateString(), today()->addDays($length)->toDateString(), $purpose);

            if ($approve && $request->status->value === 'pending') {
                $request = $requests->approve($request, $u['custodian']);
            }
            if ($approve && $collect) {
                $lines = $request->lines()->with('item')->get()->mapWithKeys(fn ($l) => [$l->id => [
                    'condition' => 'Good working condition', 'checks' => array_keys(Checklist::for($l->item)),
                ]])->all();
                $request = app(CheckoutService::class)->checkOut($request, $u['custodian'], $lines, true);
            }

            return $request;
        };

        $return = function (BorrowRequest $request, int $daysAgo, bool $damaged = false) use ($u, $today): void {
            Carbon::setTestNow($today->copy()->subDays($daysAgo)->setTime(16, 0));
            $lines = $request->lines()->get()->mapWithKeys(fn ($l) => [$l->id => [
                'condition' => $damaged ? 'Cracked corner on the screen' : 'Returned in good condition',
                'checks' => collect($l->checkout_checklist)->pluck('key')->all(),
                'damaged' => $damaged,
            ]])->all();
            app(ReturnService::class)->receive($request, $u['custodian'], $lines);
        };

        // History: one clean return, one damaged return (leaves TD-003 in maintenance).
        $return($loan('maria', ['LT-002' => 1], 20, 3, 'Capstone defense rehearsal'), 17);
        $return($loan('liza', ['TD-003' => 1], 12, 5, 'Tablet layout testing'), 8, damaged: true);

        // Overdue: due 4 days ago and still out.
        $loan('juan', ['LT-001' => 1, 'CB-HDMI' => 1], 10, 6, 'Thesis data processing');
        // Active and not yet due.
        $loan('liza', ['TD-001' => 1], 2, 7, 'Regression testing for the mobile app');
        // Due today.
        $loan('maria', ['AV-001' => 1], 2, 2, 'Org event documentation');
        // Trusted borrower, approved and waiting for pickup today.
        $loan('paolo', ['AV-002' => 1, 'CB-USBC' => 1], 0, 2, 'Seminar presentation', collect: false);
        // Waiting for approval.
        $loan('maria', ['LT-003' => 1], 0, 3, 'iOS build for class project', approve: false);

        Carbon::setTestNow();
        app(OverdueService::class)->flag();
    }
}
