<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Ubs;
use App\Models\User;

class UbsPolicy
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

    public function view(User $user, Ubs $ubs): bool
    {
        return $user->isAdmin() || $user->isOperador();
    }

    /**
     * Gestão de UBSs (cadastro, edição e exclusão) restrita a Administradores.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Ubs $ubs): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Ubs $ubs): bool
    {
        return $user->isAdmin();
    }
}
