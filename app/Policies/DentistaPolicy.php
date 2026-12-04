<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Dentista;
use App\Models\User;

class DentistaPolicy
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

    public function view(User $user, Dentista $dentista): bool
    {
        return $user->isAdmin() || $user->isOperador();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Dentista $dentista): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Dentista $dentista): bool
    {
        return $user->isAdmin();
    }
}
