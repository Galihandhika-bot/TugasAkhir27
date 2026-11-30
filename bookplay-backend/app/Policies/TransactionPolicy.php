<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class TransactionPolicy
{
    use ChecksBranchAccess;

    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Transaction $transaction): bool { return $this->inBranch($user, $transaction->booking?->branch_id); }
    public function update(User $user, Transaction $transaction): bool { return $this->inBranch($user, $transaction->booking?->branch_id); }
}
