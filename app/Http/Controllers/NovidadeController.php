<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NovidadeController extends Controller
{
    /**
     * Exibe a página completa de histórico de versões e notas de atualização (Changelog).
     */
    public function index(): View
    {
        $versaoAtual = (string) config('changelog.versao_atual', '1.0.0');
        $releases = config('changelog.releases', []);

        return view('novidades.index', compact('versaoAtual', 'releases'));
    }

    /**
     * Registra que o usuário autenticado tomou ciência da versão mais recente,
     * impedindo a reabertura do modal no próximo login.
     */
    public function marcarLida(Request $request): JsonResponse
    {
        $versaoAtual = (string) config('changelog.versao_atual', '1.0.0');
        $versao = (string) $request->input('versao', $versaoAtual);

        $user = $request->user();
        if ($user) {
            $user->update([
                'ultima_versao_lida' => $versao,
            ]);
        }

        return response()->json([
            'success' => true,
            'versao' => $versao,
            'message' => 'Versão registrada com sucesso.',
        ]);
    }
}
