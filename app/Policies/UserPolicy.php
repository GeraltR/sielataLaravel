<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Act as the given user: own account or administrator. */
    public function actAs(User $actor, User $target): bool
    {
        return $actor->is($target) || $actor->isAdmin();
    }

    /** See the user's data and manage their models. */
    public function manage(User $actor, User $target): bool
    {
        return $this->actAs($actor, $target) || $actor->isGuardianOf($target);
    }

    /**
     * Change or delete a learner account. A guardian may only touch accounts
     * without their own password, otherwise changing the e-mail and resetting
     * the password would take the account over.
     */
    public function manageLearner(User $actor, User $learner): bool
    {
        if ($actor->isAdmin()) {
            return $actor->isSuperAdmin() || ! $learner->isAdmin();
        }

        return $actor->isGuardianOf($learner)
            && (int) $learner->admin === 0
            && (string) $learner->password === '';
    }

    /** Edit another account from the user management screen. */
    public function updateAccount(User $actor, User $target): bool
    {
        return $actor->isSuperAdmin()
            || ($actor->isAdmin() && ($actor->is($target) || ! $target->isAdmin()));
    }
}
