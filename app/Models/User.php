<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Valores padrão de atributos para novas instâncias.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'operador',
        'status_ativo' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status_ativo',
        'ultima_versao_lida',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status_ativo' => 'boolean',
        ];
    }

    /**
     * Verifica se o usuário possui perfil de administrador.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Verifica se o usuário possui perfil de operador.
     */
    public function isOperador(): bool
    {
        return $this->role === 'operador';
    }

    /**
     * Retorna o rótulo legível do perfil de acesso.
     */
    public function getPerfilFormatadoAttribute(): string
    {
        return $this->isAdmin() ? 'Administrador' : 'Operador';
    }

    /**
     * Verifica se este usuário é o último administrador ativo cadastrado no sistema.
     */
    public function isUltimoAdminAtivo(): bool
    {
        if (! $this->isAdmin() || ! $this->status_ativo) {
            return false;
        }

        return ! static::where('role', 'admin')
            ->where('status_ativo', true)
            ->where('id', '!=', $this->id)
            ->exists();
    }

    /**
     * Agendamentos registrados pelo usuário.
     */
    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }

    /**
     * Registros de auditoria gerados pelas ações do usuário.
     */
    public function auditorias(): HasMany
    {
        return $this->hasMany(Auditoria::class);
    }
}
