<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function export(User $user): bool { return true; }
}
