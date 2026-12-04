<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\AuditoriaService;
use Illuminate\Database\Eloquent\Model;

class AuditoriaObserver
{
    /**
     * Campos cujas alterações devem ser registradas apenas como indicador '[ALTERADO]',
     * sem jamais trafegar valor anterior ou novo.
     *
     * @var list<string>
     */
    protected array $camposCredenciais = [
        'password',
        'remember_token',
    ];

    /**
     * Disparado após a criação de um registro.
     */
    public function created(Model $model): void
    {
        AuditoriaService::registrarEvento(
            acao: "{$model->getTable()}.criado",
            tabelaAfetada: $model->getTable(),
            registroId: (int) $model->getKey(),
            dadosAnteriores: null,
            dadosNovos: AuditoriaService::sanitizarDados($model->getAttributes())
        );
    }

    /**
     * Disparado após a atualização de um registro.
     */
    public function updated(Model $model): void
    {
        $alteracoes = $model->getChanges();
        unset($alteracoes['updated_at'], $alteracoes['remember_token']);

        if ($alteracoes === []) {
            return;
        }

        $dadosAnteriores = [];
        $dadosNovos = [];

        foreach ($alteracoes as $campo => $novoValor) {
            if (in_array($campo, $this->camposCredenciais, true)) {
                $dadosAnteriores[$campo] = '[PROTEGIDO]';
                $dadosNovos[$campo] = '[ALTERADO]';
                continue;
            }

            $dadosAnteriores[$campo] = $model->getOriginal($campo);
            $dadosNovos[$campo] = $novoValor;
        }

        AuditoriaService::registrarEvento(
            acao: "{$model->getTable()}.atualizado",
            tabelaAfetada: $model->getTable(),
            registroId: (int) $model->getKey(),
            dadosAnteriores: AuditoriaService::sanitizarDados($dadosAnteriores),
            dadosNovos: AuditoriaService::sanitizarDados($dadosNovos)
        );
    }

    /**
     * Disparado após a exclusão de um registro.
     */
    public function deleted(Model $model): void
    {
        AuditoriaService::registrarEvento(
            acao: "{$model->getTable()}.excluido",
            tabelaAfetada: $model->getTable(),
            registroId: (int) $model->getKey(),
            dadosAnteriores: AuditoriaService::sanitizarDados($model->getAttributes()),
            dadosNovos: null
        );
    }
}
