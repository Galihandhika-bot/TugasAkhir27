<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\FnbItem;
use App\Models\RoomCategory;
use App\Services\BundleActions;
use App\Support\BranchContext;
use App\Http\Requests\Admin\StoreBundleRequest;
use App\Http\Requests\Admin\UpdateBundleRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BundleController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly BundleActions $actions
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Bundle::class);

        return view('admin.bundles.index', [
            'bundles' => $this->branch->scope(Bundle::with(['category', 'fnbItems']))->withCount('bookings')->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Bundle::class);

        return view('admin.bundles.form', [
            'bundle' => new Bundle(),
            'categories' => RoomCategory::query()->orderBy('name')->get(),
            'fnbItems' => $this->branch->scope(FnbItem::with('category'))->where('is_available', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreBundleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Bundle::class);

        if ($this->branch->id() === null) {
            return back()->withErrors(['branch_id' => 'Pilih cabang tertentu di menu atas sebelum menambah bundling.'])->withInput();
        }

        $bundle = Bundle::create($this->actions->withCategory($request->validated()) + [
            'branch_id' => $this->branch->id(),
            'is_active' => $request->boolean('is_active'),
        ]);
        $this->actions->syncFnbItems($bundle, $request->validated('fnb_items') ?? []);

        return redirect()->route('admin.bundles.index')->with('success', 'Bundling dibuat.');
    }

    public function edit(Bundle $bundle): View
    {
        Gate::authorize('view', $bundle);

        return view('admin.bundles.form', [
            'bundle' => $bundle->load(['fnbItems.category']),
            'categories' => RoomCategory::query()->orderBy('name')->get(),
            'fnbItems' => FnbItem::with('category')->where('is_available', true)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateBundleRequest $request, Bundle $bundle): RedirectResponse
    {
        Gate::authorize('update', $bundle);

        $bundle->update($this->actions->withCategory($request->validated()) + ['is_active' => $request->boolean('is_active')]);
        $this->actions->syncFnbItems($bundle, $request->validated('fnb_items') ?? []);

        return redirect()->route('admin.bundles.index')->with('success', 'Bundling diperbarui.');
    }

    public function destroy(Bundle $bundle): RedirectResponse
    {
        if ($bundle->bookings()->exists()) {
            Gate::authorize('deactivate', $bundle);
            $bundle->update(['is_active' => false]);

            return back()->with('success', "Bundle {$bundle->name} was deactivated because it has booking history.");
        }
        Gate::authorize('delete', $bundle);
        $bundle->delete();

        return redirect()->route('admin.bundles.index')->with('success', 'Bundle deleted.');
    }
}
