<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\DemandaReprimida;
use App\Models\Dentista;
use App\Models\DentistaGrade;
use App\Models\Especialidade;
use App\Models\Paciente;
use App\Models\Ubs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DemandaReprimidaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Ubs $ubs;
    protected Especialidade $especialidade;
    protected Dentista $dentista;
    protected string $dataConsulta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->ubs = Ubs::create([
            'nome' => 'UBS Pajuçara',
        ]);

        $this->especialidade = Especialidade::create([
            'nome' => 'Cirurgia Bucomaxilofacial',
            'status_ativo' => true,
        ]);

        $this->dentista = Dentista::create([
            'especialidade_id' => $this->especialidade->id,
            'nome_completo' => 'Dr. Marcelo Cirurgião',
            'cro' => 'CRO-AL 5555',
            'status_ativo' => true,
        ]);

        // Próxima terça-feira (dia 2)
        $proximaTerca = Carbon::now()->next(Carbon::TUESDAY);
        $this->dataConsulta = $proximaTerca->toDateString();

        DentistaGrade::create([
            'dentista_id' => $this->dentista->id,
            'dia_semana' => 2,
            'turno' => 'tarde',
            'vagas_padrao' => 10,
        ]);
    }

    /**
     * Testa inserção na fila de espera e priorização de urgência sobre casos normais (RF19).
     */
    public function test_insercao_e_ordenacao_por_prioridade_na_fila_de_espera(): void
    {
        $pacienteNormal = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '52998224725',
            'nome_completo' => 'Paciente da Fila Normal',
            'data_nascimento' => '1990-01-01',
            'sexo' => 'M',
            'telefone_1' => '82999991111',
        ]);

        $pacienteUrgente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '65432198700',
            'nome_completo' => 'Paciente da Fila Urgente',
            'data_nascimento' => '1985-06-06',
            'sexo' => 'F',
            'telefone_1' => '82999992222',
        ]);

        // Cria primeiro o paciente normal
        $demandaNormal = DemandaReprimida::create([
            'paciente_id' => $pacienteNormal->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'normal',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDays(5)->toDateString(),
        ]);

        // Cria depois o paciente urgente
        $demandaUrgente = DemandaReprimida::create([
            'paciente_id' => $pacienteUrgente->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'urgente',
            'status' => 'aguardando',
            'data_solicitacao' => now()->toDateString(),
        ]);

        // Consulta usando o escopo de ordenação de fila (urgente tem precedência)
        $primeiroDaFila = DemandaReprimida::prioridadeFila()->first();

        $this->assertEquals($demandaUrgente->id, $primeiroDaFila->id);
    }

    /**
     * Testa promoção atômica da demanda reprimida para agendamento efetivo (RF20).
     */
    public function test_promocao_de_demanda_reprimida_para_agendamento(): void
    {
        $paciente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '52998224725',
            'nome_completo' => 'Paciente Para Promocao',
            'data_nascimento' => '1992-04-04',
            'sexo' => 'M',
            'telefone_1' => '82988884444',
        ]);

        $demanda = DemandaReprimida::create([
            'paciente_id' => $paciente->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'urgente',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDays(2)->toDateString(),
        ]);

        $dadosPromocao = [
            'dentista_id' => $this->dentista->id,
            'data_agendamento' => $this->dataConsulta,
            'turno' => 'tarde',
            'tipo' => 'normal',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('demanda-reprimida.promover', $demanda), $dadosPromocao);

        $response->assertRedirect();

        // Demanda reprimida deve ter status atualizado para 'agendado'
        $demanda->refresh();
        $this->assertEquals('agendado', $demanda->status);

        // Deve existir o novo agendamento criado no banco
        $this->assertDatabaseHas('agendamentos', [
            'paciente_id' => $paciente->id,
            'dentista_id' => $this->dentista->id,
            'especialidade_id' => $this->especialidade->id,
            'turno' => 'tarde',
            'status' => 'agendado',
        ]);

        $agendamentoCriado = Agendamento::where('paciente_id', $paciente->id)->first();
        $this->assertNotNull($agendamentoCriado);
        $this->assertEquals($this->dataConsulta, $agendamentoCriado->data_agendamento->format('Y-m-d'));
    }

    /**
     * Testa inserção na fila de espera informando turno preferencial.
     */
    public function test_pode_inserir_paciente_na_fila_de_espera_com_turno_preferencial(): void
    {
        $paciente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '52998224725',
            'nome_completo' => 'Paciente Com Turno',
            'data_nascimento' => '1995-03-10',
            'sexo' => 'M',
            'telefone_1' => '82999993333',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('demanda-reprimida.store'), [
                'paciente_id' => $paciente->id,
                'especialidade_id' => $this->especialidade->id,
                'turno_preferencial' => 'manha',
                'prioridade' => 'normal',
                'data_solicitacao' => now()->toDateString(),
            ]);

        $response->assertRedirect(route('demanda-reprimida.index'));
        $this->assertDatabaseHas('demanda_reprimida', [
            'paciente_id' => $paciente->id,
            'especialidade_id' => $this->especialidade->id,
            'turno_preferencial' => 'manha',
        ]);
    }

    /**
     * Testa inserção na fila de espera sem enviar turno_preferencial com fallback para 'qualquer'.
     */
    public function test_pode_inserir_paciente_na_fila_sem_turno_com_fallback_para_qualquer(): void
    {
        $paciente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '65432198700',
            'nome_completo' => 'Paciente Sem Turno',
            'data_nascimento' => '1992-05-15',
            'sexo' => 'F',
            'telefone_1' => '82999994444',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('demanda-reprimida.store'), [
                'paciente_id' => $paciente->id,
                'especialidade_id' => $this->especialidade->id,
                // sem turno_preferencial
                'prioridade' => 'urgente',
                'data_solicitacao' => now()->toDateString(),
            ]);

        $response->assertRedirect(route('demanda-reprimida.index'));
        $this->assertDatabaseHas('demanda_reprimida', [
            'paciente_id' => $paciente->id,
            'especialidade_id' => $this->especialidade->id,
            'turno_preferencial' => 'qualquer',
            'prioridade' => 'urgente',
        ]);
    }

    /**
     * Testa busca parcial por nome, CPF, CNS e telefone (com e sem máscara) na listagem.
     */
    public function test_busca_por_nome_cpf_cns_e_telefone_parcial_com_e_sem_mascara(): void
    {
        $pacienteAlvo = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '52998224725',
            'cns' => '700000891670003',
            'nome_completo' => 'MARIA JOSÉ DA CONCEIÇÃO',
            'data_nascimento' => '1988-07-12',
            'sexo' => 'F',
            'telefone_1' => '(82) 99876-5432',
            'telefone_2' => '8235431200',
        ]);

        $outroPaciente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '11144477735',
            'cns' => '700999111222333',
            'nome_completo' => 'CARLOS EDUARDO RAMOS',
            'data_nascimento' => '1991-02-20',
            'sexo' => 'M',
            'telefone_1' => '82991112233',
        ]);

        DemandaReprimida::create([
            'paciente_id' => $pacienteAlvo->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'normal',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDays(2)->toDateString(),
        ]);

        DemandaReprimida::create([
            'paciente_id' => $outroPaciente->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'normal',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDay()->toDateString(),
        ]);

        $cenariosAlvo = [
            'josé',                 // Nome parcial com acento e minúsculas
            'CONCEIÇÃO',            // Nome parcial
            '529.982.247-25',       // CPF com máscara
            '52998224725',          // CPF sem máscara
            '529.982',              // CPF parcial com máscara
            '982247',               // CPF parcial sem máscara
            '700 0008 9167 0003',   // CNS com espaços
            '700.0008.9167.0003',   // CNS com pontos
            '891670',               // CNS parcial
            '(82) 99876-5432',      // Telefone 1 com máscara (salvo com máscara)
            '82998765432',          // Telefone 1 sem máscara (salvo com máscara)
            '99876-54',             // Telefone 1 parcial com máscara
            '(82) 3543-1200',       // Telefone 2 com máscara (salvo sem máscara)
            '35431200',             // Telefone 2 parcial sem máscara
        ];

        foreach ($cenariosAlvo as $termo) {
            $this->actingAs($this->user)
                ->get(route('demanda-reprimida.index', ['busca' => $termo]))
                ->assertOk()
                ->assertSee('MARIA JOSÉ DA CONCEIÇÃO')
                ->assertDontSee('CARLOS EDUARDO RAMOS')
                ->assertSee('placeholder="Buscar paciente..."', false)
                ->assertSee('value="' . e($termo) . '"', false);
        }
    }

    /**
     * Testa que a busca abrange registros fora da primeira página e preserva filtros, ordenação e paginação.
     */
    public function test_busca_abrange_todas_as_paginas_e_preserva_filtros_ordenacao_e_paginacao(): void
    {
        $outraEspecialidade = Especialidade::create([
            'nome' => 'Endodontia',
            'status_ativo' => true,
        ]);

        // Cria 16 solicitações anteriores para empurrar o próximo registro normal para a página 2 (paginate 15)
        for ($i = 1; $i <= 16; $i++) {
            $p = Paciente::create([
                'ubs_id' => $this->ubs->id,
                'nome_completo' => sprintf('PACIENTE ANTERIOR %02d', $i),
                'data_nascimento' => '1990-01-01',
                'sexo' => 'M',
                'telefone_1' => sprintf('8298000%04d', $i),
            ]);

            DemandaReprimida::create([
                'paciente_id' => $p->id,
                'especialidade_id' => $this->especialidade->id,
                'prioridade' => 'normal',
                'status' => 'aguardando',
                'data_solicitacao' => now()->subDays(30 - $i)->toDateString(),
            ]);
        }

        // Paciente que ficaria na página 2 sem filtro de busca
        $pacientePagina2 = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'cpf' => '65432198700',
            'nome_completo' => 'SEVERINO ALMEIDA NETO',
            'data_nascimento' => '1975-05-10',
            'sexo' => 'M',
            'telefone_1' => '(82) 99777-8899',
        ]);

        DemandaReprimida::create([
            'paciente_id' => $pacientePagina2->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'normal',
            'status' => 'aguardando',
            'data_solicitacao' => now()->toDateString(),
        ]);

        // Paciente urgente com mesmo sobrenome para validar ordenação por prioridade dentro da busca
        $pacienteUrgente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => 'HELENA ALMEIDA COSTA',
            'data_nascimento' => '1982-09-18',
            'sexo' => 'F',
            'telefone_1' => '(82) 99666-1122',
        ]);

        DemandaReprimida::create([
            'paciente_id' => $pacienteUrgente->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'urgente',
            'status' => 'aguardando',
            'data_solicitacao' => now()->toDateString(),
        ]);

        // Paciente de outra especialidade com mesmo sobrenome (não deve aparecer ao filtrar por especialidade)
        $pacienteOutraEsp = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => 'ROBERTO ALMEIDA LIMA',
            'data_nascimento' => '1980-03-03',
            'sexo' => 'M',
            'telefone_1' => '(82) 99555-3344',
        ]);

        DemandaReprimida::create([
            'paciente_id' => $pacienteOutraEsp->id,
            'especialidade_id' => $outraEspecialidade->id,
            'prioridade' => 'urgente',
            'status' => 'aguardando',
            'data_solicitacao' => now()->toDateString(),
        ]);

        // Sem busca na página 1, SEVERINO está na página 2
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index'))
            ->assertOk()
            ->assertDontSee('SEVERINO ALMEIDA NETO');

        // Com busca combinada ao filtro de especialidade: encontra registros de qualquer página,
        // respeita o filtro de especialidade e mantém urgente antes de normal
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', [
                'busca' => 'ALMEIDA',
                'especialidade_id' => $this->especialidade->id,
                'status' => 'aguardando',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['HELENA ALMEIDA COSTA', 'SEVERINO ALMEIDA NETO'])
            ->assertDontSee('ROBERTO ALMEIDA LIMA')
            ->assertSee('href="' . route('demanda-reprimida.index') . '"', false);

        // Verifica preservação da query string de busca nos links de paginação e acesso à página 2
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', [
                'busca' => 'PACIENTE ANTERIOR',
                'especialidade_id' => $this->especialidade->id,
            ]))
            ->assertOk()
            ->assertSee('busca=PACIENTE%20ANTERIOR', false)
            ->assertSee('especialidade_id=' . $this->especialidade->id, false)
            ->assertSee('page=2', false);

        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', [
                'busca' => 'PACIENTE ANTERIOR',
                'especialidade_id' => $this->especialidade->id,
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('PACIENTE ANTERIOR 16');
    }

    /**
     * Testa os modos de ordenação (prioridade, mais antigos e mais recentes) baseados na data de entrada na fila.
     */
    public function test_ordenacao_por_prioridade_mais_antigos_e_mais_recentes(): void
    {
        $antigoNormal = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => 'PACIENTE ANTIGO NORMAL',
            'data_nascimento' => '1980-01-10',
            'sexo' => 'M',
            'telefone_1' => '82991000001',
        ]);

        $intermediarioUrgente = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => 'PACIENTE INTERMEDIARIO URGENTE',
            'data_nascimento' => '1985-04-15',
            'sexo' => 'F',
            'telefone_1' => '82991000002',
        ]);

        $recenteNormal = Paciente::create([
            'ubs_id' => $this->ubs->id,
            'nome_completo' => 'PACIENTE RECENTE NORMAL',
            'data_nascimento' => '1992-08-20',
            'sexo' => 'M',
            'telefone_1' => '82991000003',
        ]);

        DemandaReprimida::create([
            'paciente_id' => $antigoNormal->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'normal',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDays(10)->toDateString(),
        ]);

        DemandaReprimida::create([
            'paciente_id' => $intermediarioUrgente->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'urgente',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDays(5)->toDateString(),
        ]);

        DemandaReprimida::create([
            'paciente_id' => $recenteNormal->id,
            'especialidade_id' => $this->especialidade->id,
            'prioridade' => 'normal',
            'status' => 'aguardando',
            'data_solicitacao' => now()->subDay()->toDateString(),
        ]);

        // Padrão (por prioridade): urgente primeiro, depois mais antigo
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'PACIENTE INTERMEDIARIO URGENTE',
                'PACIENTE ANTIGO NORMAL',
                'PACIENTE RECENTE NORMAL',
            ])
            ->assertSee('registros encontrados');

        // Mais antigos primeiro (estritamente cronológico pela data de entrada na fila)
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', ['ordenacao' => 'mais_antigos']))
            ->assertOk()
            ->assertSeeInOrder([
                'PACIENTE ANTIGO NORMAL',
                'PACIENTE INTERMEDIARIO URGENTE',
                'PACIENTE RECENTE NORMAL',
            ]);

        // Mais recentes primeiro (estritamente cronológico decrescente)
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', ['ordenacao' => 'mais_recentes']))
            ->assertOk()
            ->assertSeeInOrder([
                'PACIENTE RECENTE NORMAL',
                'PACIENTE INTERMEDIARIO URGENTE',
                'PACIENTE ANTIGO NORMAL',
            ]);

        // Ordenação inválida no backend deve cair no padrão por prioridade
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', ['ordenacao' => 'invalida']))
            ->assertOk()
            ->assertSeeInOrder([
                'PACIENTE INTERMEDIARIO URGENTE',
                'PACIENTE ANTIGO NORMAL',
                'PACIENTE RECENTE NORMAL',
            ]);
    }

    /**
     * Testa controle de registros por página (10, 25, 50, 100), validação backend, padrão 15, totalizador e persistência na URL.
     */
    public function test_registros_por_pagina_validacao_backend_totalizador_e_preservacao_na_url(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $p = Paciente::create([
                'ubs_id' => $this->ubs->id,
                'nome_completo' => sprintf('FILA PAGINADA %03d', $i),
                'data_nascimento' => '1990-01-01',
                'sexo' => 'F',
                'telefone_1' => sprintf('8297000%04d', $i),
            ]);

            DemandaReprimida::create([
                'paciente_id' => $p->id,
                'especialidade_id' => $this->especialidade->id,
                'prioridade' => 'normal',
                'status' => 'aguardando',
                'data_solicitacao' => now()->subDays(40 - $i)->toDateString(),
            ]);
        }

        // Padrão atual preservado: 15 por página, total de 30 exibido
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index'))
            ->assertOk()
            ->assertSee('FILA PAGINADA 015')
            ->assertDontSee('FILA PAGINADA 016')
            ->assertSee('>30</span> registros encontrados', false);

        // Opção 10 por página + preservação de parâmetros nos links de paginação
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', [
                'busca' => 'FILA PAGINADA',
                'ordenacao' => 'mais_antigos',
                'por_pagina' => 10,
            ]))
            ->assertOk()
            ->assertSee('FILA PAGINADA 010')
            ->assertDontSee('FILA PAGINADA 011')
            ->assertSee('ordenacao=mais_antigos', false)
            ->assertSee('por_pagina=10', false)
            ->assertSee('href="' . route('demanda-reprimida.index') . '"', false);

        // Opção 25 por página
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', ['por_pagina' => 25]))
            ->assertOk()
            ->assertSee('FILA PAGINADA 025')
            ->assertDontSee('FILA PAGINADA 026');

        // Opções 50 e 100 exibem todos os 30 registros numa única página
        foreach ([50, 100] as $limite) {
            $this->actingAs($this->user)
                ->get(route('demanda-reprimida.index', ['por_pagina' => $limite]))
                ->assertOk()
                ->assertSee('FILA PAGINADA 001')
                ->assertSee('FILA PAGINADA 030');
        }

        // Valores inválidos no backend (ex: 5, 999, texto, array) restauram o padrão de 15 registros
        foreach ([5, 999, 'abc', ['10']] as $valorInvalido) {
            $this->actingAs($this->user)
                ->get(route('demanda-reprimida.index', ['por_pagina' => $valorInvalido]))
                ->assertOk()
                ->assertSee('FILA PAGINADA 015')
                ->assertDontSee('FILA PAGINADA 016');
        }

        // Totalizador com 0 resultados encontrados
        $this->actingAs($this->user)
            ->get(route('demanda-reprimida.index', ['busca' => 'INEXISTENTE_XYZ']))
            ->assertOk()
            ->assertSee('>0</span> registros encontrados', false);
    }
}
