<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request)
    {
        $status = ItemStatus::tryFrom((string) $request->query('status'));

        return view('items.index', [
            'items' => Item::with('category')->search($request->string('q')->toString())
                ->when($status, fn ($q) => $q->where('status', $status->value))
                ->orderBy('asset_tag')->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('items.form', ['item' => new Item, 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(ItemRequest $request)
    {
        $item = $this->inventory->createItem($request->data(), $request->user());

        return redirect()->route('items.index')->with('success', "{$item->asset_tag} added.");
    }

    public function edit(Item $item)
    {
        return view('items.form', ['item' => $item, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(ItemRequest $request, Item $item)
    {
        $this->inventory->updateItem($item, $request->data(), $request->user());

        return redirect()->route('items.index')->with('success', 'Item updated.');
    }

    public function status(Request $request, Item $item)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ItemStatus::class)],
            'notes' => ['required', 'string', 'max:500'],
        ]);
        $this->inventory->setStatus($item, ItemStatus::from($data['status']), $request->user(), $data['notes']);

        return back()->with('success', 'Status updated.');
    }

    public function destroy(Request $request, Item $item)
    {
        $result = $this->inventory->removeItem($item, $request->user());

        return redirect()->route('items.index')->with('success', $result === 'retired' ? 'Item has loan history, so it was retired.' : 'Item deleted.');
    }
}
