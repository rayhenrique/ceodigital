<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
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

class FeriadoTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operador;
    protected Ubs $ubs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->operador = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $this->ubs = Ubs::create([
            'nome' => 'UBS Central Teste',
            'endereco' => 'Rua do Teste, 100',
            'diretor' => 'Diretor Teste',
            'contato' => '82999998888',
        ]);
    }

    /**
     * Testa se operadores e administradores podem visualizar a lista de feriados.
     */
    public function test_usuario_autenticado_pode_visualizar_feriados(): void
    {
        Feriado::create([
            'data' => '2026-11-15',
            'descricao' => 'Proclamação da República',
            'tipo' => 'nacional',
            'bloqueia_agendamento' => true,
        ]);

        $response = $this->actingAs($this->operador)->get(route('feriados.index', ['ano' => 2026]));
        $response->assertOk();
        $response->assertSee('Proclamação da República');
        $response->assertSee('Nacional');
    }

    /**
     * Testa que apenas administradores podem criar novos feriados.
     */
    public function test_apenas_admin_pode_criar_feriado(): void
    {
        // Operador comum não deve ter acesso (403)
        $responseOperador = $this->actingAs($this->operador)->post(route('feriados.store'), [
            'data' => '2026-06-24',
            'descricao' => 'São João Municipal',
            'tipo' => 'municipal',
            'bloqueia_agendamento' => true,
        ]);
        $responseOperador->assertForbidden();

        // Admin consegue cadastrar com sucesso
        $responseAdmin = $this->actingAs($this->admin)->post(route('feriados.store'), [
            'data' => '2026-06-24',
            'descricao' => 'São João Municipal',
            'tipo' => 'municipal',
            'bloqueia_agendamento' => true,
        ]);
        $responseAdmin->assertRedirect(route('feriados.index', ['ano' => 2026]));
        $this->assertDatabaseHas('feriados', [
            'descricao' => 'São João Municipal',
            'tipo' => 'municipal',
        ]);
        $feriadoCriado = Feriado::where('descricao', 'São João Municipal')->first();
        $this->assertNotNull($feriadoCriado);
        $this->assertEquals('2026-06-24', $feriadoCriado->data->toDateString());
    }

    /**
     * Testa se a sincronização de feriados nacionais funciona.
     */
    public function test_admin_pode_importar_feriados_nacionais(): void
    {
        $response = $this->actingAs($this->admin)->post(route('feriados.importar-nacionais'), [
            'ano' => 2026,
        ]);

        $response->assertRedirect(route('feriados.index', ['ano' => 2026]));
        $this->assertDatabaseHas('feriados', [
            'descricao' => 'Natal',
        ]);
        $natal = Feriado::where('descricao', 'Natal')->whereYear('data', 2026)->first();
        $this->assertNotNull($natal);
        $this->assertEquals('2026-12-25', $natal->data->toDateString());
    }

    /**
     * Testa se o formulário de agendamento bloqueia agendamentos em dias de feriado.
     */
    public function test_bloqueio_de_agendamento_em_dia_de_feriado(): void
    {
        $especialidade = Especialidade::create([
            'nome' => 'Cirurgia Teste',
            'tempo_medio_minutos' => 45,
        ]);

        $dentista = Dentista::create([
            'nome_completo' => 'Dr. Feriado Teste',
            'cro' => 'CRO-12345',
            'especialidade_id' => $especialidade->id,
            'status_ativo' => true,
        ]);

        // Grade na sexta-feira (dia_semana = 5)
        DentistaGrade::create([
            'dentista_id' => $dentista->id,
            'dia_semana' => 5,
            'turno' => 'manha',
            'vagas_padrao' => 10,
        ]);

        $paciente = Paciente::create([
            'nome_completo' => 'Paciente Feriado',
            'cpf' => '83427519000',
            'data_nascimento' => '1995-05-10',
            'sexo' => 'M',
            'telefone_1' => '82999991111',
            'ubs_id' => $this->ubs->id,
        ]);

        // 25 de Dezembro de 2026 é uma sexta-feira (dia 5)
        $dataFeriado = '2026-12-25';
        Feriado::create([
            'data' => $dataFeriado,
            'descricao' => 'Natal',
            'tipo' => 'nacional',
            'bloqueia_agendamento' => true,
        ]);

        // Tenta agendar no dia do feriado via FormRequest (POST /agenda)
        $response = $this->actingAs($this->operador)->post(route('agenda.store'), [
            'paciente_id' => $paciente->id,
            'dentista_id' => $dentista->id,
            'especialidade_id' => $especialidade->id,
            'data_agendamento' => $dataFeriado,
            'turno' => 'manha',
            'tipo' => 'normal',
        ]);

        $response->assertSessionHasErrors('data_agendamento');
        $this->assertDatabaseMissing('agendamentos', [
            'paciente_id' => $paciente->id,
            'data_agendamento' => $dataFeriado,
        ]);
    }

    /**
     * Testa o recálculo matemático da taxa de ocupação real desconsiderando a capacidade de dias de feriado.
     */
    public function test_feriado_reduz_capacidade_mensal_e_eleva_taxa_de_ocupacao_real(): void
    {
        $especialidade = Especialidade::create([
            'nome' => 'Periodontia Real',
            'tempo_medio_minutos' => 30,
        ]);

        $dentista = Dentista::create([
            'nome_completo' => 'Dr. Avaliador de Taxa',
            'cro' => 'CRO-5544',
            'especialidade_id' => $especialidade->id,
            'status_ativo' => true,
        ]);

        // Grade ativa para sextas-feiras (dia_semana = 5), manhã, 10 vagas
        DentistaGrade::create([
            'dentista_id' => $dentista->id,
            'dia_semana' => 5,
            'turno' => 'manha',
            'vagas_padrao' => 10,
        ]);

        $paciente = Paciente::create([
            'nome_completo' => 'Paciente da Sexta',
            'cpf' => '01234567890',
            'data_nascimento' => '1992-02-02',
            'sexo' => 'F',
            'telefone_1' => '82988882222',
            'ubs_id' => $this->ubs->id,
        ]);

        // Em Dezembro de 2026:
        // Existem 4 sextas-feiras: 04/12, 11/12, 18/12 e 25/12.
        // Sem feriado: Capacidade total = 4 * 10 = 40 vagas.
        $service = app(AgendamentoService::class);
        $mapaSemFeriado = $service->obterMapaMensal(2026, 12, $especialidade->id, $dentista->id);
        $this->assertEquals(40, $mapaSemFeriado['kpis']['capacidade_total']);

        // Cadastramos 25/12 como feriado de Natal
        Feriado::create([
            'data' => '2026-12-25',
            'descricao' => 'Natal',
            'tipo' => 'nacional',
            'bloqueia_agendamento' => true,
        ]);

        // Agendamos 15 pacientes em outras datas de dezembro (04/12 e 11/12)
        for ($i = 0; $i < 10; $i++) {
            Agendamento::create([
                'paciente_id' => $paciente->id,
                'dentista_id' => $dentista->id,
                'especialidade_id' => $especialidade->id,
                'user_id' => $this->admin->id,
                'data_agendamento' => '2026-12-04',
                'turno' => 'manha',
                'tipo' => 'normal',
                'status' => 'agendado',
            ]);
        }

        // Com o feriado:
        // A capacidade total do mês cai de 40 para 30 vagas (pois 25/12 teve sua capacidade zerada).
        // A taxa de ocupação agora é (10 / 30) * 100 = 33.3%, em vez de (10 / 40) * 100 = 25.0%.
        $mapaComFeriado = $service->obterMapaMensal(2026, 12, $especialidade->id, $dentista->id);

        $this->assertEquals(30, $mapaComFeriado['kpis']['capacidade_total']);
        $this->assertEquals(10, $mapaComFeriado['kpis']['total_agendados']);
        $this->assertEquals(33.3, $mapaComFeriado['kpis']['taxa_ocupacao']);

        // Valida que o dia 25 de Dezembro na grade do mapa foi sinalizado como feriado
        $diaNatal = collect($mapaComFeriado['dias_grade'])->firstWhere('data', '2026-12-25');
        $this->assertNotNull($diaNatal);
        $this->assertTrue($diaNatal['is_feriado']);
        $this->assertEquals(0, $diaNatal['capacidade']);
        $this->assertEquals('Natal', $diaNatal['texto_status']);
    }
}
