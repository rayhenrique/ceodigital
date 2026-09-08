<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Paciente;
use App\Models\Ubs;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class PacienteImportService
{
    /**
     * Tamanho padrão dos lotes para persistência em massa no MySQL.
     */
    protected const BATCH_SIZE = 1000;

    /**
     * Importa os pacientes extraídos a partir de um arquivo JSON estruturado.
     *
     * @param string $caminhoJson Caminho absoluto para o arquivo JSON.
     * @param callable|null $onProgress Callback opcional para acompanhamento de progresso: fn(int $processados, int $total)
     * @return array{total: int, inseridos_ou_atualizados: int, ubs_sincronizadas: int, tempo_segundos: float}
     */
    public function importarDoArquivoJson(string $caminhoJson, ?callable $onProgress = null): array
    {
        if (!file_exists($caminhoJson)) {
            throw new InvalidArgumentException("O arquivo de dados não foi localizado em: {$caminhoJson}");
        }

        $inicio = microtime(true);

        $conteudo = file_get_contents($caminhoJson);
        if ($conteudo === false) {
            throw new RuntimeException("Falha ao ler o conteúdo do arquivo: {$caminhoJson}");
        }

        /** @var list<array<string, mixed>> $registros */
        $registros = json_decode($conteudo, true, 512, JSON_THROW_ON_ERROR);
        $total = count($registros);

        Log::info("Iniciando importação de {$total} pacientes para o banco de dados.");

        // 1. Sincroniza e mapeia as UBSs municipais
        $mapaUbs = $this->sincronizarUbs($registros);

        $processados = 0;
        $loteComCpf = [];
        $loteSemCpf = [];
        $agora = Carbon::now()->toDateTimeString();

        // 2. Itera sobre os registros preparando os lotes
        foreach ($registros as $item) {
            $ubsNome = (string) ($item['ubs_nome'] ?? '');
            $ubsId = $mapaUbs[$ubsNome] ?? null;

            $cpf = !empty($item['cpf']) ? preg_replace('/\D/', '', (string) $item['cpf']) : null;
            if ($cpf !== null && strlen($cpf) !== 11) {
                $cpf = null;
            }

            $cns = !empty($item['cns']) ? preg_replace('/\D/', '', (string) $item['cns']) : null;
            if ($cns !== null && strlen($cns) !== 15) {
                $cns = null;
            }

            $sexo = (string) ($item['sexo'] ?? 'Outro');
            if (!in_array($sexo, ['M', 'F', 'Outro'], true)) {
                $sexo = 'Outro';
            }

            $telefone1 = (string) ($item['telefone_1'] ?? 'Não informado');
            $telefone2 = !empty($item['telefone_2']) ? (string) $item['telefone_2'] : null;
            if ($telefone2 === $telefone1) {
                $telefone2 = null;
            }

            $linha = [
                'ubs_id' => $ubsId,
                'cpf' => $cpf,
                'cns' => $cns,
                'nome_completo' => mb_strtoupper(trim((string) ($item['nome_completo'] ?? ''))),
                'data_nascimento' => (string) ($item['data_nascimento'] ?? '1900-01-01'),
                'sexo' => $sexo,
                'endereco' => !empty($item['endereco']) ? (string) $item['endereco'] : null,
                'telefone_1' => $telefone1 !== '' ? $telefone1 : 'Não informado',
                'telefone_2' => $telefone2,
                'nome_acs' => null,
                'created_at' => $agora,
                'updated_at' => $agora,
            ];

            if ($cpf !== null) {
                $loteComCpf[] = $linha;
            } else {
                $loteSemCpf[] = $linha;
            }

            // Persiste em lotes quando atingir o tamanho definido
            if (count($loteComCpf) >= self::BATCH_SIZE) {
                $this->persistirLoteComCpf($loteComCpf);
                $processados += count($loteComCpf);
                $loteComCpf = [];
                if ($onProgress !== null) {
                    $onProgress($processados, $total);
                }
            }

            if (count($loteSemCpf) >= self::BATCH_SIZE) {
                $this->persistirLoteSemCpf($loteSemCpf);
                $processados += count($loteSemCpf);
                $loteSemCpf = [];
                if ($onProgress !== null) {
                    $onProgress($processados, $total);
                }
            }
        }

        // Persiste o restante pendente
        if (!empty($loteComCpf)) {
            $this->persistirLoteComCpf($loteComCpf);
            $processados += count($loteComCpf);
            $loteComCpf = [];
        }

        if (!empty($loteSemCpf)) {
            $this->persistirLoteSemCpf($loteSemCpf);
            $processados += count($loteSemCpf);
            $loteSemCpf = [];
        }

        if ($onProgress !== null) {
            $onProgress($processados, $total);
        }

        $tempoGasto = round(microtime(true) - $inicio, 2);

        Log::info("Migração concluída com sucesso: {$processados} pacientes processados em {$tempoGasto}s.");

        return [
            'total' => $total,
            'inseridos_ou_atualizados' => $processados,
            'ubs_sincronizadas' => count($mapaUbs),
            'tempo_segundos' => $tempoGasto,
        ];
    }

    /**
     * Sincroniza todas as UBSs encontradas nos registros e retorna o mapa [nome => id].
     *
     * @param list<array<string, mixed>> $registros
     * @return array<string, int>
     */
    protected function sincronizarUbs(array $registros): array
    {
        $nomesUbs = [];
        foreach ($registros as $r) {
            $nome = trim((string) ($r['ubs_nome'] ?? ''));
            if ($nome !== '') {
                $nomesUbs[$nome] = true;
            }
        }

        $mapa = [];

        DB::transaction(function () use ($nomesUbs, &$mapa): void {
            foreach (array_keys($nomesUbs) as $nomeUbs) {
                /** @var Ubs $ubs */
                $ubs = Ubs::firstOrCreate(
                    ['nome' => $nomeUbs],
                    [
                        'endereco' => 'Teotônio Vilela - AL',
                        'diretor' => 'Coordenação Atenção Básica',
                        'contato' => '(82) 3543-1200',
                    ]
                );
                $mapa[$nomeUbs] = (int) $ubs->id;
            }
        });

        return $mapa;
    }

    /**
     * Persiste lote com CPF utilizando UPSERT de alta performance (sem disparar auditoria desnecessária em massa).
     *
     * @param list<array<string, mixed>> $lote
     */
    protected function persistirLoteComCpf(array $lote): void
    {
        DB::transaction(function () use ($lote): void {
            DB::table('pacientes')->upsert(
                $lote,
                ['cpf'], // Chave única para correspondência
                [
                    'ubs_id',
                    'cns',
                    'nome_completo',
                    'data_nascimento',
                    'sexo',
                    'endereco',
                    'telefone_1',
                    'telefone_2',
                    'updated_at',
                ]
            );
        });
    }

    /**
     * Persiste lote sem CPF verificando duplicatas existentes por (nome_completo, data_nascimento).
     *
     * @param list<array<string, mixed>> $lote
     */
    protected function persistirLoteSemCpf(array $lote): void
    {
        DB::transaction(function () use ($lote): void {
            foreach ($lote as $linha) {
                $existente = DB::table('pacientes')
                    ->whereNull('cpf')
                    ->where('nome_completo', $linha['nome_completo'])
                    ->where('data_nascimento', $linha['data_nascimento'])
                    ->first();

                if ($existente !== null) {
                    DB::table('pacientes')
                        ->where('id', $existente->id)
                        ->update([
                            'ubs_id' => $linha['ubs_id'],
                            'cns' => $linha['cns'] ?? $existente->cns,
                            'endereco' => $linha['endereco'] ?? $existente->endereco,
                            'telefone_1' => $linha['telefone_1'],
                            'telefone_2' => $linha['telefone_2'],
                            'updated_at' => $linha['updated_at'],
                        ]);
                } else {
                    DB::table('pacientes')->insert($linha);
                }
            }
        });
    }
}
