<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class TicketPolicy
{
    use ChecksBranchAccess;

    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Ticket $ticket): bool { return $this->inBranch($user, $ticket->booking?->branch_id); }
    public function update(User $user, Ticket $ticket): bool { return $this->inBranch($user, $ticket->booking?->branch_id); }
}
