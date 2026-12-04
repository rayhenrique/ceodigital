<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $paciente_id
 * @property int $dentista_id
 * @property int $especialidade_id
 * @property int $user_id
 * @property Carbon $data_agendamento
 * @property-read Carbon $data
 * @property string $turno
 * @property string $tipo
 * @property string $status
 * @property string|null $horario_chegada
 * @property string|null $observacao
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Paciente|null $paciente
 * @property-read Dentista|null $dentista
 * @property-read Especialidade|null $especialidade
 * @property-read User|null $user
 */
class Agendamento extends Model
{
    use HasFactory;

    /**
     * Tabela associada ao Model.
     *
     * @var string
     */
    protected $table = 'agendamentos';

    /**
     * Lista oficial de status permitidos para agendamentos.
     *
     * @var list<string>
     */
    public const STATUS_VALIDOS = [
        'agendado',
        'presente',
        'em_atendimento',
        'concluido',
        'falta',
        'cancelado',
    ];

    /**
     * Rótulos legíveis dos status de agendamento.
     *
     * @var array<string, string>
     */
    public const STATUS_ROTULOS = [
        'agendado' => 'Agendado',
        'presente' => 'Na Recepção',
        'em_atendimento' => 'Em Atendimento',
        'concluido' => 'Concluído',
        'falta' => 'Falta (Ausente)',
        'cancelado' => 'Cancelado',
    ];

    /**
     * Transições operacionais regulares permitidas no fluxo diário da recepção e consultório.
     *
     * @var array<string, list<string>>
     */
    public const TRANSICOES_OPERACIONAIS = [
        'agendado' => ['presente', 'falta', 'cancelado'],
        'presente' => ['em_atendimento', 'cancelado'],
        'em_atendimento' => ['concluido', 'presente'],
        'concluido' => [],
        'falta' => [],
        'cancelado' => [],
    ];

    /**
     * Correções excepcionais permitidas exclusivamente para Administradores mediante justificativa auditável.
     *
     * @var array<string, list<string>>
     */
    public const TRANSICOES_CORRECAO_ADMIN = [
        'presente' => ['agendado'],
        'concluido' => ['em_atendimento'],
        'falta' => ['agendado', 'presente', 'cancelado'],
        'cancelado' => ['agendado'],
    ];

    /**
     * Atributos atribuíveis em massa.
     *
     * @var list<string>
     */
    protected $fillable = [
        'paciente_id',
        'dentista_id',
        'especialidade_id',
        'user_id',
        'data_agendamento',
        'turno',
        'tipo',
        'status',
        'horario_chegada',
        'observacao',
    ];

    /**
     * Mapeamento de casts dos atributos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_agendamento' => 'date',
        ];
    }

    /**
     * Alias acessor de retrocompatibilidade para data_agendamento.
     */
    protected function data(): Attribute
    {
        return Attribute::make(
            get: fn (): ?Carbon => $this->data_agendamento,
        );
    }

    /**
     * Escopo para filtrar agendamentos de uma data específica (padrão: hoje).
     */
    public function scopeDoDia(Builder $query, ?string $data = null): Builder
    {
        return $query->whereDate('data_agendamento', $data ?? now()->toDateString());
    }

    /**
     * Escopo para filtrar agendamentos por turno operacional ('manha', 'tarde', 'noite').
     */
    public function scopePorTurno(Builder $query, string $turno): Builder
    {
        return $query->where('turno', $turno);
    }

    /**
     * Escopo para filtrar agendamentos por profissional dentista.
     */
    public function scopePorDentista(Builder $query, int $dentistaId): Builder
    {
        return $query->where('dentista_id', $dentistaId);
    }

    /**
     * Retorna o rótulo legível correspondente a um status.
     */
    public static function rotuloStatus(string $status): string
    {
        return self::STATUS_ROTULOS[$status] ?? ucfirst($status);
    }

    /**
     * Verifica se uma transição faz parte do fluxo operacional regular.
     */
    public static function isTransicaoOperacionalPermitida(string $origem, string $destino): bool
    {
        return in_array($destino, self::TRANSICOES_OPERACIONAIS[$origem] ?? [], true);
    }

    /**
     * Verifica se uma transição é permitida como correção administrativa auditável.
     */
    public static function isTransicaoCorrecaoAdmin(string $origem, string $destino): bool
    {
        return in_array($destino, self::TRANSICOES_CORRECAO_ADMIN[$origem] ?? [], true);
    }

    /**
     * Indica se o agendamento pode ter chegada registrada na recepção.
     */
    public function podeRegistrarChegada(): bool
    {
        return $this->status === 'agendado' && $this->horario_chegada === null;
    }

    /**
     * Indica se o agendamento pode ser cancelado no fluxo operacional regular.
     */
    public function podeCancelarOperacionalmente(): bool
    {
        return self::isTransicaoOperacionalPermitida((string) $this->status, 'cancelado');
    }

    /**
     * Retorna as opções de destino disponíveis para correção administrativa deste agendamento.
     *
     * @return array<string, string>
     */
    public function opcoesCorrecaoAdmin(): array
    {
        $destinos = self::TRANSICOES_CORRECAO_ADMIN[(string) $this->status] ?? [];
        $opcoes = [];

        foreach ($destinos as $destino) {
            $opcoes[$destino] = self::rotuloStatus($destino);
        }

        return $opcoes;
    }

    /**
     * Paciente agendado.
     */
    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    /**
     * Dentista responsável pela consulta.
     */
    public function dentista(): BelongsTo
    {
        return $this->belongsTo(Dentista::class);
    }

    /**
     * Especialidade da consulta agendada.
     */
    public function especialidade(): BelongsTo
    {
        return $this->belongsTo(Especialidade::class);
    }

    /**
     * Usuário/Operador do sistema que cadastrou o agendamento.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
