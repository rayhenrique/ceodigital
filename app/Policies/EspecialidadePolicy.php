<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Especialidade;
use App\Models\User;

class EspecialidadePolicy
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
        return $user->isAdmin() || $user->isOperador();
    }

    public function view(User $user, Especialidade $especialidade): bool
    {
        return $user->isAdmin() || $user->isOperador();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Especialidade $especialidade): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Especialidade $especialidade): bool
    {
        return $user->isAdmin();
    }
}
