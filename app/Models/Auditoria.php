<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\AuditoriaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $acao
 * @property string $tabela_afetada
 * @property int $registro_id
 * @property array<string, mixed>|null $dados_anteriores
 * @property array<string, mixed>|null $dados_novos
 * @property-read array<string, mixed>|null $dados_anteriores_mascarados
 * @property-read array<string, mixed>|null $dados_novos_mascarados
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read \App\Models\User|null $user
 */
class Auditoria extends Model
{
    use HasFactory, MassPrunable;

    /**
     * Impede alterações em registros históricos existentes na trilha de auditoria.
     */
    protected static function booted(): void
    {
        static::updating(static fn (): bool => false);
    }

    /**
     * Determina a query de expurgo para model:prune.
     * Por padrão o expurgo automático permanece desativado para preservar integralmente o histórico.
     */
    public function prunable(): Builder
    {
        if (! config('audit.auto_prune_enabled', false)) {
            return static::whereRaw('1 = 0');
        }

        $diasRetencao = (int) config('audit.retention_days', 180);

        return static::where('created_at', '<=', now()->subDays($diasRetencao));
    }

    /**
     * Tabela associada ao Model.
     *
     * @var string
     */
    protected $table = 'auditorias';

    /**
     * Indica se o model deve manter timestamps gerenciados automaticamente.
     * Auditoria é imutável e gerencia apenas created_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Atributos atribuíveis em massa.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'acao',
        'tabela_afetada',
        'registro_id',
        'dados_anteriores',
        'dados_novos',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /**
     * Mapeamento de casts dos atributos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dados_anteriores' => 'array',
            'dados_novos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Snapshot anterior sanitizado/mascarado para exibição segura e conformidade LGPD.
     *
     * @return array<string, mixed>|null
     */
    public function getDadosAnterioresMascaradosAttribute(): ?array
    {
        return AuditoriaService::sanitizarDados($this->dados_anteriores);
    }

    /**
     * Snapshot novo sanitizado/mascarado para exibição segura e conformidade LGPD.
     *
     * @return array<string, mixed>|null
     */
    public function getDadosNovosMascaradosAttribute(): ?array
    {
        return AuditoriaService::sanitizarDados($this->dados_novos);
    }

    /**
     * Usuário que realizou a operação auditada.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
