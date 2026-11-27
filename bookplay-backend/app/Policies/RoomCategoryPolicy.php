<?php

namespace App\Policies;

use App\Models\RoomCategory;
use App\Models\User;

class RoomCategoryPolicy
{
    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, RoomCategory $category): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, RoomCategory $category): bool { return true; }
    public function delete(User $user, RoomCategory $category): bool { return !$category->rooms()->exists() && !$category->bundles()->exists(); }
    public function deactivate(User $user, RoomCategory $category): bool { return true; }
}