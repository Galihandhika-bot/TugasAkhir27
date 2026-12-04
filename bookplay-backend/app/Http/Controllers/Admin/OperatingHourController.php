<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOperatingHourRequest;
use App\Http\Requests\Admin\UpdateOperatingHourRequest;
use App\Models\OperatingHour;
use App\Services\OperatingHourActions;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OperatingHourController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly OperatingHourActions $actions
    ) {
    }

    private const DAY_NAMES = OperatingHourActions::DAY_NAMES;

    public function index(): View
    {
        Gate::authorize('viewAny', OperatingHour::class);

        $hours = $this->branch->scope(OperatingHour::query())->orderBy('day_of_week')->get();
        $missingDays = collect(array_values(array_diff(array_keys(self::DAY_NAMES), $hours->pluck('day_of_week')->all())));

        return view('admin.operating-hours.index', [
            'hours' => $hours,
            'dayNames' => self::DAY_NAMES,
            'missingDays' => $missingDays,
        ]);
    }

    public function store(StoreOperatingHourRequest $request): RedirectResponse
    {
        Gate::authorize('create', OperatingHour::class);

        if ($this->branch->id() === null) {
            return back()->withErrors(['branch_id' => 'Pilih cabang tertentu di menu atas sebelum menambah jam operasional.'])->withInput();
        }

        $data = $this->actions->normalize($request->validated(), $request->boolean('is_open'));

        $branchId = $this->branch->id();

        if ($this->actions->duplicateExists((int) $data['day_of_week'], $branchId)) {
            return back()->withErrors(['day_of_week' => 'Jam operasional untuk hari itu sudah ada.'])->withInput();
        }

        $data['branch_id'] = $branchId;
        $dayName = self::DAY_NAMES[(int) $data['day_of_week']] ?? 'Day';
        OperatingHour::create($data);

        return redirect()->route('admin.operating-hours.index')
            ->with('success', "Operating hours for {$dayName} added.");
    }

    public function update(UpdateOperatingHourRequest $request, OperatingHour $operatingHour): RedirectResponse
    {
        Gate::authorize('update', $operatingHour);

        $operatingHour->update($this->actions->normalize($request->validated(), $request->boolean('is_open')));

        return back()->with('success', 'Operating hours updated.');
    }

    public function destroy(Request $request, OperatingHour $operatingHour): RedirectResponse
    {
        Gate::authorize('delete', $operatingHour);

        $message = $this->actions->delete($operatingHour);

        return redirect()->route('admin.operating-hours.index')->with('success', $message);
    }
}