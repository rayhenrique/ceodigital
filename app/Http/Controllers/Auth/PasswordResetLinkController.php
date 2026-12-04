<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Exibe o formulário de solicitação de link de recuperação de senha.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Processa a solicitação de recuperação sem permitir enumeração de e-mails
     * e impedindo o envio de links para contas desativadas.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = mb_strtolower(trim((string) $dados['email']), 'UTF-8');
        $usuarioAtivo = User::where('email', $email)
            ->where('status_ativo', true)
            ->first();

        if ($usuarioAtivo !== null) {
            $status = Password::sendResetLink(['email' => $usuarioAtivo->email]);

            if ($status === Password::RESET_THROTTLED) {
                throw ValidationException::withMessages([
                    'email' => [__($status)],
                ]);
            }
        }

        // Resposta uniforme para evitar enumeração de contas existentes ou inativas
        return back()->with('status', __(Password::RESET_LINK_SENT));
    }
}
