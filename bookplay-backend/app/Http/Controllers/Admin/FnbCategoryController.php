<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FnbCategory;
use App\Http\Requests\Admin\StoreFnbCategoryRequest;
use App\Http\Requests\Admin\UpdateFnbCategoryRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FnbCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', FnbCategory::class);
        return view('admin.fnb.categories.index', ['categories' => FnbCategory::withCount('items')->latest()->paginate(15)]);
    }

    public function create(): View
    {
        Gate::authorize('create', FnbCategory::class);
        return view('admin.fnb.categories.form', ['category' => new FnbCategory()]);
    }

    public function store(StoreFnbCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', FnbCategory::class);
        FnbCategory::create($request->validated() + ['is_active' => $request->boolean('is_active')]);
        return redirect()->route('admin.fnb.categories.index')->with('success', 'Category created.');
    }

    public function edit(FnbCategory $category): View
    {
        Gate::authorize('view', $category);
        return view('admin.fnb.categories.form', compact('category'));
    }

    public function update(UpdateFnbCategoryRequest $request, FnbCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);
        $category->update($request->validated() + ['is_active' => $request->boolean('is_active')]);
        return redirect()->route('admin.fnb.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(FnbCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        DB::transaction(function () use ($category): void {
            $category->items()->update(['is_available' => false]);
            $category->update(['is_active' => false]);
        });

        $itemsCount = $category->items()->count();

        return redirect()->route('admin.fnb.categories.index')
            ->with('success', "Category {$category->name} deactivated."
                . ($itemsCount > 0 ? " {$itemsCount} menu item(s) were also deactivated." : ''));
    }
}
