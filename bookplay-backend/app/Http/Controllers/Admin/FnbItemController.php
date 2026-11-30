<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Support\BranchContext;
use App\Http\Requests\Admin\StoreFnbItemRequest;
use App\Http\Requests\Admin\UpdateFnbItemRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FnbItemController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', FnbItem::class);
        // Dikelompokkan per kategori agar daftar menu mudah dipindai admin.
        $items = $this->branch->scope(FnbItem::with('category'))
            ->get()
            ->sortBy(fn (FnbItem $item) => mb_strtolower(($item->category?->name ?? 'zzz').'|'.$item->name));

        return view('admin.fnb.items.index', [
            'groups' => $items->groupBy(fn (FnbItem $item) => $item->category?->name ?? 'Tanpa kategori'),
            'itemCount' => $items->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', FnbItem::class);
        return view('admin.fnb.items.form', ['item' => new FnbItem(), 'categories' => FnbCategory::query()->orderBy('name')->get()]);
    }

    public function store(StoreFnbItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', FnbItem::class);

        if ($this->branch->id() === null) {
            return back()->withErrors(['branch_id' => 'Pilih cabang tertentu di menu atas sebelum menambah item F&B.'])->withInput();
        }

        $data = $request->validated();
        $data['fnb_category_id'] = $data['category_id'];
        unset($data['category_id']);
        FnbItem::create($data + [
            'branch_id' => $this->branch->id(),
            'is_available' => $request->boolean('is_available'),
        ]);
        return redirect()->route('admin.fnb.items.index')->with('success', 'Item created.');
    }

    public function edit(FnbItem $item): View
    {
        Gate::authorize('view', $item);
        return view('admin.fnb.items.form', [
            'item' => $item,
            'categories' => FnbCategory::query()
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(UpdateFnbItemRequest $request, FnbItem $item): RedirectResponse
    {
        Gate::authorize('update', $item);
        $data = $request->validated();
        $data['fnb_category_id'] = $data['category_id'];
        unset($data['category_id']);
        $item->update($data + ['is_available' => $request->boolean('is_available')]);
        return redirect()->route('admin.fnb.items.index')->with('success', 'Item updated.');
    }

    public function destroy(FnbItem $item): RedirectResponse
    {
        if ($item->bookingItems()->exists()) {
            Gate::authorize('deactivate', $item);
            $item->update(['is_available' => false]);
            return back()->with('success', "Item {$item->name} was deactivated because it has booking history.");
        }
        Gate::authorize('delete', $item);
        $item->delete();
        return redirect()->route('admin.fnb.items.index')->with('success', 'Item deleted.');
    }
}
