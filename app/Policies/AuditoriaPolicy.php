<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Auditoria;
use App\Models\User;

class AuditoriaPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->status_ativo) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Auditoria $auditoria): bool
    {
        return $user->isAdmin();
    }

    public function export(User $user): bool
    {
        return $user->isAdmin();
    }

    public function prune(User $user): bool
    {
        return $user->isAdmin();
    }
}
