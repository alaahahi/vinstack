<?php

namespace App\Policies;

use App\Models\User;
use App\Support\SiteSubscription;

class SiteSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, SiteSubscription $subscription): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, mixed $subscription = null): bool
    {
        return $user->isAdmin();
    }
}
