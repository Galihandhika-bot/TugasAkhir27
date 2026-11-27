<?php

namespace App\Policies;

use App\Models\FnbCategory;
use App\Models\User;

class FnbCategoryPolicy
{
    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, FnbCategory $category): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, FnbCategory $category): bool { return true; }
    public function delete(User $user, FnbCategory $category): bool { return !$category->items()->exists(); }
    public function deactivate(User $user, FnbCategory $category): bool { return true; }
}
