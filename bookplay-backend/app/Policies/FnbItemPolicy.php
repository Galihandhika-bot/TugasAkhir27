<?php

namespace App\Policies;

use App\Models\FnbItem;
use App\Models\User;

class FnbItemPolicy
{
    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, FnbItem $item): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, FnbItem $item): bool { return true; }
    public function delete(User $user, FnbItem $item): bool { return !$item->bookingItems()->exists(); }
    public function deactivate(User $user, FnbItem $item): bool { return true; }
}
