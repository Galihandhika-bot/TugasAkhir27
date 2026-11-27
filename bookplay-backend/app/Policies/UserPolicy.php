<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, User $target): bool { return true; }
    public function update(User $user, User $target): bool { return !$user->is($target); }
    public function delete(User $user, User $target): bool { return !$user->is($target); }
}
