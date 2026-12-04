<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Auditoria;
use App\Models\Dentista;
use App\Models\DentistaGrade;
use App\Models\Especialidade;
use App\Models\Paciente;
use App\Models\Ubs;
use App\Models\User;
use App\Services\AgendamentoService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgendamentoStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    protected AgendamentoService $service;
    protected User $admin;
    protected User $operador;
    protected Ubs $ubs;
    protected Especialidade $especialidade;
    protected Dentista $dentista;
    protected string $dataSegunda;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-07 07:30:00'); // Segunda-feira

        $this->service = app(AgendamentoService::class);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->operador = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $this->ubs = Ubs::create(['nome' => 'UBS Centro']);

        $this->especialidade = Especialidade::create([
            'nome' => 'Periodontia',
            'status_ativo' => true,
        ]);

        $this->dentista = Dentista::create([
            'especialidade_id' => $this->especialidade->id,
            'nome_completo' => 'Dr. Roberto Periodontista',
            'cro' => 'CRO-AL 7788',
            'status_ativo' => true,
        ]);

        $this->dataSegunda = '2026-12-07';

        DentistaGrade::create([
            'dentista_id' => $this->dentista->id,
            'dia_semana' => 1,
            'turno' => 'manha',
            'vagas_padrao' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function criarAgendamento(string $status = 'agendado', ?string $horarioChegada = null): Agendamento
    {
        $paciente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => 'Paciente Fluxo ' . uniqid(),
            'data_nascimento' => '1988-03-14',
            'sexo' => 'M',
            'telefone_1' => '82998887766',
        ]);

        return Agendamento::create([
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentista->id,
            'especialidade_id' => $this->especialidade->id,
            'user_id' => $this->operador->id,
            'data_agendamento' => $this->dataSegunda,
            'turno' => 'manha',
            'tipo' => 'normal',
            'status' => $status,
            'horario_chegada' => $horarioChegada,
        ]);
    }

    /**
     * Testa o fluxo operacional completo e garante que o horário de chegada original NUNCA é sobrescrito indevidamente.
     */
    public function test_fluxo_operacional_valido_preserva_horario_de_chegada_original(): void
    {
        $agendamento = $this->criarAgendamento('agendado');

        Carbon::setTestNow('2026-12-07 07:42:15');

        // 1. Chegada na recepção (Operador)
        $this->actingAs($this->operador)
            ->post(route('agenda.chegada', $agendamento))
            ->assertRedirect()
            ->assertSessionHas('success');

        $agendamento->refresh();
        $this->assertSame('presente', $agendamento->status);
        $this->assertSame('07:42:15', $agendamento->horario_chegada);

        // 2. Tentativa duplicada de registrar chegada mais tarde NÃO deve sobrescrever horario_chegada
        Carbon::setTestNow('2026-12-07 08:15:00');
        $this->actingAs($this->operador)
            ->post(route('agenda.chegada', $agendamento))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('07:42:15', $agendamento->fresh()->horario_chegada);

        // 3. Chamada para atendimento
        $this->actingAs($this->operador)
            ->patch(route('agenda.status', $agendamento), ['status' => 'em_atendimento'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $agendamento->refresh();
        $this->assertSame('em_atendimento', $agendamento->status);
        $this->assertSame('07:42:15', $agendamento->horario_chegada);

        // 4. Retorno temporário à recepção (mesmo enviando outro horario_chegada) preserva o horário original
        Carbon::setTestNow('2026-12-07 08:40:00');
        $this->actingAs($this->operador)
            ->patch(route('agenda.status', $agendamento), [
                'status' => 'presente',
                'horario_chegada' => '08:40:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $agendamento->refresh();
        $this->assertSame('presente', $agendamento->status);
        $this->assertSame('07:42:15', $agendamento->horario_chegada);

        // 5. Retoma atendimento e conclui
        $this->actingAs($this->operador)
            ->patch(route('agenda.status', $agendamento), ['status' => 'em_atendimento'])
            ->assertSessionHas('success');

        $this->actingAs($this->operador)
            ->patch(route('agenda.status', $agendamento), ['status' => 'concluido'])
            ->assertSessionHas('success');

        $agendamento->refresh();
        $this->assertSame('concluido', $agendamento->status);
        $this->assertSame('07:42:15', $agendamento->horario_chegada);
    }

    /**
     * Testa bloqueio de saltos incoerentes e de alterações proibidas em estados finais (concluido, cancelado, falta),
     * inclusive quando tentadas por um administrador com justificativa.
     */
    public function test_bloqueia_transicoes_incoerentes_em_todos_os_perfis(): void
    {
        $agendado = $this->criarAgendamento('agendado');
        $emAtendimento = $this->criarAgendamento('em_atendimento', '07:50:00');
        $concluido = $this->criarAgendamento('concluido', '07:35:00');
        $cancelado = $this->criarAgendamento('cancelado');
        $falta = $this->criarAgendamento('falta');

        $transicoesProibidas = [
            [$agendado, 'em_atendimento'],
            [$agendado, 'concluido'],
            [$emAtendimento, 'falta'],
            [$emAtendimento, 'cancelado'],
            [$emAtendimento, 'agendado'],
            [$concluido, 'cancelado'],
            [$concluido, 'falta'],
            [$concluido, 'agendado'],
            [$concluido, 'presente'],
            [$cancelado, 'concluido'],
            [$cancelado, 'em_atendimento'],
            [$cancelado, 'presente'],
            [$cancelado, 'falta'],
            [$falta, 'concluido'],
            [$falta, 'em_atendimento'],
        ];

        foreach ($transicoesProibidas as [$registro, $destinoProibido]) {
            $statusOriginal = $registro->status;

            try {
                $this->service->atualizarStatusChegada(
                    agendamentoId: $registro->id,
                    status: $destinoProibido,
                    ator: $this->admin,
                    justificativa: 'Tentativa de transição incoerente para teste'
                );
                $this->fail("Deveria bloquear transição incoerente {$statusOriginal} -> {$destinoProibido}");
            } catch (DomainException) {
                $this->assertSame($statusOriginal, $registro->fresh()->status);
            }
        }

        // Endpoint DELETE /agenda/{agendamento} não pode cancelar consulta concluída ou com falta
        foreach ([$concluido, $falta, $emAtendimento] as $registroProtegido) {
            $statusAntes = $registroProtegido->status;

            $this->actingAs($this->admin)
                ->delete(route('agenda.destroy', $registroProtegido))
                ->assertSessionHas('error');

            $this->assertSame($statusAntes, $registroProtegido->fresh()->status);
        }
    }

    /**
     * Testa que correções legítimas de estados finais exigem perfil Admin e justificativa auditável,
     * registrando evento específico em auditorias e validando capacidade ao reabrir cancelamento.
     */
    public function test_correcoes_legitimas_exigem_admin_e_justificativa_auditavel_e_respeitam_capacidade(): void
    {
        $falta = $this->criarAgendamento('falta');
        $concluido = $this->criarAgendamento('concluido', '07:40:00');
        $cancelado = $this->criarAgendamento('cancelado');

        // 1. Operador comum NÃO pode reverter falta mesmo informando justificativa
        $this->actingAs($this->operador)
            ->patchJson(route('agenda.status', $falta), [
                'status' => 'presente',
                'justificativa' => 'Paciente chegou atrasado com atestado da UBS.',
            ])
            ->assertStatus(422);
        $this->assertSame('falta', $falta->fresh()->status);

        // 2. Admin SEM justificativa válida NÃO pode reverter falta
        $this->actingAs($this->admin)
            ->patchJson(route('agenda.status', $falta), [
                'status' => 'presente',
                'justificativa' => 'curta',
            ])
            ->assertStatus(422);
        $this->assertSame('falta', $falta->fresh()->status);

        // 3. Admin COM justificativa auditável reverte falta -> presente com registro em auditorias
        Carbon::setTestNow('2026-12-07 08:05:00');
        $this->actingAs($this->admin)
            ->patch(route('agenda.status', $falta), [
                'status' => 'presente',
                'justificativa' => 'Falta lançada por engano na linha errada da recepção.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $falta->refresh();
        $this->assertSame('presente', $falta->status);
        $this->assertSame('08:05:00', $falta->horario_chegada);

        $auditoriaFalta = Auditoria::where('tabela_afetada', 'agendamentos')
            ->where('registro_id', $falta->id)
            ->where('acao', 'agendamentos.correcao_status')
            ->latest('id')
            ->first();

        $this->assertNotNull($auditoriaFalta);
        $this->assertSame('falta', $auditoriaFalta->dados_anteriores['status']);
        $this->assertSame('presente', $auditoriaFalta->dados_novos['status']);
        $this->assertSame('Falta lançada por engano na linha errada da recepção.', $auditoriaFalta->dados_novos['justificativa']);

        // 4. Admin reabre concluido -> em_atendimento preservando horario_chegada original (07:40:00)
        $this->actingAs($this->admin)
            ->patch(route('agenda.status', $concluido), [
                'status' => 'em_atendimento',
                'justificativa' => 'Baixa de conclusão clicada antes do término do procedimento.',
            ])
            ->assertSessionHas('success');

        $concluido->refresh();
        $this->assertSame('em_atendimento', $concluido->status);
        $this->assertSame('07:40:00', $concluido->horario_chegada);

        // 5. Reabrir cancelado -> agendado falha se a grade (vagas_padrao = 1) já estiver ocupada pelas consultas ativas acima
        $this->actingAs($this->admin)
            ->patchJson(route('agenda.status', $cancelado), [
                'status' => 'agendado',
                'justificativa' => 'Cancelamento efetuado por equívoco telefônico.',
            ])
            ->assertStatus(422);
        $this->assertSame('cancelado', $cancelado->fresh()->status);

        // Aumentando a capacidade da grade, a reabertura administrativa sucede com auditoria
        DentistaGrade::where('dentista_id', $this->dentista->id)->update(['vagas_padrao' => 5]);

        $this->actingAs($this->admin)
            ->patch(route('agenda.status', $cancelado), [
                'status' => 'agendado',
                'justificativa' => 'Cancelamento efetuado por equívoco telefônico.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('agendado', $cancelado->fresh()->status);
    }

    /**
     * Verifica que a interface agenda/index não exibe Registrar Chegada para registros com falta ou cancelados.
     */
    public function test_interface_agenda_nao_exibe_registrar_chegada_para_falta_ou_cancelado(): void
    {
        $this->criarAgendamento('falta');

        $this->actingAs($this->operador)
            ->get(route('agenda.index', ['data' => $this->dataSegunda, 'turno' => 'manha']))
            ->assertOk()
            ->assertDontSee('Registrar Chegada')
            ->assertDontSee('Corrigir')
            ->assertSee('Encerrado');

        $this->actingAs($this->admin)
            ->get(route('agenda.index', ['data' => $this->dataSegunda, 'turno' => 'manha']))
            ->assertOk()
            ->assertDontSee('Registrar Chegada')
            ->assertSee('Corrigir');
    }
}
