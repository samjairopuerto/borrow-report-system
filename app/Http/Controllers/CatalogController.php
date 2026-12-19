<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Item;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request, AvailabilityService $availability)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:255'],
            'availability' => ['nullable', 'in:available,unavailable'],
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = $filters['from'] ?? today()->toDateString();
        $to = max($from, $filters['to'] ?? $from);

        $query = Item::query()->with('category')->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['location'] ?? null, fn ($q, $v) => $q->where('location', $v))
            ->when(! $request->user()->isStaff(), fn ($q) => $q->whereNotIn('status', [ItemStatus::Lost->value, ItemStatus::Retired->value]))
            ->orderBy('name')->orderBy('asset_tag');

        $attach = fn (Item $item) => $item->setAttribute('free', $availability->available($item, $from, $to));

        if ($wanted = $filters['availability'] ?? null) {
            // Availability depends on date overlap, so filter first, then paginate.
            $all = $query->get()->each($attach)->filter(fn ($i) => ($i->free > 0) === ($wanted === 'available'))->values();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $items = new LengthAwarePaginator($all->forPage($page, self::PER_PAGE), $all->count(), self::PER_PAGE, $page, ['path' => $request->url()]);
        } else {
            $items = $query->paginate(self::PER_PAGE);
            $items->getCollection()->each($attach);
        }

        return view('catalog.index', [
            'items' => $items->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'locations' => Item::whereNotNull('location')->distinct()->orderBy('location')->pluck('location'),
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'cart' => session('cart', []),
        ]);
    }

    public function show(Request $request, Item $item, AvailabilityService $availability)
    {
        $staff = $request->user()->isStaff();
        abort_if(! $staff && in_array($item->status, [ItemStatus::Lost, ItemStatus::Retired], true), 404);

        return view('catalog.show', [
            'item' => $item->load('category'),
            'free' => $availability->available($item, today()->toDateString(), today()->toDateString()),
            // Dates only, so borrowers can plan without seeing who booked.
            'bookings' => $item->borrowItems()->holding()->with('request.borrower')->get()->sortBy('request.pickup_date'),
            'history' => $staff ? $item->borrowItems()->whereNotNull('checked_out_at')->with('request.borrower')->latest('checked_out_at')->limit(20)->get() : collect(),
        ]);
    }
}
