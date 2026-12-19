<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index()
    {
        return view('categories.index', ['categories' => Category::withCount('items')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->inventory->saveCategory(null, $this->validated($request), $request->user());

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        $this->inventory->saveCategory($category, $this->validated($request, $category), $request->user());

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category)
    {
        $this->inventory->deleteCategory($category, $request->user());

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category)],
            'description' => ['nullable', 'string', 'max:500'],
            'default_loan_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]) + ['requires_approval' => $request->boolean('requires_approval')];
    }
}
