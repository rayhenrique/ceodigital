<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Dentista;
use App\Models\Especialidade;
use App\Models\Feriado;
use App\Models\Paciente;
use App\Models\Ubs;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Testa redirecionamento de usuário não autenticado para o login.
     */
    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('agenda.index'))->assertRedirect(route('login'));
    }

    /**
     * Testa que operador recebe HTTP 403 em exclusão de pacientes, gestão de UBSs e todas as configurações administrativas.
     */
    public function test_operador_recebe_403_em_exclusao_de_pacientes_gestao_de_ubs_e_configuracoes_administrativas(): void
    {
        $operador = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $outroUsuario = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $ubs = Ubs::create(['nome' => 'UBS Referência']);
        $especialidade = Especialidade::create(['nome' => 'Endodontia', 'status_ativo' => true]);
        $dentista = Dentista::create([
            'especialidade_id' => $especialidade->id,
            'nome_completo' => 'Dr. Clínico',
            'cro' => 'CRO-AL 4455',
            'status_ativo' => true,
        ]);
        $feriado = Feriado::create([
            'data' => '2026-12-25',
            'descricao' => 'Natal',
            'tipo' => 'nacional',
            'bloqueia_agendamento' => true,
        ]);
        $paciente = Paciente::create([
            'ubs_id' => $ubs->id,
            'nome_completo' => 'Paciente Protegido',
            'data_nascimento' => '1990-01-01',
            'sexo' => 'F',
            'telefone_1' => '82999990000',
        ]);
        $auditoria = Auditoria::first() ?? Auditoria::create([
            'user_id' => $operador->id,
            'acao' => 'teste',
            'tabela_afetada' => 'pacientes',
            'registro_id' => $paciente->id,
            'created_at' => now(),
        ]);

        $this->actingAs($operador);

        // 1. Exclusão de pacientes -> 403
        $this->delete(route('pacientes.destroy', $paciente))->assertForbidden();

        // 2. Gestão de UBSs (create, store, edit, update, destroy) -> 403
        $this->get(route('ubs.create'))->assertForbidden();
        $this->post(route('ubs.store'), ['nome' => 'Nova UBS'])->assertForbidden();
        $this->get(route('ubs.edit', $ubs))->assertForbidden();
        $this->put(route('ubs.update', $ubs), ['nome' => 'UBS Editada'])->assertForbidden();
        $this->delete(route('ubs.destroy', $ubs))->assertForbidden();

        // 3. Gestão de Especialidades -> 403
        $this->get(route('especialidades.create'))->assertForbidden();
        $this->post(route('especialidades.store'), ['nome' => 'Cirurgia'])->assertForbidden();
        $this->get(route('especialidades.edit', $especialidade))->assertForbidden();
        $this->put(route('especialidades.update', $especialidade), ['nome' => 'Endo 2'])->assertForbidden();
        $this->delete(route('especialidades.destroy', $especialidade))->assertForbidden();

        // 4. Gestão de Dentistas -> 403
        $this->get(route('dentistas.create'))->assertForbidden();
        $this->post(route('dentistas.store'), [
            'especialidade_id' => $especialidade->id,
            'nome_completo' => 'Novo Dentista',
            'cro' => 'CRO-999',
        ])->assertForbidden();
        $this->get(route('dentistas.edit', $dentista))->assertForbidden();
        $this->put(route('dentistas.update', $dentista), [
            'especialidade_id' => $especialidade->id,
            'nome_completo' => 'Editado',
            'cro' => 'CRO-AL 4455',
        ])->assertForbidden();
        $this->delete(route('dentistas.destroy', $dentista))->assertForbidden();

        // 5. Gestão de Feriados -> 403
        $this->get(route('feriados.create'))->assertForbidden();
        $this->post(route('feriados.store'), [
            'data' => '2026-12-31',
            'descricao' => 'Recesso',
            'tipo' => 'municipal',
        ])->assertForbidden();
        $this->get(route('feriados.edit', $feriado))->assertForbidden();
        $this->put(route('feriados.update', $feriado), [
            'data' => '2026-12-25',
            'descricao' => 'Natal Editado',
            'tipo' => 'nacional',
        ])->assertForbidden();
        $this->delete(route('feriados.destroy', $feriado))->assertForbidden();
        $this->post(route('feriados.importar-nacionais'), ['ano' => 2026])->assertForbidden();

        // 6. Gestão de Usuários e Redefinição Administrativa de Senha -> 403
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), [
            'name' => 'Teste',
            'email' => 'teste@exemplo.gov.br',
            'role' => 'operador',
            'password' => 'SenhaForte#123',
            'password_confirmation' => 'SenhaForte#123',
        ])->assertForbidden();
        $this->get(route('users.edit', $outroUsuario))->assertForbidden();
        $this->put(route('users.update', $outroUsuario), [
            'name' => 'Outro',
            'email' => $outroUsuario->email,
            'role' => 'admin',
        ])->assertForbidden();
        $this->delete(route('users.destroy', $outroUsuario))->assertForbidden();
        $this->post(route('users.reset-password', $outroUsuario), [
            'password' => 'NovaSenha#123',
            'password_confirmation' => 'NovaSenha#123',
        ])->assertForbidden();

        // 7. Auditoria -> 403
        $this->get(route('auditorias.index'))->assertForbidden();
        $this->get(route('auditorias.show', $auditoria))->assertForbidden();
        $this->get(route('auditorias.exportar'))->assertForbidden();
        $this->post(route('auditorias.expurgar'), ['dias' => 180, 'confirmacao' => 'EXPURGAR'])->assertForbidden();
    }

    /**
     * Testa que as operações de rotina do operador continuam funcionando e que botões administrativos ficam ocultos na UI.
     */
    public function test_operador_mantem_operacoes_de_rotina_e_interface_oculta_acoes_restritas(): void
    {
        $operador = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $ubs = Ubs::create(['nome' => 'UBS Operacional']);
        $especialidade = Especialidade::create(['nome' => 'Odontopediatria', 'status_ativo' => true]);
        $dentista = Dentista::create([
            'especialidade_id' => $especialidade->id,
            'nome_completo' => 'Dra. Pediatra',
            'cro' => 'CRO-AL 1122',
            'status_ativo' => true,
        ]);
        $paciente = Paciente::create([
            'ubs_id' => $ubs->id,
            'nome_completo' => 'Criança Atendimento',
            'data_nascimento' => '2018-06-10',
            'sexo' => 'F',
            'telefone_1' => '82988881111',
        ]);

        $this->actingAs($operador);

        // Rotina operacional liberada
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('agenda.index'))->assertOk();
        $this->get(route('agenda.mensal'))->assertOk();
        $this->get(route('agenda.create'))->assertOk();
        $this->get(route('demanda-reprimida.index'))->assertOk();
        $this->get(route('demanda-reprimida.create'))->assertOk();
        $this->get(route('relatorios.index'))->assertOk();
        $this->get(route('especialidades.index'))->assertOk();
        $this->get(route('dentistas.index'))->assertOk();
        $this->get(route('dentistas.show', $dentista))->assertOk();
        $this->get(route('feriados.index'))->assertOk();

        // Visualização de UBS permitida, mas sem botões de Nova/Editar/Excluir UBS
        $this->get(route('ubs.index'))
            ->assertOk()
            ->assertSee('UBS Operacional')
            ->assertDontSee('Nova UBS')
            ->assertDontSee('Editar UBS')
            ->assertDontSee('Excluir UBS');

        $this->get(route('ubs.show', $ubs))
            ->assertOk()
            ->assertSee('UBS Operacional')
            ->assertDontSee('Editar UBS')
            ->assertDontSee('Excluir UBS');

        // Gestão operacional de pacientes permitida (listar, ver, criar, editar), sem botão de Excluir
        $this->get(route('pacientes.index'))
            ->assertOk()
            ->assertDontSee('Excluir Paciente');

        $this->get(route('pacientes.show', $paciente))
            ->assertOk()
            ->assertDontSee('abrir-modal-exclusao');

        $this->get(route('pacientes.create'))->assertOk();
        $this->get(route('pacientes.edit', $paciente))->assertOk();
    }

    /**
     * Testa que o administrador possui acesso completo às áreas administrativas.
     */
    public function test_administrador_possui_acesso_a_rotas_administrativas(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->actingAs($admin);

        $this->get(route('users.index'))->assertOk();
        $this->get(route('auditorias.index'))->assertOk();
        $this->get(route('ubs.create'))->assertOk();
        $this->get(route('dentistas.create'))->assertOk();
        $this->get(route('especialidades.create'))->assertOk();
        $this->get(route('feriados.create'))->assertOk();
    }

    /**
     * Garante que um usuário desativado perde imediatamente o acesso mesmo quando já possui sessão autenticada aberta.
     */
    public function test_usuario_desativado_perde_acesso_imediatamente_mesmo_com_sessao_existente(): void
    {
        $operador = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        // Sessão ativa funciona inicialmente
        $this->actingAs($operador)->get(route('dashboard'))->assertOk();

        // Conta é desativada no banco enquanto a sessão continua aberta
        User::whereKey($operador->id)->update(['status_ativo' => false]);

        // Requisição JSON retorna 403 e encerra sessão
        $this->actingAs($operador)
            ->getJson(route('pacientes.index', ['busca' => 'Ana']))
            ->assertForbidden();

        // Requisição web invalida a sessão imediatamente e redireciona para o login
        $this->actingAs($operador)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * Garante que a recuperação de senha não envia token nem permite redefinição para contas desativadas,
     * sem vazar existência/status do e-mail.
     */
    public function test_recuperacao_de_senha_bloqueia_contas_desativadas_sem_enumeracao(): void
    {
        Notification::fake();

        $inativo = User::factory()->create([
            'email' => 'inativo@exemplo.gov.br',
            'password' => Hash::make('SenhaAntiga#123'),
            'role' => 'operador',
            'status_ativo' => false,
        ]);

        // Solicitação de link para conta inativa responde de forma uniforme, mas NÃO envia e-mail
        $this->post(route('password.email'), ['email' => $inativo->email])
            ->assertSessionHas('status');
        Notification::assertNothingSent();

        // Mesmo que um token tenha sido emitido antes da desativação, a redefinição é negada após desativar
        $ativoDepoisDesativado = User::factory()->create([
            'email' => 'suspenso@exemplo.gov.br',
            'password' => Hash::make('SenhaOriginal#123'),
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $tokenPreExistente = Password::broker()->createToken($ativoDepoisDesativado);
        $ativoDepoisDesativado->update(['status_ativo' => false]);

        $this->post(route('password.store'), [
            'token' => $tokenPreExistente,
            'email' => $ativoDepoisDesativado->email,
            'password' => 'NovaSenhaInvalida#999',
            'password_confirmation' => 'NovaSenhaInvalida#999',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('SenhaOriginal#123', $ativoDepoisDesativado->fresh()->password));
    }

    /**
     * Garante que o último administrador ativo está protegido contra exclusão, auto-exclusão, desativação ou rebaixamento (403).
     */
    public function test_ultimo_administrador_ativo_protegido_contra_exclusao_desativacao_ou_rebaixamento(): void
    {
        $unicoAdminAtivo = User::factory()->create([
            'name' => 'Admin Principal',
            'email' => 'admin.unico@exemplo.gov.br',
            'password' => Hash::make('SenhaAdmin#2026'),
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        // Mesmo existindo outro admin INATIVO, $unicoAdminAtivo continua sendo o último admin ativo
        $adminInativo = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => false,
        ]);

        $this->actingAs($unicoAdminAtivo);

        // 1. Tentativa de desativar o último admin ativo -> 403
        $this->put(route('users.update', $unicoAdminAtivo), [
            'name' => $unicoAdminAtivo->name,
            'email' => $unicoAdminAtivo->email,
            'role' => 'admin',
            // sem status_ativo (boolean false)
        ])->assertForbidden();

        // 2. Tentativa de rebaixar o último admin ativo para operador -> 403
        $this->put(route('users.update', $unicoAdminAtivo), [
            'name' => $unicoAdminAtivo->name,
            'email' => $unicoAdminAtivo->email,
            'role' => 'operador',
            'status_ativo' => '1',
        ])->assertForbidden();

        // 3. Tentativa de excluir via users.destroy -> 403
        $this->delete(route('users.destroy', $unicoAdminAtivo))->assertForbidden();

        // 4. Tentativa de excluir a própria conta via profile.destroy -> 403
        $this->delete(route('profile.destroy'), ['password' => 'SenhaAdmin#2026'])
            ->assertForbidden();

        $unicoAdminAtivo->refresh();
        $this->assertTrue($unicoAdminAtivo->isAdmin());
        $this->assertTrue($unicoAdminAtivo->status_ativo);
        $this->assertFalse($adminInativo->fresh()->status_ativo);

        // 5. Quando um segundo admin ativo é habilitado, passa a ser permitido remover/desativar um deles
        $segundoAdminAtivo = User::factory()->create([
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->actingAs($segundoAdminAtivo)
            ->delete(route('users.destroy', $unicoAdminAtivo))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $unicoAdminAtivo->id]);
    }
}
