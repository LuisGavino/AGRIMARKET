<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /** A customer sees only their own transaction; administrators see all. */
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() || $transaction->user_id === $user->id;
    }

    /** Only administrators change a transaction. */
    public function update(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin();
    }
}
