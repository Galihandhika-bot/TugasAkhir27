<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $logs = $this->branch->scope(ActivityLog::query())
            ->with(['user', 'branch'])
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')->toString()))
            ->when($request->filled('date'), fn ($query) => $query->whereDate('created_at', $request->string('date')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(function ($inner) use ($search): void {
                    $inner->where('description', 'like', $search)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $search));
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $actions = ActivityLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('admin.activity-logs.index', compact('logs', 'actions'));
    }
}
