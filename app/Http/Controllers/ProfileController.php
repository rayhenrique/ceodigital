<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Exibe o formulário de edição do próprio perfil.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Atualiza nome e e-mail do próprio perfil.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Exclui a própria conta do usuário, protegendo o último administrador ativo e vínculos clínicos.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->agendamentos()->exists()) {
            return Redirect::route('profile.edit')
                ->with('error', 'Sua conta possui histórico de agendamentos vinculados e não pode ser excluída.');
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
                    abort(403, 'Operação proibida: o último administrador ativo do sistema não pode excluir a própria conta.');
                }
            }

            Auth::logout();
            $alvo->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
