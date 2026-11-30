<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class BookingPolicy
{
    use ChecksBranchAccess;

    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Booking $booking): bool { return $this->inBranch($user, $booking->branch_id); }
    public function update(User $user, Booking $booking): bool { return $this->inBranch($user, $booking->branch_id); }
    public function delete(User $user, Booking $booking): bool { return false; }
}
