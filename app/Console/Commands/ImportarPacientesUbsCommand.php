<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PacienteImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportarPacientesUbsCommand extends Command
{
    /**
     * Assinatura e parâmetros do comando no terminal.
     *
     * @var string
     */
    protected $signature = 'pacientes:importar-ubs
                            {--file= : Caminho customizado para o arquivo JSON de dados}';

    /**
     * Descrição explicativa do comando.
     *
     * @var string
     */
    protected $description = 'Importa em massa os pacientes das 19 UBSs de Teotônio Vilela para a tabela pacientes no MySQL';

    /**
     * Executa a lógica do comando no console.
     */
    public function handle(PacienteImportService $importService): int
    {
        $this->info('===========================================================');
        $this->info('  CEO Digital - Importação de Pacientes das 19 UBSs');
        $this->info('===========================================================');

        $caminhoArquivo = $this->option('file')
            ? (string) $this->option('file')
            : database_path('data/pacientes_extraidos.json');

        if (!file_exists($caminhoArquivo)) {
            $this->error("Arquivo de dados não encontrado em: {$caminhoArquivo}");
            $this->warn("Dica: Execute previamente o script: python database/scripts/extract_ubs_pacientes.py");
            return self::FAILURE;
        }

        $this->line("Arquivo de origem: <comment>{$caminhoArquivo}</comment>");
        $this->line("Lendo dados e sincronizando unidades de saúde...");

        try {
            $totalEstimado = 38297;
            $barra = $this->output->createProgressBar($totalEstimado);
            $barra->setFormat(' %current%/%max% [%bar%] %percent:3s%% -- %message%');
            $barra->setMessage('Iniciando...');
            $barra->start();

            $resultado = $importService->importarDoArquivoJson(
                $caminhoArquivo,
                function (int $processados, int $total) use ($barra): void {
                    $barra->setMaxSteps($total);
                    $barra->setProgress($processados);
                    $barra->setMessage("Processando lote ({$processados}/{$total})...");
                }
            );

            $barra->finish();
            $this->newLine(2);

            $this->info('Migração realizada com sucesso!');
            $this->table(
                ['Métrica', 'Valor'],
                [
                    ['Total de registros no arquivo', number_format($resultado['total'], 0, ',', '.')],
                    ['Pacientes inseridos/atualizados', number_format($resultado['inseridos_ou_atualizados'], 0, ',', '.')],
                    ['UBSs sincronizadas', $resultado['ubs_sincronizadas']],
                    ['Tempo total de execução', "{$resultado['tempo_segundos']} segundos"],
                ]
            );

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->newLine();
            // Evita expor bindings SQL/dados de pacientes no terminal ou em logs
            $this->error('Erro durante a migração: ' . $e::class . " em {$e->getFile()}:{$e->getLine()}");
            return self::FAILURE;
        }
    }
}
