<?php

namespace App\Policies;

use App\Models\OperatingHour;
use App\Models\User;

class OperatingHourPolicy
{
    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, OperatingHour $hour): bool { return true; }
    public function delete(User $user, OperatingHour $hour): bool { return true; }
}