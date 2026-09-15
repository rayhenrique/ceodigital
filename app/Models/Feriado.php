<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feriado extends Model
{
    use HasFactory;

    /**
     * Tabela associada ao Model.
     *
     * @var string
     */
    protected $table = 'feriados';

    /**
     * Atributos atribuíveis em massa.
     *
     * @var list<string>
     */
    protected $fillable = [
        'data',
        'descricao',
        'tipo',
        'bloqueia_agendamento',
    ];

    /**
     * Atributos com conversão de tipo nativo.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data' => 'date',
        'bloqueia_agendamento' => 'boolean',
    ];

    /**
     * Scope para buscar feriados dentro de um intervalo de datas.
     *
     * @param Builder<self> $query
     */
    public function scopeNoPeriodo(Builder $query, string $dataInicio, string $dataFim): Builder
    {
        return $query->whereBetween('data', [$dataInicio, $dataFim]);
    }

    /**
     * Retorna o rótulo legível em português do tipo de feriado.
     */
    public function getTipoFormatadoAttribute(): string
    {
        return match ($this->tipo) {
            'nacional' => 'Nacional',
            'estadual' => 'Estadual',
            'municipal' => 'Municipal',
            'ponto_facultativo' => 'Ponto Facultativo',
            default => ucfirst((string) $this->tipo),
        };
    }

    /**
     * Retorna a cor CSS do badge de acordo com o tipo.
     */
    public function getCorTipoAttribute(): string
    {
        return match ($this->tipo) {
            'nacional' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'estadual' => 'bg-blue-100 text-blue-800 border-blue-200',
            'municipal' => 'bg-purple-100 text-purple-800 border-purple-200',
            'ponto_facultativo' => 'bg-amber-100 text-amber-800 border-amber-200',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }
}
