<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\SettingsService;
use Illuminate\Http\Request;

/** The borrower's selection, kept in the session until the request is submitted. */
class CartController extends Controller
{
    public function show(SettingsService $settings)
    {
        $items = Item::with('category')->findMany(array_keys(session('cart', [])));
        $days = min($items->min('category.default_loan_days') ?? 1, $settings->get('max_loan_days'));

        return view('requests.create', [
            'items' => $items,
            'cart' => session('cart', []),
            'defaultDue' => today()->addDays($days)->toDateString(),
            'maxDays' => $settings->get('max_loan_days'),
            'maxDate' => today()->addDays($settings->get('max_advance_days'))->toDateString(),
        ]);
    }

    public function add(Request $request, Item $item)
    {
        abort_if($item->status->isUnloanable(), 422, 'This item cannot be borrowed.');
        $cart = $request->session()->get('cart', []);
        $cart[$item->id] = $item->isSerialized() ? 1 : ($cart[$item->id] ?? 0) + 1;
        $request->session()->put('cart', $cart);

        return back()->with('success', "{$item->name} added to your request.");
    }

    public function remove(Request $request, int $item)
    {
        $request->session()->forget("cart.{$item}");

        return back();
    }
}
