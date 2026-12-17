<?php

namespace App\Policies;

use App\Models\User;

class AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'analyst'], true);
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $this->viewAny($user);
    }

    public function manage(User $user): bool
    {
        return $user->role === 'admin';
    }
}
