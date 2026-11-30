<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\BranchContext;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Requests\Admin\DeleteUserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $users = User::query()->withCount('bookings')
            ->when(! $request->user()->isSuperAdmin(), function ($query): void {
                // Direktori pelanggan bersifat global: pelanggan bisa booking di
                // cabang mana pun. Data booking/transaksi tetap dipisah per cabang.
                $query->where('role', 'user');
            })
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest()->paginate(20)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $user->loadCount('bookings');

        // Admin cabang hanya melihat riwayat booking cabangnya sendiri.
        $user->setRelation('bookings', $user->bookings()
            ->with(['room', 'transaction'])
            ->when(! auth()->user()->isSuperAdmin(), fn ($query) => $query->where('branch_id', $this->branch->id()))
            ->latest('booking_date')
            ->get());

        return view('admin.users.show', compact('user'));
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot change your own role.']);
        }
        Gate::authorize('update', $user);
        $user->update(['role' => $request->validated('role')]);
        return back()->with('success', 'User role updated.');
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot deactivate yourself.']);
        }
        Gate::authorize('update', $user);
        $user->update(['status' => $request->validated('status')]);
        return back()->with('success', 'User status updated.');
    }

    public function destroy(DeleteUserRequest $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot delete yourself.']);
        }
        Gate::authorize('delete', $user);
        
        $user->bookings()->delete();
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
