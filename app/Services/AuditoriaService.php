<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditoriaService
{
    /**
     * Campos de credenciais e segredos que devem ser integralmente ocultados.
     *
     * @var list<string>
     */
    protected const CAMPOS_CREDENCIAIS = [
        'password',
        'password_confirmation',
        'current_password',
        'senha',
        'remember_token',
        'token',
        'api_token',
        'secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Campos clínicos de texto livre que devem ser minimizados na trilha de auditoria.
     *
     * @var list<string>
     */
    protected const CAMPOS_OBSERVACOES_CLINICAS = [
        'observacao',
        'observacoes',
    ];

    /**
     * Campos telefônicos sujeitos a mascaramento parcial.
     *
     * @var list<string>
     */
    protected const CAMPOS_TELEFONE = [
        'telefone',
        'telefone_1',
        'telefone_2',
        'contato',
    ];

    /**
     * Sanitiza e mascara dados pessoais, clínicos e segredos preservando IDs e metadados de rastreabilidade.
     *
     * @param array<string, mixed>|null $dados
     * @return array<string, mixed>|null
     */
    public static function sanitizarDados(?array $dados): ?array
    {
        if ($dados === null || $dados === []) {
            return $dados;
        }

        $sanitizado = [];

        foreach ($dados as $chave => $valor) {
            $campo = strtolower((string) $chave);

            if (is_array($valor)) {
                $sanitizado[$chave] = self::sanitizarDados($valor);
                continue;
            }

            if (in_array($campo, self::CAMPOS_CREDENCIAIS, true) || str_contains($campo, 'password') || str_contains($campo, 'token') || str_contains($campo, 'secret')) {
                $sanitizado[$chave] = $valor === '[ALTERADO]' ? '[ALTERADO]' : '[PROTEGIDO]';
                continue;
            }

            if ($campo === 'cpf') {
                $sanitizado[$chave] = self::mascararCpf($valor);
                continue;
            }

            if ($campo === 'cns') {
                $sanitizado[$chave] = self::mascararCns($valor);
                continue;
            }

            if (in_array($campo, self::CAMPOS_TELEFONE, true)) {
                $sanitizado[$chave] = self::mascararTelefone($valor);
                continue;
            }

            if ($campo === 'endereco') {
                $sanitizado[$chave] = self::minimizarEndereco($valor);
                continue;
            }

            if ($campo === 'data_nascimento') {
                $sanitizado[$chave] = self::minimizarDataNascimento($valor);
                continue;
            }

            if (in_array($campo, self::CAMPOS_OBSERVACOES_CLINICAS, true)) {
                $sanitizado[$chave] = self::minimizarObservacaoClinica($valor);
                continue;
            }

            $sanitizado[$chave] = $valor;
        }

        return $sanitizado;
    }

    /**
     * Registra explicitamente uma operação administrativa ou de lote na trilha de auditoria já sanitizada.
     *
     * @param array<string, mixed>|null $dadosAnteriores
     * @param array<string, mixed>|null $dadosNovos
     */
    public static function registrarEvento(
        string $acao,
        string $tabelaAfetada,
        int $registroId = 0,
        ?array $dadosAnteriores = null,
        ?array $dadosNovos = null,
        ?int $userId = null
    ): Auditoria {
        return Auditoria::create([
            'user_id' => $userId ?? Auth::id(),
            'acao' => $acao,
            'tabela_afetada' => $tabelaAfetada,
            'registro_id' => $registroId,
            'dados_anteriores' => self::sanitizarDados($dadosAnteriores),
            'dados_novos' => self::sanitizarDados($dadosNovos),
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? '127.0.0.1' : request()?->ip(),
            'user_agent' => app()->runningInConsole() && ! app()->runningUnitTests() ? 'Artisan CLI' : request()?->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Mascara CPF no padrão LGPD (***.XXX.XXX-**).
     */
    protected static function mascararCpf(mixed $valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        $digitos = preg_replace('/\D/', '', (string) $valor) ?? '';

        if (strlen($digitos) === 11) {
            return '***.'.substr($digitos, 3, 3).'.'.substr($digitos, 6, 3).'-**';
        }

        return '***.***.***-**';
    }

    /**
     * Mascara CNS preservando apenas os 4 dígitos finais.
     */
    protected static function mascararCns(mixed $valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        $digitos = preg_replace('/\D/', '', (string) $valor) ?? '';

        if (strlen($digitos) >= 4) {
            return str_repeat('*', max(11, strlen($digitos) - 4)).substr($digitos, -4);
        }

        return '***************';
    }

    /**
     * Mascara telefone preservando DDD (se existente) e os 4 últimos dígitos.
     */
    protected static function mascararTelefone(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);
        if ($texto === '' || mb_strtolower($texto, 'UTF-8') === 'não informado') {
            return $texto === '' ? null : 'Não informado';
        }

        $digitos = preg_replace('/\D/', '', $texto) ?? '';
        $tamanho = strlen($digitos);

        if ($tamanho >= 10) {
            return '('.substr($digitos, 0, 2).') *****-'.substr($digitos, -4);
        }

        if ($tamanho >= 4) {
            return '****-'.substr($digitos, -4);
        }

        return '****-****';
    }

    /**
     * Minimiza endereço residencial sem expor logradouro/número pessoal.
     */
    protected static function minimizarEndereco(mixed $valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        return '[ENDEREÇO PROTEGIDO]';
    }

    /**
     * Minimiza data de nascimento mantendo apenas o ano para rastreabilidade demográfica básica.
     */
    protected static function minimizarDataNascimento(mixed $valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        if ($valor instanceof DateTimeInterface) {
            return $valor->format('Y').'-**-**';
        }

        $texto = trim((string) $valor);
        if (preg_match('/^(\d{4})-\d{2}-\d{2}/', $texto, $matches) === 1) {
            return $matches[1].'-**-**';
        }

        return '****-**-**';
    }

    /**
     * Minimiza observações clínicas de saúde na trilha administrativa.
     */
    protected static function minimizarObservacaoClinica(mixed $valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        return '[OBSERVAÇÃO CLÍNICA PROTEGIDA]';
    }

    /**
     * Neutraliza prefixos perigosos de CSV Injection (=, +, -, @, TAB, CR) em células exportadas.
     */
    protected static function protegerCelulaCsv(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$valor;
        }

        return $valor;
    }

    /**
     * Constrói a consulta de auditorias aplicando os filtros informados.
     *
     * @param array<string, mixed> $filtros
     * @return Builder<Auditoria>
     */
    public function buildQuery(array $filtros): Builder
    {
        $tabela = $filtros['tabela_afetada'] ?? null;
        $acao = $filtros['acao'] ?? null;
        $userId = $filtros['user_id'] ?? null;
        $dataInicio = $filtros['data_inicio'] ?? null;
        $dataFim = $filtros['data_fim'] ?? null;

        /** @var Builder<Auditoria> $query */
        $query = Auditoria::query();

        $query->with('user')
            ->when($tabela, fn (Builder $q) => $q->where('tabela_afetada', (string) $tabela))
            ->when($acao, fn (Builder $q) => $q->where('acao', 'like', "%{$acao}%"))
            ->when($userId, fn (Builder $q) => $q->where('user_id', (int) $userId))
            ->when($dataInicio, fn (Builder $q) => $q->whereDate('created_at', '>=', (string) $dataInicio))
            ->when($dataFim, fn (Builder $q) => $q->whereDate('created_at', '<=', (string) $dataFim))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        return $query;
    }

    /**
     * Executa o expurgo manual controlado de registros anteriores ao período especificado,
     * registrando a própria operação administrativa na trilha de auditoria.
     */
    public function expurgar(int $dias, ?int $operadorId = null, string $origem = 'painel_admin'): int
    {
        $dataLimite = now()->subDays($dias);

        return DB::transaction(function () use ($dataLimite, $dias, $operadorId, $origem): int {
            $removidos = Auditoria::where('created_at', '<=', $dataLimite)->delete();

            if ($removidos > 0) {
                self::registrarEvento(
                    acao: 'auditorias.expurgo_manual',
                    tabelaAfetada: 'auditorias',
                    registroId: 0,
                    dadosAnteriores: null,
                    dadosNovos: [
                        'dias_preservados' => $dias,
                        'data_corte' => $dataLimite->toDateTimeString(),
                        'registros_expurgados' => $removidos,
                        'origem' => $origem,
                    ],
                    userId: $operadorId
                );
            }

            return $removidos;
        });
    }

    /**
     * Gera resposta de download com streaming do CSV mascarando dados pessoais/clínicos (inclusive históricos)
     * e auditando a exportação realizada.
     *
     * @param array<string, mixed> $filtros
     */
    public function streamCsv(array $filtros): StreamedResponse
    {
        $filename = 'auditoria_'.now()->format('Ymd_His').'.csv';

        $filtrosAtivos = array_filter(
            $filtros,
            static fn (mixed $v): bool => $v !== null && $v !== ''
        );

        self::registrarEvento(
            acao: 'auditorias.exportacao_csv',
            tabelaAfetada: 'auditorias',
            registroId: 0,
            dadosAnteriores: null,
            dadosNovos: [
                'filtros' => $filtrosAtivos,
            ]
        );

        $query = $this->buildQuery($filtros);

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para compatibilidade com planilhas
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'Data/Hora',
                'Operador',
                'Ação',
                'Tabela Afetada',
                'Registro ID',
                'IP Origem',
                'Detalhes Anteriores',
                'Detalhes Novos',
            ], ';');

            $query->chunk(500, function ($registros) use ($handle): void {
                foreach ($registros as $audit) {
                    $anterioresSeguros = $audit->dados_anteriores_mascarados;
                    $novosSeguros = $audit->dados_novos_mascarados;

                    fputcsv($handle, [
                        $audit->id,
                        $audit->created_at?->format('d/m/Y H:i:s'),
                        self::protegerCelulaCsv((string) ($audit->user?->name ?? 'Sistema / CLI')),
                        self::protegerCelulaCsv(strtoupper((string) $audit->acao)),
                        self::protegerCelulaCsv((string) $audit->tabela_afetada),
                        $audit->registro_id,
                        self::protegerCelulaCsv((string) ($audit->ip_address ?? '-')),
                        $anterioresSeguros ? self::protegerCelulaCsv((string) json_encode($anterioresSeguros, JSON_UNESCAPED_UNICODE)) : '',
                        $novosSeguros ? self::protegerCelulaCsv((string) json_encode($novosSeguros, JSON_UNESCAPED_UNICODE)) : '',
                    ], ';');
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
