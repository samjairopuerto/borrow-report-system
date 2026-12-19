<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ReturnRequest;
use App\Models\BorrowRequest;
use App\Services\CheckoutService;
use App\Services\ReturnService;

/** Custodian check-out and return screens. */
class HandoverController extends Controller
{
    public function checkoutForm(BorrowRequest $borrowRequest)
    {
        $loan = $borrowRequest->load(['borrower', 'lines.item']);

        return view('handover.checkout', [
            'loan' => $loan,
            'lines' => $loan->lines->filter(fn ($l) => $l->checked_out_at === null && $l->released_at === null),
        ]);
    }

    public function checkout(CheckoutRequest $request, BorrowRequest $borrowRequest, CheckoutService $service)
    {
        $service->checkOut($borrowRequest, $request->user(), $request->validated('lines'), true);

        return redirect()->route('requests.show', $borrowRequest)->with('success', 'Items checked out.');
    }

    public function returnForm(BorrowRequest $borrowRequest)
    {
        $loan = $borrowRequest->load(['borrower', 'lines.item', 'lines.request']);

        return view('handover.return', ['loan' => $loan, 'lines' => $loan->lines->filter->isOut()]);
    }

    public function receive(ReturnRequest $request, BorrowRequest $borrowRequest, ReturnService $service)
    {
        $service->receive($borrowRequest, $request->user(), $request->validated('lines'));

        return redirect()->route('requests.show', $borrowRequest)->with('success', 'Return recorded.');
    }
}
