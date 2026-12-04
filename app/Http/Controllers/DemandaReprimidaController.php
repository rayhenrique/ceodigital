<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DemandaReprimidaFormRequest;
use App\Models\DemandaReprimida;
use App\Models\Dentista;
use App\Models\Especialidade;
use App\Models\Paciente;
use App\Services\AgendamentoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DemandaReprimidaController extends Controller
{
    public function __construct(
        protected AgendamentoService $agendamentoService
    ) {}

    /**
     * Listagem da fila de espera / demanda reprimida com busca, filtros, ordenação e paginação configurável.
     */
    public function index(Request $request): View
    {
        $busca = is_string($request->input('busca')) ? trim($request->input('busca')) : null;
        $especialidadeId = $request->input('especialidade_id');
        $prioridade = $request->input('prioridade');
        $status = $request->has('status') ? (string) $request->input('status') : 'aguardando';
        $ordenacao = DemandaReprimida::normalizarOrdenacao($request->input('ordenacao'));
        $porPagina = DemandaReprimida::normalizarPorPagina($request->input('por_pagina'));
        $opcoesPorPagina = DemandaReprimida::OPCOES_POR_PAGINA;

        $demandas = DemandaReprimida::query()
            ->with(['paciente.ubs', 'especialidade'])
            ->buscarPaciente($busca)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($especialidadeId, fn ($q) => $q->where('especialidade_id', (int) $especialidadeId))
            ->when($prioridade, fn ($q) => $q->where('prioridade', $prioridade))
            ->ordenarFila($ordenacao)
            ->paginate($porPagina)
            ->withQueryString();

        $especialidades = Especialidade::ativas()->orderBy('nome')->get();
        $dentistas = Dentista::with('grades')->where('status_ativo', true)->orderBy('nome_completo')->get();

        return view('demanda-reprimida.index', compact(
            'demandas',
            'especialidades',
            'dentistas',
            'busca',
            'especialidadeId',
            'prioridade',
            'status',
            'ordenacao',
            'porPagina',
            'opcoesPorPagina'
        ));
    }

    /**
     * Formulário de inserção na lista de espera.
     */
    public function create(Request $request): View
    {
        $pacienteId = $request->input('paciente_id');
        $pacientePreSelecionado = $pacienteId ? Paciente::with('ubs')->find($pacienteId) : null;
        $especialidades = Especialidade::ativas()->orderBy('nome')->get();

        return view('demanda-reprimida.create', compact('pacientePreSelecionado', 'especialidades'));
    }

    /**
     * Armazena uma nova solicitação na fila de espera.
     */
    public function store(DemandaReprimidaFormRequest $request): RedirectResponse
    {
        DemandaReprimida::create($request->validated());

        return redirect()
            ->route('demanda-reprimida.index')
            ->with('success', 'Paciente inserido na fila de espera da especialidade com sucesso.');
    }

    /**
     * Converte e promove o registro da fila de espera diretamente em agendamento (RF20).
     */
    public function promover(Request $request, DemandaReprimida $demanda): RedirectResponse
    {
        $dados = $request->validate([
            'dentista_id' => ['required', 'integer', 'exists:dentistas,id'],
            'data_agendamento' => ['required', 'date', 'after_or_equal:today'],
            'turno' => ['required', 'in:manha,tarde,noite'],
            'tipo' => ['nullable', 'in:normal,encaixe'],
        ]);

        try {
            $agendamento = $this->agendamentoService->promoverDemandaReprimida(
                demandaReprimidaId: $demanda->id,
                dadosAgendamento: [
                    'dentista_id' => (int) $dados['dentista_id'],
                    'data_agendamento' => $dados['data_agendamento'],
                    'turno' => $dados['turno'],
                    'tipo' => $dados['tipo'] ?? 'normal',
                ],
                userId: (int) Auth::id()
            );

            return redirect()
                ->route('agenda.index', [
                    'data' => Carbon::parse($agendamento->data_agendamento)->toDateString(),
                    'turno' => $agendamento->turno,
                ])
                ->with('success', "Paciente {$demanda->paciente->nome_completo} promovido da fila com sucesso para a agenda!");
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // Registra apenas metadados técnicos (sem mensagem/bindings SQL que podem conter dados pessoais)
            \Illuminate\Support\Facades\Log::error('Erro ao promover demanda reprimida.', [
                'exception_class' => $e::class,
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->withInput()->with('error', 'Ocorreu um erro inesperado ao promover a solicitação. Tente novamente.');
        }
    }

    /**
     * Marca o paciente como desistente na fila.
     */
    public function destroy(DemandaReprimida $demanda): RedirectResponse
    {
        $demanda->marcarComoDesistente();

        return redirect()
            ->route('demanda-reprimida.index')
            ->with('success', 'Registro da fila de espera marcado como desistente.');
    }
}
