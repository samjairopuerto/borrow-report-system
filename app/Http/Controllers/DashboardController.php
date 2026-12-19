<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Models\BorrowItem;
use App\Models\BorrowRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $staff = $user->isStaff();

        // Borrowers only ever see their own records; staff see everything.
        $requests = fn () => BorrowRequest::query()->with(['borrower', 'lines.item'])
            ->when(! $staff, fn ($q) => $q->where('borrower_id', $user->id));
        $out = fn () => BorrowItem::query()->out()->with(['item', 'request.borrower'])
            ->when(! $staff, fn ($q) => $q->whereHas('request', fn ($r) => $r->where('borrower_id', $user->id)));

        $loans = $out()->get()->sortBy(fn ($l) => $l->request->due_date);
        $today = today()->toDateString();

        return view('dashboard', [
            'staff' => $staff,
            'active' => $loans,
            'overdue' => $loans->filter->isOverdueNow(),
            'dueToday' => $loans->filter(fn ($l) => $l->request->due_date->toDateString() === $today),
            'pending' => $requests()->where('status', RequestStatus::Pending->value)->oldest('requested_at')->get(),
            'pickups' => $requests()->awaitingPickup()->orderBy('pickup_date')->get(),
            // Reserved units that have since become unusable and need a custodian's attention.
            'blocked' => $staff ? BorrowItem::query()->holding()->whereNull('checked_out_at')
                ->whereHas('item', fn ($i) => $i->whereIn('status', [ItemStatus::Maintenance->value, ItemStatus::Lost->value]))
                ->with(['item', 'request.borrower'])->get() : collect(),
        ]);
    }
}
