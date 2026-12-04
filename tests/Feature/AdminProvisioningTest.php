<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Testa o provisionamento interativo completo de um novo administrador com senha oculta.
     */
    public function test_comando_admin_create_provisiona_novo_administrador_com_sucesso(): void
    {
        $senhaForte = 'S3nhaForte#2026!';

        $this->artisan('admin:create')
            ->expectsQuestion('Nome completo do administrador', 'Gestor Municipal CEO')
            ->expectsQuestion('E-mail do administrador', 'GESTOR.CEO@EXEMPLO.GOV.BR')
            ->expectsQuestion('Senha do administrador (mínimo de 8 caracteres)', $senhaForte)
            ->expectsQuestion('Confirme a senha do administrador', $senhaForte)
            ->expectsOutputToContain("Administrador 'Gestor Municipal CEO' (gestor.ceo@exemplo.gov.br) provisionado com sucesso.")
            ->assertSuccessful();

        $admin = User::where('email', 'gestor.ceo@exemplo.gov.br')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Gestor Municipal CEO', $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->status_ativo);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertNotSame($senhaForte, $admin->password);
        $this->assertTrue(Hash::check($senhaForte, $admin->password));
    }

    /**
     * Garante que uma conta administrativa já existente NÃO tem sua senha, nome ou status redefinidos.
     */
    public function test_comando_admin_create_preserva_conta_administrativa_existente_sem_redefinir_senha(): void
    {
        $senhaOriginal = 'SenhaOriginalSegura!99';

        $contaExistente = User::factory()->create([
            'name' => 'Coordenadora Original',
            'email' => 'coord@exemplo.gov.br',
            'password' => Hash::make($senhaOriginal),
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->artisan('admin:create', [
            '--name' => 'Tentativa Sobrescrita',
            '--email' => 'COORD@EXEMPLO.GOV.BR',
        ])
            ->expectsOutputToContain("Já existe um usuário cadastrado com o e-mail 'coord@exemplo.gov.br'.")
            ->assertFailed();

        $contaExistente->refresh();

        $this->assertSame('Coordenadora Original', $contaExistente->name);
        $this->assertSame('admin', $contaExistente->role);
        $this->assertTrue($contaExistente->status_ativo);
        $this->assertTrue(Hash::check($senhaOriginal, $contaExistente->password));
        $this->assertSame(1, User::count());
    }

    /**
     * Garante que uma conta de operador existente NÃO é promovida nem tem senha alterada pelo comando.
     */
    public function test_comando_admin_create_preserva_conta_operador_existente_sem_elevar_privilegio(): void
    {
        $senhaOperador = 'OperadorSeguro#2026';

        $operador = User::factory()->create([
            'name' => 'Operador Recepção',
            'email' => 'recepcao@exemplo.gov.br',
            'password' => Hash::make($senhaOperador),
            'role' => 'operador',
            'status_ativo' => true,
        ]);

        $this->artisan('admin:create', [
            '--name' => 'Novo Nome',
            '--email' => 'recepcao@exemplo.gov.br',
        ])
            ->expectsOutputToContain("Já existe um usuário cadastrado com o e-mail 'recepcao@exemplo.gov.br'.")
            ->assertFailed();

        $operador->refresh();

        $this->assertSame('Operador Recepção', $operador->name);
        $this->assertSame('operador', $operador->role);
        $this->assertTrue(Hash::check($senhaOperador, $operador->password));
    }

    /**
     * Testa rejeição de senha curta sem persistir registros.
     */
    public function test_comando_admin_create_rejeita_senha_curta(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Admin Validação',
            '--email' => 'validacao@exemplo.gov.br',
        ])
            ->expectsQuestion('Senha do administrador (mínimo de 8 caracteres)', 'curta')
            ->expectsQuestion('Confirme a senha do administrador', 'curta')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'validacao@exemplo.gov.br']);
    }

    /**
     * Testa rejeição de confirmação de senha divergente sem persistir registros.
     */
    public function test_comando_admin_create_rejeita_confirmacao_de_senha_divergente(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Admin Validação',
            '--email' => 'validacao@exemplo.gov.br',
        ])
            ->expectsQuestion('Senha do administrador (mínimo de 8 caracteres)', 'SenhaValida#123')
            ->expectsQuestion('Confirme a senha do administrador', 'OutraSenha#456')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'validacao@exemplo.gov.br']);
    }

    /**
     * Garante que DatabaseSeeder e AdminUserSeeder não criam administradores com senhas previsíveis
     * nem alteram contas já existentes.
     */
    public function test_database_seeder_e_admin_user_seeder_nao_criam_usuarios_nem_alteram_contas_existentes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::count());

        $senhaExistente = 'ContaPreservada#2026!';
        $admin = User::factory()->create([
            'name' => 'Admin Existente',
            'email' => 'admin@exemplo.gov.br',
            'password' => Hash::make($senhaExistente),
            'role' => 'admin',
            'status_ativo' => true,
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $admin->refresh();
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check($senhaExistente, $admin->password));
    }

    /**
     * Garante que DummyDataSeeder é bloqueado em ambiente de produção mesmo com --force.
     */
    public function test_dummy_data_seeder_bloqueado_em_producao(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);

        $this->artisan('db:seed', [
            '--class' => DummyDataSeeder::class,
            '--force' => true,
        ]);
    }
}
