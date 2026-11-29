<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomCategoryRequest;
use App\Http\Requests\Admin\UpdateRoomCategoryRequest;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomCategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RoomCategory::class);

        $categories = RoomCategory::query()
            ->withCount(['rooms', 'bundles', 'facilities'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.room-categories.index', compact('categories'));
    }

    public function create(): View
    {
        Gate::authorize('create', RoomCategory::class);

        return view('admin.room-categories.form', ['category' => new RoomCategory()]);
    }

    public function store(StoreRoomCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', RoomCategory::class);

        RoomCategory::create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.room-categories.index')->with('success', 'Kategori room dibuat.');
    }

    public function show(RoomCategory $roomCategory): View
    {
        Gate::authorize('view', $roomCategory);

        $facilities = $roomCategory->facilities()->orderBy('sort_order')->get();
        $rooms = $roomCategory->rooms()->with('photos')->orderBy('name')->get();

        return view('admin.room-categories.detail', compact('roomCategory', 'facilities', 'rooms'));
    }

    public function edit(RoomCategory $roomCategory): View
    {
        Gate::authorize('view', $roomCategory);

        return view('admin.room-categories.form', ['category' => $roomCategory]);
    }

    public function update(UpdateRoomCategoryRequest $request, RoomCategory $roomCategory): RedirectResponse
    {
        Gate::authorize('update', $roomCategory);

        $roomCategory->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.room-categories.index')->with('success', 'Kategori room diperbarui.');
    }

    public function destroy(RoomCategory $roomCategory): RedirectResponse
    {
        Gate::authorize('update', $roomCategory);

        $roomsCount = $roomCategory->rooms()->count();
        $bundlesCount = $roomCategory->bundles()->count();

        $roomCategory->update(['is_active' => false]);

        return redirect()->route('admin.room-categories.index')
            ->with('success', "Room category {$roomCategory->name} deactivated. {$roomsCount} room(s) and {$bundlesCount} bundle(s) keep their category.");
    }

    public function facilities(RoomCategory $roomCategory): RedirectResponse
    {
        return redirect()->route('admin.room-facilities.index', $roomCategory);
    }
}