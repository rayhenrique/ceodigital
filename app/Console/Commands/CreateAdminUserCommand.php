<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminUserCommand extends Command
{
    /**
     * Assinatura do comando no terminal (sem opção de senha via CLI para evitar exposição no histórico do shell).
     *
     * @var string
     */
    protected $signature = 'admin:create
                            {--name= : Nome completo do administrador}
                            {--email= : Endereço de e-mail do administrador}';

    /**
     * Descrição explicativa do comando.
     *
     * @var string
     */
    protected $description = 'Provisiona uma nova conta de administrador de forma interativa com senha oculta, sem alterar contas existentes';

    /**
     * Executa o provisionamento seguro de administrador.
     */
    public function handle(): int
    {
        $nome = trim((string) ($this->option('name') ?? $this->ask('Nome completo do administrador')));
        $email = mb_strtolower(trim((string) ($this->option('email') ?? $this->ask('E-mail do administrador'))), 'UTF-8');

        $validadorDados = Validator::make(
            ['name' => $nome, 'email' => $email],
            [
                'name' => ['required', 'string', 'min:3', 'max:191'],
                'email' => ['required', 'string', 'email', 'max:191'],
            ],
            [
                'name.required' => 'O nome do administrador é obrigatório.',
                'name.min' => 'O nome deve possuir pelo menos 3 caracteres.',
                'email.required' => 'O e-mail do administrador é obrigatório.',
                'email.email' => 'Informe um endereço de e-mail válido.',
            ]
        );

        if ($validadorDados->fails()) {
            foreach ($validadorDados->errors()->all() as $erro) {
                $this->error($erro);
            }

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("Já existe um usuário cadastrado com o e-mail '{$email}'. Nenhuma conta existente foi alterada ou redefinida.");

            return self::FAILURE;
        }

        $senha = (string) ($this->secret('Senha do administrador (mínimo de 8 caracteres)') ?? '');
        $confirmacaoSenha = (string) ($this->secret('Confirme a senha do administrador') ?? '');

        $validadorSenha = Validator::make(
            [
                'password' => $senha,
                'password_confirmation' => $confirmacaoSenha,
            ],
            [
                'password' => ['required', 'string', Password::min(8), 'confirmed'],
            ],
            [
                'password.required' => 'A senha é obrigatória.',
                'password.min' => 'A senha deve conter no mínimo 8 caracteres.',
                'password.confirmed' => 'A confirmação de senha não confere.',
            ]
        );

        if ($validadorSenha->fails()) {
            foreach ($validadorSenha->errors()->all() as $erro) {
                $this->error($erro);
            }

            return self::FAILURE;
        }

        $criado = DB::transaction(function () use ($nome, $email, $senha): ?User {
            if (User::where('email', $email)->lockForUpdate()->exists()) {
                return null;
            }

            $usuario = new User([
                'name' => $nome,
                'email' => $email,
                'password' => Hash::make($senha),
                'role' => 'admin',
                'status_ativo' => true,
            ]);
            $usuario->email_verified_at = now();
            $usuario->save();

            return $usuario;
        });

        if ($criado === null) {
            $this->error("Já existe um usuário cadastrado com o e-mail '{$email}'. Nenhuma conta existente foi alterada ou redefinida.");

            return self::FAILURE;
        }

        $this->info("Administrador '{$criado->name}' ({$criado->email}) provisionado com sucesso.");

        return self::SUCCESS;
    }
}
