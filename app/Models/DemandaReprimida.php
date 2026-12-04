<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $paciente_id
 * @property int $especialidade_id
 * @property string $turno_preferencial
 * @property string $prioridade
 * @property string $status
 * @property \Illuminate\Support\Carbon $data_solicitacao
 * @property string|null $observacoes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $turno_preferencial_formatado
 * @property-read \App\Models\Paciente|null $paciente
 * @property-read \App\Models\Especialidade|null $especialidade
 */
class DemandaReprimida extends Model
{
    use HasFactory;

    /**
     * Tabela associada ao Model.
     *
     * @var string
     */
    protected $table = 'demanda_reprimida';

    /**
     * Ordenação padrão e valores permitidos na listagem da fila.
     */
    public const ORDENACAO_PADRAO = 'prioridade';

    /** @var list<string> */
    public const ORDENACOES_PERMITIDAS = [
        'prioridade',
        'mais_antigos',
        'mais_recentes',
    ];

    /**
     * Quantidade padrão e opções permitidas de registros por página.
     */
    public const POR_PAGINA_PADRAO = 15;

    /** @var list<int> */
    public const OPCOES_POR_PAGINA = [10, 25, 50, 100];

    /**
     * Atributos atribuíveis em massa.
     *
     * @var list<string>
     */
    protected $fillable = [
        'paciente_id',
        'especialidade_id',
        'turno_preferencial',
        'prioridade',
        'status',
        'data_solicitacao',
        'observacoes',
    ];

    /**
     * Mapeamento de casts dos atributos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_solicitacao' => 'date',
        ];
    }

    /**
     * Rótulo formatado para exibição do turno preferencial do paciente.
     */
    public function getTurnoPreferencialFormatadoAttribute(): string
    {
        return match ($this->turno_preferencial) {
            'manha' => 'Manhã',
            'tarde' => 'Tarde',
            'noite' => 'Noite',
            default => 'Qualquer Turno',
        };
    }

    /**
     * Marca o registro da fila como agendado/atendido.
     */
    public function marcarComoAgendado(): bool
    {
        return $this->update(['status' => 'agendado']);
    }

    /**
     * Marca o paciente como desistente na fila de espera.
     */
    public function marcarComoDesistente(): bool
    {
        return $this->update(['status' => 'desistente']);
    }

    /**
     * Escopo para filtrar registros que ainda estão aguardando vaga.
     */
    public function scopeAguardando(Builder $query): Builder
    {
        return $query->where('status', 'aguardando');
    }

    /**
     * Valida e retorna o critério de ordenação permitido.
     */
    public static function normalizarOrdenacao(mixed $valor): string
    {
        return is_string($valor) && in_array($valor, self::ORDENACOES_PERMITIDAS, true)
            ? $valor
            : self::ORDENACAO_PADRAO;
    }

    /**
     * Valida e retorna a quantidade de registros por página permitida, preservando o padrão atual (15).
     */
    public static function normalizarPorPagina(mixed $valor): int
    {
        if (! is_int($valor) && ! is_string($valor)) {
            return self::POR_PAGINA_PADRAO;
        }

        $numero = filter_var($valor, FILTER_VALIDATE_INT);

        if ($numero !== false && in_array($numero, self::OPCOES_POR_PAGINA, true)) {
            return $numero;
        }

        return self::POR_PAGINA_PADRAO;
    }

    /**
     * Escopo para ordenar e priorizar atendimentos urgentes.
     */
    public function scopePrioridadeFila(Builder $query): Builder
    {
        return $query->orderByRaw("CASE WHEN prioridade = 'urgente' THEN 0 ELSE 1 END")
                     ->orderBy('data_solicitacao', 'asc')
                     ->orderBy('id', 'asc');
    }

    /**
     * Escopo para ordenar a fila conforme o critério selecionado pelo operador,
     * utilizando a data de entrada na fila (data_solicitacao) como referência cronológica.
     */
    public function scopeOrdenarFila(Builder $query, ?string $ordenacao = null): Builder
    {
        return match (self::normalizarOrdenacao($ordenacao)) {
            'mais_antigos' => $query->orderBy('data_solicitacao', 'asc')->orderBy('id', 'asc'),
            'mais_recentes' => $query->orderBy('data_solicitacao', 'desc')->orderBy('id', 'desc'),
            default => $query->prioridadeFila(),
        };
    }

    /**
     * Escopo para buscar solicitações por nome, CPF, CNS ou telefone do paciente,
     * aceitando busca parcial e documentos/telefones com ou sem máscara.
     */
    public function scopeBuscarPaciente(Builder $query, ?string $busca): Builder
    {
        $termo = trim((string) $busca);

        if ($termo === '') {
            return $query;
        }

        $apenasDigitos = preg_replace('/\D/', '', $termo) ?? '';
        $possuiLetras = (bool) preg_match('/\p{L}/u', $termo);
        $colunaSemMascara = static fn (string $coluna): string => "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$coluna}, '.', ''), '-', ''), '(', ''), ')', ''), ' ', ''), '/', ''), '+', '')";

        return $query->whereHas('paciente', function (Builder $sub) use ($termo, $apenasDigitos, $possuiLetras, $colunaSemMascara): void {
            $sub->where(function (Builder $condicao) use ($termo, $apenasDigitos, $possuiLetras, $colunaSemMascara): void {
                $condicao->where('nome_completo', 'like', "%{$termo}%");

                $termoMaiusculo = mb_strtoupper($termo, 'UTF-8');
                if ($termoMaiusculo !== $termo) {
                    $condicao->orWhere('nome_completo', 'like', "%{$termoMaiusculo}%");
                }

                $termoMinusculo = mb_strtolower($termo, 'UTF-8');
                if ($termoMinusculo !== $termo) {
                    $condicao->orWhere('nome_completo', 'like', "%{$termoMinusculo}%");
                }

                if (! $possuiLetras && $apenasDigitos !== '') {
                    $likeDigitos = "%{$apenasDigitos}%";

                    $condicao->orWhereRaw("{$colunaSemMascara('cpf')} LIKE ?", [$likeDigitos])
                        ->orWhereRaw("{$colunaSemMascara('cns')} LIKE ?", [$likeDigitos])
                        ->orWhereRaw("{$colunaSemMascara('telefone_1')} LIKE ?", [$likeDigitos])
                        ->orWhereRaw("{$colunaSemMascara('telefone_2')} LIKE ?", [$likeDigitos]);
                }
            });
        });
    }

    /**
     * Paciente em espera.
     */
    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    /**
     * Especialidade odontológica demandada.
     */
    public function especialidade(): BelongsTo
    {
        return $this->belongsTo(Especialidade::class);
    }
}
