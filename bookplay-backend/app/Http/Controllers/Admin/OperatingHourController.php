<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOperatingHourRequest;
use App\Http\Requests\Admin\UpdateOperatingHourRequest;
use App\Models\OperatingHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OperatingHourController extends Controller
{
    private const DAY_NAMES = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    public function index(): View
    {
        Gate::authorize('viewAny', OperatingHour::class);

        $hours = OperatingHour::orderBy('day_of_week')->get();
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

        $data = $request->validated();
        $data['is_open'] = $request->boolean('is_open');

        if (!$data['is_open']) {
            $data['open_time'] = null;
            $data['close_time'] = null;
        }

        $dayName = self::DAY_NAMES[(int) $data['day_of_week']] ?? 'Day';
        OperatingHour::create($data);

        return redirect()->route('admin.operating-hours.index')
            ->with('success', "Operating hours for {$dayName} added.");
    }

    public function update(UpdateOperatingHourRequest $request, OperatingHour $operatingHour): RedirectResponse
    {
        Gate::authorize('update', $operatingHour);

        $data = $request->validated();
        $data['is_open'] = $request->boolean('is_open');

        if (!$data['is_open']) {
            $data['open_time'] = null;
            $data['close_time'] = null;
        }

        $operatingHour->update($data);

        return back()->with('success', 'Operating hours updated.');
    }

    public function destroy(Request $request, OperatingHour $operatingHour): RedirectResponse
    {
        Gate::authorize('delete', $operatingHour);

        $dayName = $operatingHour->day_name;
        $operatingHour->delete();

        return redirect()->route('admin.operating-hours.index')
            ->with('success', "Operating hours for {$dayName} removed. Bookings on that day will be rejected until it is configured again.");
    }
}