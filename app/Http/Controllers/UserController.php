<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\UserFormRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Listagem de operadores e administradores do sistema (Exclusivo Admin).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $busca = $request->input('busca');
        $role = $request->input('role');

        $users = User::query()
            ->when($busca, function ($q) use ($busca) {
                $q->where(function ($sub) use ($busca) {
                    $sub->where('name', 'like', "%{$busca}%")
                        ->orWhere('email', 'like', "%{$busca}%");
                });
            })
            ->when($role, fn ($q) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'busca', 'role'));
    }

    /**
     * Formulário de cadastro de novo usuário.
     */
    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create');
    }

    /**
     * Cadastra novo operador ou administrador.
     */
    public function store(UserFormRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $dados = $request->validated();
        $dados['password'] = Hash::make($dados['password']);
        $dados['status_ativo'] = $request->boolean('status_ativo', true);

        User::create($dados);

        return redirect()
            ->route('users.index')
            ->with('success', 'Usuário cadastrado com sucesso.');
    }

    /**
     * Formulário de edição de usuário e redefinição de perfil/senha.
     */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    /**
     * Atualiza dados de acesso, perfil ou senha, protegendo o último administrador ativo.
     */
    public function update(UserFormRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        DB::transaction(function () use ($request, $user): void {
            /** @var User $alvo */
            $alvo = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $dados = $request->safe()->except('password');
            $novoStatusAtivo = $request->boolean('status_ativo');
            $novoRole = (string) $dados['role'];

            $perdeAdminAtivo = $alvo->isAdmin()
                && $alvo->status_ativo
                && ($novoRole !== 'admin' || ! $novoStatusAtivo);

            if ($perdeAdminAtivo) {
                $outrosAdminsAtivos = User::where('role', 'admin')
                    ->where('status_ativo', true)
                    ->where('id', '!=', $alvo->id)
                    ->lockForUpdate()
                    ->count();

                if ($outrosAdminsAtivos === 0) {
                    abort(403, 'Operação proibida: não é permitido desativar ou remover o perfil administrativo do último administrador ativo do sistema.');
                }
            }

            $dados['status_ativo'] = $novoStatusAtivo;

            $revogarSessoes = ! $novoStatusAtivo;

            if ($request->filled('password')) {
                $dados['password'] = Hash::make((string) $request->input('password'));
                $revogarSessoes = true;
            }

            $alvo->fill($dados);

            if ($revogarSessoes) {
                $alvo->setRememberToken(Str::random(60));
            }

            $alvo->save();

            if ($revogarSessoes && $alvo->id !== Auth::id() && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $alvo->id)->delete();
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Usuário atualizado com sucesso.');
    }

    /**
     * Redefine a senha de um usuário pelo Administrador e revoga sessões anteriores do alvo.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $this->authorize('resetPassword', $user);

        DB::transaction(function () use ($request, $user): void {
            $user->forceFill([
                'password' => Hash::make((string) $request->validated('password')),
                'remember_token' => Str::random(60),
            ])->save();

            if ($user->id !== Auth::id() && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            // Registro explícito da redefinição administrativa (sem a senha)
            \App\Services\AuditoriaService::registrarEvento(
                'users.senha_redefinida_admin',
                'users',
                (int) $user->id,
                null,
                ['alvo_user_id' => $user->id]
            );
        });

        return redirect()
            ->route('users.index')
            ->with('success', "A senha do usuário {$user->name} foi redefinida com sucesso!");
    }

    /**
     * Remove um usuário do sistema, impedindo auto-exclusão, exclusão do último admin ativo e quebra de histórico.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->agendamentos()->exists()) {
            return redirect()
                ->route('users.index')
                ->with('error', "Não é possível excluir o usuário '{$user->name}' pois existem agendamentos registrados por ele. Desative a conta em vez de excluí-la.");
        }

        DB::transaction(function () use ($user): void {
            /** @var User $alvo */
            $alvo = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($alvo->isAdmin() && $alvo->status_ativo) {
                $outrosAdminsAtivos = User::where('role', 'admin')
                    ->where('status_ativo', true)
                    ->where('id', '!=', $alvo->id)
                    ->lockForUpdate()
                    ->count();

                if ($outrosAdminsAtivos === 0) {
                    abort(403, 'Operação proibida: não é permitido excluir o último administrador ativo do sistema.');
                }
            }

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $alvo->id)->delete();
            }

            $alvo->delete();
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Usuário removido com sucesso.');
    }
}
