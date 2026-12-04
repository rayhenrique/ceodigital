<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaPruneAndExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Garante que operadores comuns não têm acesso à exportação nem ao expurgo.
     */
    public function test_operador_nao_pode_acessar_exportacao_ou_expurgo_de_auditoria(): void
    {
        $operador = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $this->actingAs($operador)
            ->get(route('auditorias.exportar'))
            ->assertForbidden();

        $this->actingAs($operador)
            ->post(route('auditorias.expurgar'), [
                'dias' => 180,
                'confirmacao' => 'EXPURGAR',
            ])
            ->assertForbidden();
    }

    /**
     * Testa que administrador consegue baixar o arquivo CSV com cabeçalhos e registros formatados.
     */
    public function test_administrador_pode_exportar_csv_de_auditoria(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        Auditoria::create([
            'user_id' => $admin->id,
            'acao' => 'CRIAR',
            'tabela_afetada' => 'pacientes',
            'registro_id' => 99,
            'dados_antigos' => null,
            'dados_novos' => ['nome' => 'Paciente Teste'],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('auditorias.exportar'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        
        // Verifica se o stream contém dados
        $content = $response->streamedContent();
        $this->assertStringContainsString('Tabela Afetada', $content);
        $this->assertStringContainsString('pacientes', $content);
        $this->assertStringContainsString('CRIAR', $content);
    }

    /**
     * Testa que o expurgo manual falha caso a palavra de confirmação não seja exatamente 'EXPURGAR'.
     */
    public function test_expurgo_manual_valida_palavra_de_confirmacao(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('auditorias.index'))
            ->post(route('auditorias.expurgar'), [
                'dias' => 180,
                'confirmacao' => 'qualquer-coisa',
            ]);

        $response->assertSessionHasErrors('confirmacao');
    }

    /**
     * Testa que o expurgo manual remove somente registros anteriores à quantidade de dias selecionada.
     */
    public function test_expurgo_manual_deleta_apenas_registros_anteriores_ao_prazo(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        // Registro muito antigo (200 dias atrás)
        $antigo = Auditoria::create([
            'user_id' => $admin->id,
            'acao' => 'CRIAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 1,
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDays(200),
        ]);

        // Registro recente (10 dias atrás)
        $recente = Auditoria::create([
            'user_id' => $admin->id,
            'acao' => 'ATUALIZAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 2,
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDays(10),
        ]);

        $response = $this->actingAs($admin)
            ->from(route('auditorias.index'))
            ->post(route('auditorias.expurgar'), [
                'dias' => 180,
                'confirmacao' => 'EXPURGAR',
            ]);

        $response->assertRedirect(route('auditorias.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('auditorias', ['id' => $antigo->id]);
        $this->assertDatabaseHas('auditorias', ['id' => $recente->id]);
    }

    /**
     * Testa o comando artisan audit:purge no terminal.
     */
    public function test_artisan_audit_purge_remove_registros_antigos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $antigo = Auditoria::create([
            'user_id' => $admin->id,
            'acao' => 'CRIAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 1,
            'created_at' => now()->subDays(100),
        ]);

        $recente = Auditoria::create([
            'user_id' => $admin->id,
            'acao' => 'CRIAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 2,
            'created_at' => now()->subDays(10),
        ]);

        $this->artisan('audit:purge', ['--days' => 90])
            ->expectsOutputToContain('registros de auditoria anteriores a')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('auditorias', ['id' => $antigo->id]);
        $this->assertDatabaseHas('auditorias', ['id' => $recente->id]);
    }

    /**
     * Testa o método prunable() do model Auditoria utilizado pelo comando model:prune do Laravel.
     */
    public function test_auditoria_model_prunable_query(): void
    {
        $diasConfig = config('audit.retention_days', 180);

        $antigo = Auditoria::create([
            'acao' => 'CRIAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 1,
            'created_at' => now()->subDays($diasConfig + 10),
        ]);

        $recente = Auditoria::create([
            'acao' => 'CRIAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 2,
            'created_at' => now()->subDays(10),
        ]);

        // Padrão: expurgo automático desativado, nenhum registro histórico é elegível
        $this->assertSame([], (new Auditoria())->prunable()->pluck('id')->toArray());

        config(['audit.auto_prune_enabled' => true]);
        $prunableIds = (new Auditoria())->prunable()->pluck('id')->toArray();

        $this->assertContains($antigo->id, $prunableIds);
        $this->assertNotContains($recente->id, $prunableIds);
    }

    /**
     * Garante que dados pessoais são mascarados nos novos registros de auditoria.
     */
    public function test_sanitizacao_mascara_dados_pessoais(): void
    {
        $dados = \App\Services\AuditoriaService::sanitizarDados([
            'cpf' => '12345678901',
            'cns' => '123456789012345',
            'telefone' => '11987654321',
            'password' => 'segredo-super',
            'remember_token' => 'tokenxyz',
            'nome' => 'Fulano',
        ]);

        $json = json_encode($dados);
        $this->assertStringNotContainsString('12345678901', $json);
        $this->assertStringNotContainsString('123456789012345', $json);
        $this->assertStringNotContainsString('987654321', $json);
        $this->assertStringNotContainsString('segredo-super', $json);
        $this->assertStringNotContainsString('tokenxyz', $json);
        $this->assertSame('Fulano', $dados['nome']);
    }

    /**
     * Registros existentes da auditoria são imutáveis.
     */
    public function test_registro_auditoria_e_imutavel(): void
    {
        $registro = Auditoria::create([
            'acao' => 'CRIAR',
            'tabela_afetada' => 'ubs',
            'registro_id' => 1,
            'created_at' => now(),
        ]);

        $registro->acao = 'EXCLUIR';
        $registro->save();

        $this->assertDatabaseHas('auditorias', ['id' => $registro->id, 'acao' => 'CRIAR']);
    }

    /**
     * Exportação mascara registros históricos sem alterá-los e fica registrada.
     */
    public function test_exportacao_mascara_historico_e_registra_evento(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $legado = Auditoria::create([
            'acao' => 'CRIAR',
            'tabela_afetada' => 'pacientes',
            'registro_id' => 1,
            'dados_novos' => ['cpf' => '12345678901', 'nome' => '=CMD()'],
            'created_at' => now(),
        ]);

        $resposta = $this->actingAs($admin)->get(route('auditorias.exportar'));
        $resposta->assertOk();
        $csv = $resposta->streamedContent();

        $this->assertStringNotContainsString('12345678901', $csv);
        $this->assertDatabaseHas('auditorias', ['acao' => 'auditorias.exportacao_csv']);
        $this->assertSame('12345678901', $legado->fresh()->dados_novos['cpf']);
    }

    /**
     * Operador não pode exportar nem expurgar.
     */
    public function test_operador_nao_exporta_nem_expurga(): void
    {
        $operador = User::factory()->create(['role' => 'operador']);

        $this->actingAs($operador)->get(route('auditorias.exportar'))->assertForbidden();
        $this->actingAs($operador)->post(route('auditorias.expurgar'), ['dias' => 90])->assertForbidden();
    }
}
