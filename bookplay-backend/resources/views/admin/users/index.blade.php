@extends('layouts.admin')
@section('title', 'Users')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Accounts, roles and access status</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Users</h2>
    </div>
</div>

<form method="get" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[240px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Search</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Name or email" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <x-app-button type="submit" variant="secondary">
        <x-icon name="search" class="size-4" />
        Search
    </x-app-button>
    @if (request()->filled('search'))
        <x-app-button href="{{ route('admin.users.index') }}" variant="ghost">Reset</x-app-button>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Email</th>
                <th class="p-3">Role</th>
                <th class="p-3">Status</th>
                <th class="p-3">Bookings</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                @php $isSelf = $user->is(auth()->user()); @endphp
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">
                        {{ $user->name }}
                        @if ($isSelf)
                            <span class="ml-1 rounded bg-surface-variant px-1.5 py-0.5 text-[10px] font-semibold uppercase text-text-muted">You</span>
                        @endif
                    </td>
                    <td class="p-3">{{ $user->email }}</td>
                    <td class="p-3">
                        @if ($isSelf)
                            <span class="text-text-secondary">{{ $user->role }}</span>
                        @else
                            <form method="post" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="role" class="rounded-lg border border-border p-1.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                    @foreach (['user', 'admin'] as $role)
                                        <option value="{{ $role }}" @selected($user->role === $role)>{{ $role }}</option>
                                    @endforeach
                                </select>
                                <x-app-button type="submit" variant="secondary" size="sm">
                                    <x-icon name="save" class="size-4" />
                                    Save
                                </x-app-button>
                            </form>
                        @endif
                    </td>
                    <td class="p-3">
                        @if ($isSelf)
                            <span class="text-text-secondary">{{ $user->status }}</span>
                        @else
                            <form method="post" action="{{ route('admin.users.status', $user) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="rounded-lg border border-border p-1.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                    @foreach (['active', 'inactive'] as $status)
                                        <option value="{{ $status }}" @selected($user->status === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                                <x-app-button type="submit" variant="secondary" size="sm">
                                    <x-icon name="save" class="size-4" />
                                    Save
                                </x-app-button>
                            </form>
                        @endif
                    </td>
                    <td class="p-3">{{ $user->bookings_count }}</td>
                    <td class="p-3 text-right">
                        <x-app-button href="{{ route('admin.users.show', $user) }}" variant="secondary" size="sm">
                            <x-icon name="eye" class="size-4" />
                            View
                        </x-app-button>
                        @if (!$isSelf)
                            <form method="post" action="{{ route('admin.users.destroy', $user) }}" class="inline-flex ml-2" onsubmit="return confirm('Are you sure you want to delete this user?')">
                                @csrf
                                @method('DELETE')
                                <x-app-button type="submit" variant="danger" size="sm">
                                    <x-icon name="trash" class="size-4" />
                                    Delete
                                </x-app-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-3 text-center text-text-muted">No users match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $users->links() }}</div>
</div>
@endsection