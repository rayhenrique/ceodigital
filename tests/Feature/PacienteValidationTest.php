<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\Ubs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacienteValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Ubs $ubs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $this->ubs = Ubs::create([
            'nome' => 'UBS Centro',
            'endereco' => 'Rua Principal, 100',
            'diretor' => 'Dr. Gestor',
            'contato' => '82999990000',
        ]);
    }

    /**
     * Testa rejeição de CPF com dígitos verificadores matematicamente inválidos.
     */
    public function test_rejeita_cpf_com_digitos_invalidos(): void
    {
        $dados = [
            'nome_completo' => 'João da Silva',
            'cpf' => '111.222.333-44', // CPF matematicamente inválido
            'data_nascimento' => '1990-05-15',
            'sexo' => 'M',
            'telefone_1' => '82999998888',
            'ubs_id' => $this->ubs->id,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pacientes.store'), $dados);

        $response->assertSessionHasErrors(['cpf']);
        $this->assertDatabaseMissing('pacientes', ['nome_completo' => 'João da Silva']);
    }

    /**
     * Testa rejeição de CPF duplicado na base de dados.
     */
    public function test_rejeita_cpf_duplicado(): void
    {
        // CPF válido: 52998224725
        Paciente::create([
            'nome_completo' => 'Maria Primeira',
            'cpf' => '52998224725',
            'data_nascimento' => '1985-02-10',
            'sexo' => 'F',
            'telefone_1' => '82988887777',
            'ubs_id' => $this->ubs->id,
        ]);

        $dadosDuplicados = [
            'nome_completo' => 'Maria Segunda',
            'cpf' => '529.982.247-25', // Mesmo CPF com pontuação
            'data_nascimento' => '1992-08-20',
            'sexo' => 'F',
            'telefone_1' => '82977776666',
            'ubs_id' => $this->ubs->id,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pacientes.store'), $dadosDuplicados);

        $response->assertSessionHasErrors(['cpf']);
        $this->assertDatabaseMissing('pacientes', ['nome_completo' => 'Maria Segunda']);
    }

    /**
     * Testa persistência com CPF válido e sua higienização para 11 dígitos numéricos.
     */
    public function test_persiste_paciente_com_cpf_valido_e_sanitiza(): void
    {
        // CPF válido gerado matematicamente: 52998224725
        $dadosValidos = [
            'nome_completo' => 'Carlos Valido dos Santos',
            'cpf' => '529.982.247-25',
            'data_nascimento' => '1988-12-01',
            'sexo' => 'M',
            'telefone_1' => '82991112233',
            'ubs_id' => $this->ubs->id,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pacientes.store'), $dadosValidos);

        $response->assertRedirect();
        $this->assertDatabaseHas('pacientes', [
            'nome_completo' => 'Carlos Valido dos Santos',
            'cpf' => '52998224725', // Armazenado sem máscara
        ]);
    }

    /**
     * Testa cadastro com sucesso de paciente sem informar CPF (campo opcional).
     */
    public function test_permite_cadastrar_paciente_sem_cpf(): void
    {
        $dadosSemCpf = [
            'nome_completo' => 'Paciente Sem Documento',
            'cpf' => '',
            'data_nascimento' => '1995-03-20',
            'sexo' => 'F',
            'telefone_1' => '82998881122',
            'ubs_id' => $this->ubs->id,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pacientes.store'), $dadosSemCpf);

        $response->assertRedirect();
        $this->assertDatabaseHas('pacientes', [
            'nome_completo' => 'Paciente Sem Documento',
            'cpf' => null,
        ]);
    }

    /**
     * Garante que múltiplos pacientes sem CPF podem ser cadastrados sem colisão de unicidade.
     */
    public function test_permite_multiplos_pacientes_sem_cpf_sem_conflito(): void
    {
        $paciente1 = Paciente::create([
            'nome_completo' => 'Primeiro Sem CPF',
            'cpf' => null,
            'data_nascimento' => '1990-01-01',
            'sexo' => 'M',
            'telefone_1' => '82991110001',
            'ubs_id' => $this->ubs->id,
        ]);

        $dadosSegundo = [
            'nome_completo' => 'Segundo Sem CPF',
            'cpf' => '',
            'data_nascimento' => '1992-02-02',
            'sexo' => 'F',
            'telefone_1' => '82991110002',
            'ubs_id' => $this->ubs->id,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pacientes.store'), $dadosSegundo);

        $response->assertRedirect();
        $this->assertDatabaseHas('pacientes', [
            'nome_completo' => 'Segundo Sem CPF',
            'cpf' => null,
        ]);
    }

    /**
     * Testa atualização de paciente removendo o CPF existente.
     */
    public function test_permite_atualizar_paciente_removendo_cpf(): void
    {
        $paciente = Paciente::create([
            'nome_completo' => 'Paciente Com CPF Original',
            'cpf' => '52998224725',
            'data_nascimento' => '1980-05-10',
            'sexo' => 'M',
            'telefone_1' => '82991113344',
            'ubs_id' => $this->ubs->id,
        ]);

        $dadosAtualizados = [
            'nome_completo' => 'Paciente Agora Sem CPF',
            'cpf' => '',
            'data_nascimento' => '1980-05-10',
            'sexo' => 'M',
            'telefone_1' => '82991113344',
            'ubs_id' => $this->ubs->id,
        ];

        $response = $this->actingAs($this->user)
            ->put(route('pacientes.update', $paciente), $dadosAtualizados);

        $response->assertRedirect(route('pacientes.show', $paciente));
        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'nome_completo' => 'Paciente Agora Sem CPF',
            'cpf' => null,
        ]);
    }

    /**
     * Testa cadastro com sucesso de paciente sem vincular UBS de referência (campo opcional).
     */
    public function test_permite_cadastrar_paciente_sem_ubs(): void
    {
        $dadosSemUbs = [
            'nome_completo' => 'Paciente Sem UBS de Origem',
            'cpf' => '',
            'data_nascimento' => '1998-07-10',
            'sexo' => 'F',
            'telefone_1' => '82992223344',
            'ubs_id' => '',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pacientes.store'), $dadosSemUbs);

        $response->assertRedirect();
        $this->assertDatabaseHas('pacientes', [
            'nome_completo' => 'Paciente Sem UBS de Origem',
            'ubs_id' => null,
        ]);
    }

    /**
     * Testa atualização de paciente desvinculando a UBS de referência.
     */
    public function test_permite_atualizar_paciente_removendo_ubs(): void
    {
        $paciente = Paciente::create([
            'nome_completo' => 'Paciente Com UBS Original',
            'cpf' => '52998224725',
            'data_nascimento' => '1985-04-12',
            'sexo' => 'M',
            'telefone_1' => '82993334455',
            'ubs_id' => $this->ubs->id,
        ]);

        $dadosAtualizados = [
            'nome_completo' => 'Paciente Agora Sem UBS',
            'cpf' => '529.982.247-25',
            'data_nascimento' => '1985-04-12',
            'sexo' => 'M',
            'telefone_1' => '82993334455',
            'ubs_id' => '',
        ];

        $response = $this->actingAs($this->user)
            ->put(route('pacientes.update', $paciente), $dadosAtualizados);

        $response->assertRedirect(route('pacientes.show', $paciente));
        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'nome_completo' => 'Paciente Agora Sem UBS',
            'ubs_id' => null,
        ]);
    }
}
