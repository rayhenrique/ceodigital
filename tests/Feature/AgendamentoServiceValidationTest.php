<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\DemandaReprimida;
use App\Models\Dentista;
use App\Models\DentistaGrade;
use App\Models\Especialidade;
use App\Models\Feriado;
use App\Models\Paciente;
use App\Models\Ubs;
use App\Models\User;
use App\Services\AgendamentoService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgendamentoServiceValidationTest extends TestCase
{
    use RefreshDatabase;

    protected AgendamentoService $service;
    protected User $user;
    protected Ubs $ubs;
    protected Especialidade $endodontia;
    protected Especialidade $ortodontia;
    protected Dentista $dentistaAtivo;
    protected string $proximaSegunda;
    protected string $proximoDomingo;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 10:00:00'); // Quinta-feira

        $this->service = app(AgendamentoService::class);

        $this->user = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->ubs = Ubs::create(['nome' => 'UBS Central']);

        $this->endodontia = Especialidade::create([
            'nome' => 'Endodontia',
            'status_ativo' => true,
        ]);

        $this->ortodontia = Especialidade::create([
            'nome' => 'Ortodontia',
            'status_ativo' => true,
        ]);

        $this->dentistaAtivo = Dentista::create([
            'especialidade_id' => $this->endodontia->id,
            'nome_completo' => 'Dra. Helena Endodontista',
            'cro' => 'CRO-AL 1010',
            'status_ativo' => true,
        ]);

        // Segunda-feira (dia 1), manhã, capacidade estrita de 2 vagas normais
        DentistaGrade::create([
            'dentista_id' => $this->dentistaAtivo->id,
            'dia_semana' => 1,
            'turno' => 'manha',
            'vagas_padrao' => 2,
        ]);

        $this->proximaSegunda = Carbon::now()->next(Carbon::MONDAY)->toDateString(); // 2026-12-07
        $this->proximoDomingo = Carbon::now()->next(Carbon::SUNDAY)->toDateString(); // 2026-12-06
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function criarPaciente(string $sufixo): Paciente
    {
        return Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => "Paciente Regressão {$sufixo}",
            'data_nascimento' => '1990-05-10',
            'sexo' => 'F',
            'telefone_1' => '82999990000',
        ]);
    }

    protected function criarDemanda(?Especialidade $especialidade = null): DemandaReprimida
    {
        $paciente = $this->criarPaciente(uniqid());

        return DemandaReprimida::create([
            'paciente_id' => $paciente->id,
            'especialidade_id' => ($especialidade ?? $this->endodontia)->id,
            'turno_preferencial' => 'manha',
            'prioridade' => 'urgente',
            'status' => 'aguardando',
            'data_solicitacao' => '2026-11-25',
        ]);
    }

    /**
     * Garante bloqueio de feriados e recessos em agendar(), realizarEncaixe() e promoverDemandaReprimida() (normal e encaixe),
     * preservando a demanda com status 'aguardando'.
     */
    public function test_bloqueia_feriados_e_recessos_em_todos_os_fluxos_preservando_demanda(): void
    {
        Feriado::create([
            'data' => $this->proximaSegunda,
            'descricao' => 'Recesso Municipal',
            'tipo' => 'municipal',
            'bloqueia_agendamento' => true,
        ]);

        $paciente = $this->criarPaciente('Feriado');
        $demanda = $this->criarDemanda();

        // 1. agendar()
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        // 2. realizarEncaixe()
        $this->assertThrowsDomainException(fn () => $this->service->realizarEncaixe([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        // 3. promoverDemandaReprimida() - vaga normal e encaixe
        foreach (['normal', 'encaixe'] as $tipo) {
            $this->assertThrowsDomainException(fn () => $this->service->promoverDemandaReprimida(
                $demanda->id,
                [
                    'dentista_id' => $this->dentistaAtivo->id,
                    'data_agendamento' => $this->proximaSegunda,
                    'turno' => 'manha',
                    'tipo' => $tipo,
                ],
                $this->user->id
            ));
        }

        // 4. Fluxo HTTP de promoção também bloqueia feriado e mantém demanda aguardando
        $this->actingAs($this->user)
            ->post(route('demanda-reprimida.promover', $demanda), [
                'dentista_id' => $this->dentistaAtivo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'manha',
                'tipo' => 'normal',
            ])
            ->assertSessionHas('error');

        $this->assertSame('aguardando', $demanda->fresh()->status);
        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Garante que datas comemorativas com bloqueia_agendamento = false continuam permitidas.
     */
    public function test_permite_agendamento_quando_feriado_nao_bloqueia_expediente(): void
    {
        Feriado::create([
            'data' => $this->proximaSegunda,
            'descricao' => 'Ponto Facultativo Sem Bloqueio',
            'tipo' => 'ponto_facultativo',
            'bloqueia_agendamento' => false,
        ]);

        $paciente = $this->criarPaciente('SemBloqueio');

        $agendamento = $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id);

        $this->assertSame('agendado', $agendamento->status);
    }

    /**
     * Garante que dentista inativo ou de especialidade divergente é bloqueado em todos os fluxos.
     */
    public function test_bloqueia_dentista_inativo_ou_especialidade_incompativel_em_todos_os_fluxos(): void
    {
        $dentistaInativo = Dentista::create([
            'especialidade_id' => $this->endodontia->id,
            'nome_completo' => 'Dr. Inativo',
            'cro' => 'CRO-AL 2020',
            'status_ativo' => false,
        ]);

        DentistaGrade::create([
            'dentista_id' => $dentistaInativo->id,
            'dia_semana' => 1,
            'turno' => 'manha',
            'vagas_padrao' => 5,
        ]);

        $paciente = $this->criarPaciente('Dentista');
        $demandaEndo = $this->criarDemanda($this->endodontia);
        $demandaOrto = $this->criarDemanda($this->ortodontia);

        // Dentista inativo nos 3 fluxos
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $dentistaInativo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->realizarEncaixe([
            'paciente_id' => $paciente->id,
            'dentista_id' => $dentistaInativo->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->promoverDemandaReprimida(
            $demandaEndo->id,
            [
                'dentista_id' => $dentistaInativo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'manha',
                'tipo' => 'normal',
            ],
            $this->user->id
        ));

        // Especialidade incompatível nos 3 fluxos
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->ortodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->realizarEncaixe([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->ortodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->promoverDemandaReprimida(
            $demandaOrto->id,
            [
                'dentista_id' => $this->dentistaAtivo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'manha',
                'tipo' => 'normal',
            ],
            $this->user->id
        ));

        $this->assertSame('aguardando', $demandaEndo->fresh()->status);
        $this->assertSame('aguardando', $demandaOrto->fresh()->status);
        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Garante bloqueio aos domingos, turnos inválidos e ausência de escala válida (sem fallback fictício de 8 vagas).
     */
    public function test_nao_usa_capacidade_ficticia_sem_escala_e_bloqueia_domingo_ou_turno_invalido(): void
    {
        $paciente = $this->criarPaciente('Escala');
        $demanda = $this->criarDemanda();

        // Turno da tarde na segunda-feira NÃO possui DentistaGrade (anteriormente caía no fallback de 8 vagas no Service!)
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'tarde',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->realizarEncaixe([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'tarde',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->promoverDemandaReprimida(
            $demanda->id,
            [
                'dentista_id' => $this->dentistaAtivo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'tarde',
                'tipo' => 'normal',
            ],
            $this->user->id
        ));

        // Domingo bloqueado em todos os fluxos
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximoDomingo,
            'turno' => 'manha',
        ], $this->user->id));

        $this->assertThrowsDomainException(fn () => $this->service->realizarEncaixe([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'data_agendamento' => $this->proximoDomingo,
            'turno' => 'manha',
        ], $this->user->id));

        // Turno inválido bloqueado
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'madrugada',
        ], $this->user->id));

        $this->assertSame('aguardando', $demanda->fresh()->status);
        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Garante respeito ao limite de vagas normais (2 vagas na grade), preservando encaixes autorizados
     * e mantendo a demanda como 'aguardando' quando a promoção normal exceder o teto.
     */
    public function test_respeita_limite_de_vagas_normais_preserva_encaixes_e_mantem_demanda_aguardando_em_falha(): void
    {
        $p1 = $this->criarPaciente('Vaga1');
        $p2 = $this->criarPaciente('Vaga2');
        $p3 = $this->criarPaciente('Vaga3');
        $pEncaixe = $this->criarPaciente('EncaixeDireto');
        $demandaNormalLotada = $this->criarDemanda();
        $demandaEncaixeAutorizado = $this->criarDemanda();

        // Preenche as 2 vagas normais da grade
        $this->service->agendar([
            'paciente_id' => $p1->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id);

        $this->service->agendar([
            'paciente_id' => $p2->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id);

        // 3ª vaga normal deve falhar via agendar()
        $this->assertThrowsDomainException(fn () => $this->service->agendar([
            'paciente_id' => $p3->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'especialidade_id' => $this->endodontia->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id));

        // Promoção da fila como vaga 'normal' em turno lotado deve falhar e manter status 'aguardando'
        $this->assertThrowsDomainException(fn () => $this->service->promoverDemandaReprimida(
            $demandaNormalLotada->id,
            [
                'dentista_id' => $this->dentistaAtivo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'manha',
                'tipo' => 'normal',
            ],
            $this->user->id
        ));
        $this->assertSame('aguardando', $demandaNormalLotada->fresh()->status);

        // Encaixes autorizados continuam permitidos mesmo após lotação das vagas normais
        $encaixeDireto = $this->service->realizarEncaixe([
            'paciente_id' => $pEncaixe->id,
            'dentista_id' => $this->dentistaAtivo->id,
            'data_agendamento' => $this->proximaSegunda,
            'turno' => 'manha',
        ], $this->user->id);
        $this->assertSame('encaixe', $encaixeDireto->tipo);

        $encaixePromovido = $this->service->promoverDemandaReprimida(
            $demandaEncaixeAutorizado->id,
            [
                'dentista_id' => $this->dentistaAtivo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'manha',
                'tipo' => 'encaixe',
            ],
            $this->user->id
        );
        $this->assertSame('encaixe', $encaixePromovido->tipo);
        $this->assertSame('agendado', $demandaEncaixeAutorizado->fresh()->status);

        // Ao cancelar uma vaga normal, a vaga é liberada e a demanda pendente pode ser promovida como normal
        $primeiroAgendamento = Agendamento::where('paciente_id', $p1->id)->firstOrFail();
        $this->service->atualizarStatusChegada($primeiroAgendamento->id, 'cancelado');

        $promovidoAposCancelamento = $this->service->promoverDemandaReprimida(
            $demandaNormalLotada->id,
            [
                'dentista_id' => $this->dentistaAtivo->id,
                'data_agendamento' => $this->proximaSegunda,
                'turno' => 'manha',
                'tipo' => 'normal',
            ],
            $this->user->id
        );

        $this->assertSame('normal', $promovidoAposCancelamento->tipo);
        $this->assertSame('agendado', $demandaNormalLotada->fresh()->status);
    }

    /**
     * Helper para validar lançamento de DomainException sem efeitos colaterais parciais.
     */
    protected function assertThrowsDomainException(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Esperava-se o lançamento de uma DomainException, mas nenhuma exceção ocorreu.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }
    }
}
