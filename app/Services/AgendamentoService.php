<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Agendamento;
use App\Models\Auditoria;
use App\Models\DemandaReprimida;
use App\Models\Dentista;
use App\Models\DentistaGrade;
use App\Models\Feriado;
use App\Models\Paciente;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class AgendamentoService
{
    /**
     * Turnos operacionais válidos no CEO.
     *
     * @var list<string>
     */
    protected const TURNOS_PERMITIDOS = ['manha', 'tarde', 'noite'];

    /**
     * Rótulos dos dias de funcionamento (Segunda a Sábado).
     *
     * @var array<int, string>
     */
    protected const DIAS_SEMANA = [
        1 => 'Segunda-feira',
        2 => 'Terça-feira',
        3 => 'Quarta-feira',
        4 => 'Quinta-feira',
        5 => 'Sexta-feira',
        6 => 'Sábado',
    ];

    /**
     * Rótulos legíveis dos turnos operacionais.
     *
     * @var array<string, string>
     */
    protected const NOMES_TURNOS = [
        'manha' => 'Manhã',
        'tarde' => 'Tarde',
        'noite' => 'Noite',
    ];

    /**
     * Realiza um agendamento regular respeitando escala válida e capacidade da grade do dentista.
     *
     * @param array<string, mixed> $dados
     * @throws DomainException
     */
    public function agendar(array $dados, int $userId): Agendamento
    {
        return DB::transaction(function () use ($dados, $userId): Agendamento {
            $pacienteId = isset($dados['paciente_id']) ? (int) $dados['paciente_id'] : 0;
            if ($pacienteId <= 0 || ! Paciente::whereKey($pacienteId)->exists()) {
                throw new DomainException('O paciente informado não foi encontrado.');
            }

            $tipo = (string) ($dados['tipo'] ?? 'normal');
            if (! in_array($tipo, ['normal', 'espontanea'], true)) {
                throw new DomainException('Tipo de agendamento inválido para vaga regular.');
            }

            $especialidadeInformada = isset($dados['especialidade_id']) && $dados['especialidade_id'] !== ''
                ? (int) $dados['especialidade_id']
                : null;

            $contexto = $this->validarContextoAtendimento(
                dataAgendamento: $dados['data_agendamento'] ?? null,
                turno: $dados['turno'] ?? null,
                dentistaId: $dados['dentista_id'] ?? null,
                especialidadeIdEsperada: $especialidadeInformada
            );

            $this->validarDisponibilidadeVagaNormal(
                dentistaId: $contexto['dentista']->id,
                dataIso: $contexto['data'],
                turno: $contexto['turno'],
                capacidadeMaxima: (int) $contexto['grade']->vagas_padrao
            );

            return Agendamento::create([
                'paciente_id' => $pacienteId,
                'dentista_id' => $contexto['dentista']->id,
                'especialidade_id' => $contexto['especialidade_id'],
                'user_id' => $userId,
                'data_agendamento' => $contexto['data'],
                'turno' => $contexto['turno'],
                'tipo' => $tipo,
                'status' => 'agendado',
                'observacao' => $dados['observacao'] ?? ($dados['observacoes'] ?? null),
            ]);
        });
    }

    /**
     * Realiza a inclusão extraordinária de um agendamento por encaixe em escala válida (sem limite de encaixes no turno).
     *
     * @param array<string, mixed> $dados
     * @throws DomainException
     */
    public function realizarEncaixe(array $dados, int $userId): Agendamento
    {
        return DB::transaction(function () use ($dados, $userId): Agendamento {
            $pacienteId = isset($dados['paciente_id']) ? (int) $dados['paciente_id'] : 0;
            if ($pacienteId <= 0 || ! Paciente::whereKey($pacienteId)->exists()) {
                throw new DomainException('O paciente informado não foi encontrado.');
            }

            $especialidadeInformada = isset($dados['especialidade_id']) && $dados['especialidade_id'] !== ''
                ? (int) $dados['especialidade_id']
                : null;

            $contexto = $this->validarContextoAtendimento(
                dataAgendamento: $dados['data_agendamento'] ?? null,
                turno: $dados['turno'] ?? null,
                dentistaId: $dados['dentista_id'] ?? null,
                especialidadeIdEsperada: $especialidadeInformada
            );

            return Agendamento::create([
                'paciente_id' => $pacienteId,
                'dentista_id' => $contexto['dentista']->id,
                'especialidade_id' => $contexto['especialidade_id'],
                'user_id' => $userId,
                'data_agendamento' => $contexto['data'],
                'turno' => $contexto['turno'],
                'tipo' => 'encaixe',
                'status' => 'agendado',
                'observacao' => $dados['observacao'] ?? ($dados['observacoes'] ?? 'Encaixe extraordinário de turno.'),
            ]);
        });
    }

    /**
     * Promove um registro da demanda reprimida (fila de espera) convertendo-o atomicamente em agendamento.
     *
     * @param array<string, mixed> $dadosAgendamento
     * @throws DomainException
     */
    public function promoverDemandaReprimida(
        int $demandaReprimidaId,
        array $dadosAgendamento,
        int $userId
    ): Agendamento {
        return DB::transaction(function () use ($demandaReprimidaId, $dadosAgendamento, $userId): Agendamento {
            /** @var DemandaReprimida $demanda */
            $demanda = DemandaReprimida::where('id', $demandaReprimidaId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($demanda->status !== 'aguardando') {
                throw new DomainException(
                    "Apenas solicitações com status 'aguardando' podem ser promovidas para a agenda."
                );
            }

            $tipo = (string) ($dadosAgendamento['tipo'] ?? 'normal');
            if (! in_array($tipo, ['normal', 'encaixe'], true)) {
                throw new DomainException('Tipo de vaga inválido para promoção da fila de espera.');
            }

            if (
                isset($dadosAgendamento['especialidade_id'])
                && $dadosAgendamento['especialidade_id'] !== ''
                && (int) $dadosAgendamento['especialidade_id'] !== (int) $demanda->especialidade_id
            ) {
                throw new DomainException('A especialidade informada diverge da especialidade solicitada na fila de espera.');
            }

            $contexto = $this->validarContextoAtendimento(
                dataAgendamento: $dadosAgendamento['data_agendamento'] ?? null,
                turno: $dadosAgendamento['turno'] ?? null,
                dentistaId: $dadosAgendamento['dentista_id'] ?? null,
                especialidadeIdEsperada: (int) $demanda->especialidade_id
            );

            if ($tipo !== 'encaixe') {
                $this->validarDisponibilidadeVagaNormal(
                    dentistaId: $contexto['dentista']->id,
                    dataIso: $contexto['data'],
                    turno: $contexto['turno'],
                    capacidadeMaxima: (int) $contexto['grade']->vagas_padrao
                );
            }

            $agendamento = Agendamento::create([
                'paciente_id' => $demanda->paciente_id,
                'dentista_id' => $contexto['dentista']->id,
                'especialidade_id' => (int) $demanda->especialidade_id,
                'user_id' => $userId,
                'data_agendamento' => $contexto['data'],
                'turno' => $contexto['turno'],
                'tipo' => $tipo,
                'status' => 'agendado',
                'observacao' => $dadosAgendamento['observacao'] ?? "Promovido da demanda reprimida em {$demanda->data_solicitacao->format('d/m/Y')}.",
            ]);

            $demanda->update(['status' => 'agendado']);

            return $agendamento;
        });
    }

    /**
     * Centraliza as validações estruturais compartilhadas entre agendamento normal, encaixe e promoção da demanda reprimida:
     * data e dias de funcionamento, turno, feriados/recessos, dentista ativo, compatibilidade de especialidade e escala válida.
     *
     * @return array{data: string, turno: string, dentista: Dentista, especialidade_id: int, grade: DentistaGrade}
     * @throws DomainException
     */
    protected function validarContextoAtendimento(
        mixed $dataAgendamento,
        mixed $turno,
        mixed $dentistaId,
        ?int $especialidadeIdEsperada = null
    ): array {
        if (! is_string($dataAgendamento) || trim($dataAgendamento) === '') {
            throw new DomainException('A data do agendamento é obrigatória.');
        }

        try {
            $dataCarbon = Carbon::parse($dataAgendamento)->startOfDay();
        } catch (Throwable) {
            throw new DomainException('A data informada para o agendamento é inválida.');
        }

        $diaSemana = $dataCarbon->dayOfWeekIso;
        if ($diaSemana === 7) {
            throw new DomainException('O CEO não realiza agendamentos aos domingos.');
        }

        $turnoStr = is_string($turno) ? trim($turno) : '';
        if (! in_array($turnoStr, self::TURNOS_PERMITIDOS, true)) {
            throw new DomainException('O turno selecionado é inválido (permitido: manha, tarde ou noite).');
        }

        $dataIso = $dataCarbon->toDateString();

        $feriado = Feriado::whereDate('data', $dataIso)
            ->where('bloqueia_agendamento', true)
            ->first();

        if ($feriado !== null) {
            throw new DomainException(
                "Não é permitido realizar agendamentos ou encaixes em dias de feriado ou recesso ({$feriado->descricao})."
            );
        }

        $dentistaIdInt = filter_var($dentistaId, FILTER_VALIDATE_INT);
        /** @var Dentista|null $dentista */
        $dentista = $dentistaIdInt !== false
            ? Dentista::with('especialidade')->find($dentistaIdInt)
            : null;

        if ($dentista === null) {
            throw new DomainException('O dentista selecionado não foi encontrado.');
        }

        if (! $dentista->status_ativo) {
            throw new DomainException(
                "Dr(a). {$dentista->nome_completo} está inativo(a) e não pode receber agendamentos."
            );
        }

        $especialidadeDentistaId = (int) $dentista->especialidade_id;
        if ($especialidadeIdEsperada !== null && $especialidadeDentistaId !== $especialidadeIdEsperada) {
            throw new DomainException(
                "O dentista selecionado (Dr(a). {$dentista->nome_completo}) não pertence à especialidade demandada."
            );
        }

        /** @var DentistaGrade|null $grade */
        $grade = DentistaGrade::where('dentista_id', $dentista->id)
            ->where('dia_semana', $diaSemana)
            ->where('turno', $turnoStr)
            ->lockForUpdate()
            ->first();

        if ($grade === null || (int) $grade->vagas_padrao <= 0) {
            $nomeDia = self::DIAS_SEMANA[$diaSemana] ?? "dia {$diaSemana}";
            $nomeTurno = self::NOMES_TURNOS[$turnoStr] ?? $turnoStr;

            throw new DomainException(
                "Dr(a). {$dentista->nome_completo} não possui escala cadastrada para {$nomeDia} no turno da {$nomeTurno}. Escolha uma data em que o profissional atenda ou cadastre a grade correspondente."
            );
        }

        return [
            'data' => $dataIso,
            'turno' => $turnoStr,
            'dentista' => $dentista,
            'especialidade_id' => $especialidadeIdEsperada ?? $especialidadeDentistaId,
            'grade' => $grade,
        ];
    }

    /**
     * Valida se ainda há vagas normais disponíveis na escala do dentista, desconsiderando encaixes autorizados e cancelados.
     *
     * @throws DomainException
     */
    protected function validarDisponibilidadeVagaNormal(
        int $dentistaId,
        string $dataIso,
        string $turno,
        int $capacidadeMaxima
    ): void {
        $agendadosNoTurno = Agendamento::where('dentista_id', $dentistaId)
            ->whereDate('data_agendamento', $dataIso)
            ->where('turno', $turno)
            ->whereIn('tipo', ['normal', 'espontanea'])
            ->whereNotIn('status', ['cancelado'])
            ->lockForUpdate()
            ->count();

        if ($agendadosNoTurno >= $capacidadeMaxima) {
            throw new DomainException(
                "A capacidade padrão deste turno ({$capacidadeMaxima} vagas) já foi atingida. Para incluir este paciente, utilize a opção de Encaixe."
            );
        }
    }

    /**
     * Registra exclusivamente a chegada inicial do paciente na recepção (permitido apenas a partir de 'agendado'),
     * sem jamais sobrescrever horário de chegada preexistente.
     *
     * @throws DomainException
     */
    public function registrarChegada(
        int $agendamentoId,
        ?string $horarioChegada = null,
        ?User $ator = null
    ): Agendamento {
        return DB::transaction(function () use ($agendamentoId, $horarioChegada, $ator): Agendamento {
            /** @var Agendamento $agendamento */
            $agendamento = Agendamento::where('id', $agendamentoId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($agendamento->status !== 'agendado') {
                throw new DomainException(
                    "A chegada na recepção só pode ser registrada para consultas com status 'Agendado' (status atual: '"
                    . Agendamento::rotuloStatus((string) $agendamento->status)
                    . "')."
                );
            }

            return $this->atualizarStatusChegada(
                agendamentoId: $agendamentoId,
                status: 'presente',
                horarioChegada: $horarioChegada,
                ator: $ator
            );
        });
    }

    /**
     * Atualiza o status de atendimento e fluxo de chegada do paciente no turno,
     * validando transições permitidas, preservando horário de chegada e exigindo
     * autorização administrativa e justificativa auditável para correções excepcionais.
     *
     * @throws DomainException
     */
    public function atualizarStatusChegada(
        int $agendamentoId,
        string $status,
        ?string $horarioChegada = null,
        ?User $ator = null,
        ?string $justificativa = null
    ): Agendamento {
        return DB::transaction(function () use ($agendamentoId, $status, $horarioChegada, $ator, $justificativa): Agendamento {
            if (! in_array($status, Agendamento::STATUS_VALIDOS, true)) {
                throw new DomainException("Status '{$status}' é inválido para o agendamento.");
            }

            /** @var Agendamento $agendamento */
            $agendamento = Agendamento::where('id', $agendamentoId)
                ->lockForUpdate()
                ->firstOrFail();

            $statusAtual = (string) $agendamento->status;

            if ($status === $statusAtual) {
                throw new DomainException(
                    "O agendamento já se encontra com o status '" . Agendamento::rotuloStatus($statusAtual) . "'."
                );
            }

            $operador = $ator ?? Auth::user();
            if ($operador !== null && ! $operador->status_ativo) {
                throw new DomainException('Usuário inativo não está autorizado a alterar status de agendamentos.');
            }

            $isOperacional = Agendamento::isTransicaoOperacionalPermitida($statusAtual, $status);
            $isCorrecaoAdmin = ! $isOperacional && Agendamento::isTransicaoCorrecaoAdmin($statusAtual, $status);

            if (! $isOperacional && ! $isCorrecaoAdmin) {
                throw new DomainException(
                    "Transição de status não permitida: não é possível alterar de '"
                    . Agendamento::rotuloStatus($statusAtual)
                    . "' para '"
                    . Agendamento::rotuloStatus($status)
                    . "'."
                );
            }

            $justificativaLimpa = trim((string) $justificativa);

            if ($isCorrecaoAdmin) {
                if ($operador === null || ! $operador->isAdmin()) {
                    throw new DomainException(
                        "A correção de um atendimento com status '"
                        . Agendamento::rotuloStatus($statusAtual)
                        . "' exige autorização de um Administrador."
                    );
                }

                if (mb_strlen($justificativaLimpa, 'UTF-8') < 10) {
                    throw new DomainException(
                        'Informe uma justificativa auditável (mínimo de 10 caracteres) para realizar esta correção de status.'
                    );
                }

                // Ao reabrir um agendamento cancelado para 'agendado', revalida o contexto e o limite de vagas normais
                if ($statusAtual === 'cancelado' && $status === 'agendado') {
                    $contexto = $this->validarContextoAtendimento(
                        dataAgendamento: $agendamento->data_agendamento->toDateString(),
                        turno: $agendamento->turno,
                        dentistaId: $agendamento->dentista_id,
                        especialidadeIdEsperada: (int) $agendamento->especialidade_id
                    );

                    if ($agendamento->tipo !== 'encaixe') {
                        $this->validarDisponibilidadeVagaNormal(
                            dentistaId: $contexto['dentista']->id,
                            dataIso: $contexto['data'],
                            turno: $contexto['turno'],
                            capacidadeMaxima: (int) $contexto['grade']->vagas_padrao
                        );
                    }
                }
            }

            $horarioAnterior = $agendamento->horario_chegada;
            $updateData = ['status' => $status];

            if ($status === 'presente') {
                // Define o horário de chegada apenas se ainda não houver registro prévio, evitando sobrescrita indevida
                if ($horarioAnterior === null) {
                    $updateData['horario_chegada'] = ($horarioChegada !== null && trim($horarioChegada) !== '')
                        ? trim($horarioChegada)
                        : now()->format('H:i:s');
                }
            } elseif ($isCorrecaoAdmin && $statusAtual === 'presente' && $status === 'agendado') {
                // Estorno administrativo explícito de chegada registrada por engano
                $updateData['horario_chegada'] = null;
            }

            $agendamento->update($updateData);

            if ($isCorrecaoAdmin || $justificativaLimpa !== '') {
                Auditoria::create([
                    'user_id' => $operador?->id ?? Auth::id(),
                    'acao' => 'agendamentos.correcao_status',
                    'tabela_afetada' => 'agendamentos',
                    'registro_id' => (int) $agendamento->id,
                    'dados_anteriores' => [
                        'status' => $statusAtual,
                        'horario_chegada' => $horarioAnterior,
                    ],
                    'dados_novos' => [
                        'status' => $status,
                        'horario_chegada' => $agendamento->horario_chegada,
                        'justificativa' => $justificativaLimpa,
                    ],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'created_at' => now(),
                ]);
            }

            return $agendamento->fresh();
        });
    }

    /**
     * Gera o mapa de ocupação e lotação mensal da agenda para visualização gerencial.
     *
     * @param int $ano
     * @param int $mes
     * @param int|null $especialidadeId
     * @param int|null $dentistaId
     * @param string|null $turno
     * @return array<string, mixed>
     */
    public function obterMapaMensal(
        int $ano,
        int $mes,
        ?int $especialidadeId = null,
        ?int $dentistaId = null,
        ?string $turno = null
    ): array {
        $dataInicioMes = Carbon::createFromDate($ano, $mes, 1)->startOfDay();
        $dataFimMes = $dataInicioMes->copy()->endOfMonth()->endOfDay();

        // 1. Consulta de grades padrão ativas para calcular capacidade
        $gradesQuery = DentistaGrade::query()
            ->whereHas('dentista', fn ($q) => $q->where('status_ativo', true))
            ->when($dentistaId, fn ($q) => $q->where('dentista_id', $dentistaId))
            ->when($especialidadeId, fn ($q) => $q->whereHas('dentista', fn ($sub) => $sub->where('especialidade_id', $especialidadeId)))
            ->when($turno, fn ($q) => $q->where('turno', $turno));

        // Capacidade por dia da semana (1 = Seg ... 7 = Dom)
        $capacidadePorDiaSemana = $gradesQuery
            ->select('dia_semana', DB::raw('SUM(vagas_padrao) as total_vagas'))
            ->groupBy('dia_semana')
            ->pluck('total_vagas', 'dia_semana')
            ->map(fn ($val): int => (int) $val)
            ->toArray();

        // 2. Consulta de agendamentos no mês filtrado
        $agendamentos = Agendamento::query()
            ->whereBetween('data_agendamento', [$dataInicioMes->toDateString(), $dataFimMes->toDateString()])
            ->whereNotIn('status', ['cancelado'])
            ->when($dentistaId, fn ($q) => $q->where('dentista_id', $dentistaId))
            ->when($especialidadeId, fn ($q) => $q->where('especialidade_id', $especialidadeId))
            ->when($turno, fn ($q) => $q->where('turno', $turno))
            ->get();

        $agendamentosPorData = $agendamentos->groupBy(fn ($item) => $item->data_agendamento->toDateString());

        // 3. Montar matriz de calendário com padding de semanas (Segunda a Domingo)
        $primeiroDiaGrade = $dataInicioMes->copy()->startOfWeek(Carbon::MONDAY);
        $ultimoDiaGrade = $dataFimMes->copy()->endOfWeek(Carbon::SUNDAY);

        // Consulta de feriados no intervalo exibido no calendário
        $feriadosNoPeriodo = Feriado::whereBetween('data', [$primeiroDiaGrade->toDateString(), $ultimoDiaGrade->toDateString()])
            ->get()
            ->keyBy(fn (Feriado $f) => $f->data->toDateString());

        $diasGrade = [];
        $cursor = $primeiroDiaGrade->copy();

        $capacidadeTotalMes = 0;
        $totalAgendadosMes = 0;
        $diasLotadosCount = 0;
        $totalConcluidos = 0;
        $totalFaltas = 0;

        while ($cursor->lte($ultimoDiaGrade)) {
            $dataStr = $cursor->toDateString();
            $diaSemanaIso = $cursor->dayOfWeekIso;
            $isMesAtual = $cursor->month === $mes;

            /** @var \App\Models\Feriado|null $feriadoDia */
            $feriadoDia = $feriadosNoPeriodo->get($dataStr);
            $isFeriado = $feriadoDia !== null;
            $bloqueiaAtendimento = $isFeriado && $feriadoDia->bloqueia_agendamento;

            /** @var \Illuminate\Support\Collection<int, Agendamento> $agendamentosDia */
            $agendamentosDia = $agendamentosPorData->get($dataStr, collect());
            $totalAgendados = $agendamentosDia->count();

            // Se for feriado com bloqueio, a capacidade operacional do dia é zerada para não inflar o mês
            $capacidadeDia = $bloqueiaAtendimento ? 0 : ($capacidadePorDiaSemana[$diaSemanaIso] ?? 0);

            $concluidosDia = $agendamentosDia->where('status', 'concluido')->count();
            $faltasDia = $agendamentosDia->where('status', 'falta')->count();

            if ($isMesAtual) {
                $capacidadeTotalMes += $capacidadeDia;
                $totalAgendadosMes += $totalAgendados;
                $totalConcluidos += $concluidosDia;
                $totalFaltas += $faltasDia;
            }

            if ($isFeriado) {
                $percentual = $capacidadeDia > 0 ? (int) round(($totalAgendados / $capacidadeDia) * 100) : 0;
                $nivel = 'feriado';
                $corBadge = 'bg-purple-100 text-purple-800 border-purple-200';
                $corBarra = 'bg-purple-500';
                $textoStatus = $feriadoDia->descricao;
            } elseif ($capacidadeDia > 0) {
                $percentual = (int) round(($totalAgendados / $capacidadeDia) * 100);
                if ($percentual >= 100) {
                    $nivel = 'lotado';
                    $corBadge = 'bg-rose-100 text-rose-800 border-rose-200';
                    $corBarra = 'bg-rose-500';
                    $textoStatus = 'Lotado';
                    if ($isMesAtual) {
                        $diasLotadosCount++;
                    }
                } elseif ($percentual >= 80) {
                    $nivel = 'quase_cheio';
                    $corBadge = 'bg-amber-100 text-amber-800 border-amber-200';
                    $corBarra = 'bg-amber-500';
                    $textoStatus = 'Quase Cheio';
                } elseif ($percentual >= 50) {
                    $nivel = 'moderado';
                    $corBadge = 'bg-blue-100 text-blue-800 border-blue-200';
                    $corBarra = 'bg-blue-500';
                    $textoStatus = 'Moderado';
                } else {
                    $nivel = 'livre';
                    $corBadge = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                    $corBarra = 'bg-emerald-500';
                    $textoStatus = 'Vagas Livres';
                }
            } else {
                $percentual = 0;
                $nivel = 'sem_escala';
                $corBadge = 'bg-slate-100 text-slate-500 border-slate-200';
                $corBarra = 'bg-slate-300';
                $textoStatus = 'Sem Escala';
            }

            $diasGrade[] = [
                'data' => $dataStr,
                'dia' => $cursor->day,
                'dia_semana' => $diaSemanaIso,
                'nome_dia' => $cursor->translatedFormat('D'),
                'is_mes_atual' => $isMesAtual,
                'is_hoje' => $cursor->isToday(),
                'is_passado' => $cursor->isPast() && ! $cursor->isToday(),
                'is_feriado' => $isFeriado,
                'feriado' => $feriadoDia ? [
                    'id' => $feriadoDia->id,
                    'descricao' => $feriadoDia->descricao,
                    'tipo' => $feriadoDia->tipo,
                    'tipo_formatado' => $feriadoDia->tipo_formatado,
                    'bloqueia_agendamento' => $feriadoDia->bloqueia_agendamento,
                ] : null,
                'capacidade' => $capacidadeDia,
                'total_agendados' => $totalAgendados,
                'total_encaixes' => $agendamentosDia->where('tipo', 'encaixe')->count(),
                'percentual_ocupacao' => $percentual,
                'nivel' => $nivel,
                'cor_badge' => $corBadge,
                'cor_barra' => $corBarra,
                'texto_status' => $textoStatus,
                'turnos' => [
                    'manha' => $agendamentosDia->where('turno', 'manha')->count(),
                    'tarde' => $agendamentosDia->where('turno', 'tarde')->count(),
                    'noite' => $agendamentosDia->where('turno', 'noite')->count(),
                ],
                'concluidos' => $concluidosDia,
                'faltas' => $faltasDia,
            ];

            $cursor->addDay();
        }

        $taxaOcupacaoGeral = $capacidadeTotalMes > 0
            ? round(($totalAgendadosMes / $capacidadeTotalMes) * 100, 1)
            : 0.0;

        $totalRealizadosOuFaltas = $totalConcluidos + $totalFaltas;
        $taxaAbsenteismo = $totalRealizadosOuFaltas > 0
            ? round(($totalFaltas / $totalRealizadosOuFaltas) * 100, 1)
            : 0.0;

        return [
            'ano' => $ano,
            'mes' => $mes,
            'nome_mes' => ucfirst($dataInicioMes->translatedFormat('F')),
            'mes_ano_texto' => ucfirst($dataInicioMes->translatedFormat('F \\d\\e Y')),
            'data_anterior' => $dataInicioMes->copy()->subMonth(),
            'data_proxima' => $dataInicioMes->copy()->addMonth(),
            'dias_grade' => $diasGrade,
            'kpis' => [
                'capacidade_total' => $capacidadeTotalMes,
                'total_agendados' => $totalAgendadosMes,
                'taxa_ocupacao' => $taxaOcupacaoGeral,
                'dias_lotados' => $diasLotadosCount,
                'total_concluidos' => $totalConcluidos,
                'total_faltas' => $totalFaltas,
                'taxa_absenteismo' => $taxaAbsenteismo,
            ],
        ];
    }
}
