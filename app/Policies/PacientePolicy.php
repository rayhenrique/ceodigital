<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Paciente;
use App\Models\User;

class PacientePolicy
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

    public function view(User $user, Paciente $paciente): bool
    {
        return $user->isAdmin() || $user->isOperador();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOperador();
    }

    public function update(User $user, Paciente $paciente): bool
    {
        return $user->isAdmin() || $user->isOperador();
    }

    /**
     * Exclusão de pacientes é restrita exclusivamente a Administradores.
     */
    public function delete(User $user, Paciente $paciente): bool
    {
        return $user->isAdmin();
    }
}
