<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\Ubs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PacienteImportCommandTest extends TestCase
{
    use RefreshDatabase;

    protected string $tempJsonPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempJsonPath = storage_path('framework/testing/test_pacientes.json');
    }

    protected function tearDown(): void
    {
        if (File::exists($this->tempJsonPath)) {
            File::delete($this->tempJsonPath);
        }
        parent::tearDown();
    }

    /**
     * Testa o comando de importação em massa com casos de CPF, CNS, telefones e UBS.
     */
    public function test_comando_pacientes_importar_ubs_persiste_dados_corretamente(): void
    {
        $dadosTeste = [
            [
                'ubs_nome' => 'UBS 01 - Centro de Saúde Manuel A. de Santana',
                'nome_completo' => 'Maria de Teste Silva',
                'cpf' => '12345678901',
                'cns' => null,
                'data_nascimento' => '1990-05-15',
                'sexo' => 'F',
                'endereco' => 'Rua Principal, 10, Centro',
                'telefone_1' => '(82) 98888-1111',
                'telefone_2' => '(82) 98888-2222',
            ],
            [
                'ubs_nome' => 'UBS 02 - Centro de Saúde Teotônio Vilela',
                'nome_completo' => 'José de Teste Santos',
                'cpf' => null,
                'cns' => '700000000000015',
                'data_nascimento' => '1985-10-20',
                'sexo' => 'M',
                'endereco' => 'Avenida Brasil, 200',
                'telefone_1' => '(82) 99999-3333',
                'telefone_2' => null,
            ],
            [
                'ubs_nome' => 'UBS 01 - Centro de Saúde Manuel A. de Santana',
                'nome_completo' => 'Maria de Teste Silva Atualizada',
                'cpf' => '123.456.789-01', // mesmo CPF para testar deduplicação/atualização
                'cns' => null,
                'data_nascimento' => '1990-05-15',
                'sexo' => 'F',
                'endereco' => 'Rua Nova, 50',
                'telefone_1' => '(82) 97777-4444',
                'telefone_2' => null,
            ],
            [
                'ubs_nome' => 'USF 03 - Maria Lopes de Lima (Maria Cassimiro)',
                'nome_completo' => 'Cidadão Sem Documento',
                'cpf' => null,
                'cns' => null,
                'data_nascimento' => '2000-01-01',
                'sexo' => 'Outro',
                'endereco' => 'Zona Rural, S/N',
                'telefone_1' => 'Não informado',
                'telefone_2' => null,
            ],
        ];

        File::ensureDirectoryExists(dirname($this->tempJsonPath));
        File::put($this->tempJsonPath, json_encode($dadosTeste, JSON_THROW_ON_ERROR));

        $this->artisan('pacientes:importar-ubs', ['--file' => $this->tempJsonPath])
            ->assertSuccessful()
            ->expectsOutputToContain('Migração realizada com sucesso!');

        // 1. Verifica UBSs criadas
        $this->assertDatabaseHas('ubs', ['nome' => 'UBS 01 - Centro de Saúde Manuel A. de Santana']);
        $this->assertDatabaseHas('ubs', ['nome' => 'UBS 02 - Centro de Saúde Teotônio Vilela']);
        $this->assertDatabaseHas('ubs', ['nome' => 'USF 03 - Maria Lopes de Lima (Maria Cassimiro)']);

        // 2. Verifica deduplicação de CPF (deve ter atualizado o registro para a nova rua)
        $pacienteCpf = Paciente::where('cpf', '12345678901')->first();
        $this->assertNotNull($pacienteCpf);
        $this->assertSame('MARIA DE TESTE SILVA ATUALIZADA', $pacienteCpf->nome_completo);
        $this->assertSame('Rua Nova, 50', $pacienteCpf->endereco);
        $this->assertSame('(82) 97777-4444', $pacienteCpf->telefone_1);

        // 3. Verifica paciente com Cartão SUS (CNS)
        $pacienteCns = Paciente::where('cns', '700000000000015')->first();
        $this->assertNotNull($pacienteCns);
        $this->assertNull($pacienteCns->cpf);
        $this->assertSame('JOSÉ DE TESTE SANTOS', $pacienteCns->nome_completo);

        // 4. Verifica paciente sem documento
        $pacienteSemDoc = Paciente::where('nome_completo', 'CIDADÃO SEM DOCUMENTO')->first();
        $this->assertNotNull($pacienteSemDoc);
        $this->assertNull($pacienteSemDoc->cpf);
        $this->assertNull($pacienteSemDoc->cns);
        $this->assertSame('Não informado', $pacienteSemDoc->telefone_1);
    }

    /**
     * Testa comando falhando amigavelmente se o arquivo não existir.
     */
    public function test_comando_falha_se_arquivo_nao_existir(): void
    {
        $this->artisan('pacientes:importar-ubs', ['--file' => 'caminho_inexistente.json'])
            ->assertFailed()
            ->expectsOutputToContain('Arquivo de dados não encontrado em: caminho_inexistente.json');
    }
}
