<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreBorrowRequest;
use App\Models\BorrowItem;
use App\Models\BorrowRequest;
use App\Services\BorrowRequestService;
use Illuminate\Http\Request;

class BorrowRequestController extends Controller
{
    public function __construct(private BorrowRequestService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $status = RequestStatus::tryFrom((string) $request->query('status'));

        return view('requests.index', [
            'requests' => BorrowRequest::query()->with(['borrower', 'lines.item'])
                ->when(! $user->isStaff(), fn ($q) => $q->where('borrower_id', $user->id))
                ->when($status, fn ($q) => $q->where('status', $status->value))
                ->latest('requested_at')->latest('id')->paginate(15)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function store(StoreBorrowRequest $request)
    {
        $data = $request->validated();
        // Only items that are actually in the cart can be submitted.
        $quantities = array_map('intval', array_intersect_key($data['quantities'], session('cart', [])));

        $created = $this->service->submit($request->user(), $quantities, $data['pickup_date'], $data['due_date'], $data['purpose']);
        $request->session()->forget('cart');

        return redirect()->route('requests.show', $created)->with('success',
            $created->auto_approved ? 'Request approved automatically. Collect it on the pickup date.' : 'Request submitted for approval.');
    }

    public function show(Request $request, BorrowRequest $borrowRequest)
    {
        abort_unless($request->user()->isStaff() || $borrowRequest->borrower_id === $request->user()->id, 403);

        return view('requests.show', [
            'loan' => $borrowRequest->load(['borrower', 'approver', 'lines.item', 'lines.checkedOutBy', 'lines.returnedBy', 'lines.request']),
        ]);
    }

    public function approve(Request $request, BorrowRequest $borrowRequest)
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);
        $this->service->approve($borrowRequest, $request->user(), $data['notes'] ?? null);

        return back()->with('success', 'Request approved.');
    }

    public function reject(Request $request, BorrowRequest $borrowRequest)
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:500']]);
        $this->service->reject($borrowRequest, $request->user(), $data['notes']);

        return back()->with('success', 'Request rejected.');
    }

    public function cancel(Request $request, BorrowRequest $borrowRequest)
    {
        $this->service->cancel($borrowRequest, $request->user());

        return back()->with('success', 'Request cancelled.');
    }

    public function release(Request $request, BorrowItem $line)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->service->releaseLine($line, $request->user(), $data['reason']);

        return back()->with('success', 'Item released from the request.');
    }
}
