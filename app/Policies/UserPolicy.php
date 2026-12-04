<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Bloqueia imediatamente qualquer ação para usuários inativos.
     */
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->status_ativo) {
            return false;
        }

        return null;
    }

    /**
     * Determina se o usuário pode visualizar a listagem de usuários do sistema.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determina se o usuário pode visualizar um determinado usuário.
     */
    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id;
    }

    /**
     * Determina se o usuário pode cadastrar novos usuários.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determina se o usuário pode atualizar dados cadastrais/acesso de um usuário na gestão administrativa.
     */
    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determina se o usuário pode redefinir a senha de outro usuário.
     */
    public function resetPassword(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determina se o usuário pode excluir um usuário:
     * exclusivo para administradores, vedada auto-exclusão e vedada exclusão do último administrador ativo.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin()
            && $user->id !== $model->id
            && ! $model->isUltimoAdminAtivo();
    }

    public function restore(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $this->delete($user, $model);
    }
}
