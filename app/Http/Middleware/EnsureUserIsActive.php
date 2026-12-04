<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Garante que usuários desativados percam imediatamente o acesso mesmo com sessão previamente aberta.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Não autenticado.');
        }

        $ativoNoBanco = User::whereKey($user->id)->value('status_ativo');

        if (! $ativoNoBanco) {
            $userId = $user->id;

            Auth::guard('web')->logout();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'Acesso bloqueado. Sua conta de usuário está desativada.');
            }

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Sua conta de usuário foi desativada. Entre em contato com o administrador.']);
        }

        return $next($request);
    }
}
