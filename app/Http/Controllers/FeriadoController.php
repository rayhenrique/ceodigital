<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FeriadoFormRequest;
use App\Models\Feriado;
use Database\Seeders\FeriadoSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeriadoController extends Controller
{
    /**
     * Listagem paginada e filtrável de feriados e recessos cadastrados.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Feriado::class);

        $ano = $request->filled('ano') ? (int) $request->input('ano') : (int) date('Y');
        $busca = $request->input('busca');
        $tipo = $request->input('tipo');

        $feriados = Feriado::query()
            ->when($ano, function ($query, $ano) {
                $query->whereBetween('data', [sprintf('%04d-01-01', $ano), sprintf('%04d-12-31', $ano)]);
            })
            ->when($tipo, function ($query, $tipo) {
                $query->where('tipo', $tipo);
            })
            ->when($busca, function ($query, $busca) {
                $query->where('descricao', 'like', "%{$busca}%");
            })
            ->orderBy('data', 'asc')
            ->paginate(15)
            ->withQueryString();

        // Anos disponíveis para o filtro rápido (compatível com MySQL e SQLite)
        $anosDisponiveis = Feriado::query()
            ->orderBy('data', 'desc')
            ->get()
            ->map(fn (Feriado $f): int => (int) $f->data->year)
            ->unique()
            ->values()
            ->toArray();

        if (! in_array($ano, $anosDisponiveis, true)) {
            $anosDisponiveis[] = $ano;
            rsort($anosDisponiveis);
        }

        return view('feriados.index', compact('feriados', 'ano', 'busca', 'tipo', 'anosDisponiveis'));
    }

    /**
     * Formulário de cadastro de novo feriado/recesso.
     */
    public function create(): View
    {
        $this->authorize('create', Feriado::class);

        return view('feriados.create');
    }

    /**
     * Salva o novo feriado/recesso no banco de dados.
     */
    public function store(FeriadoFormRequest $request): RedirectResponse
    {
        $this->authorize('create', Feriado::class);

        $feriado = Feriado::create($request->validated());

        return redirect()
            ->route('feriados.index', ['ano' => $feriado->data->year])
            ->with('success', "Feriado/Recesso '{$feriado->descricao}' cadastrado com sucesso.");
    }

    /**
     * Formulário de edição de feriado/recesso.
     */
    public function edit(Feriado $feriado): View
    {
        $this->authorize('update', $feriado);

        return view('feriados.edit', compact('feriado'));
    }

    /**
     * Atualiza os dados do feriado/recesso.
     */
    public function update(FeriadoFormRequest $request, Feriado $feriado): RedirectResponse
    {
        $this->authorize('update', $feriado);

        $feriado->update($request->validated());

        return redirect()
            ->route('feriados.index', ['ano' => $feriado->data->year])
            ->with('success', "Feriado '{$feriado->descricao}' atualizado com sucesso.");
    }

    /**
     * Exclui um feriado/recesso do sistema.
     */
    public function destroy(Feriado $feriado): RedirectResponse
    {
        $this->authorize('delete', $feriado);

        $descricao = $feriado->descricao;
        $ano = $feriado->data->year;
        $feriado->delete();

        return redirect()
            ->route('feriados.index', ['ano' => $ano])
            ->with('success', "Feriado '{$descricao}' removido com sucesso.");
    }

    /**
     * Importa rapidamente os feriados nacionais e pontos facultativos para o ano selecionado.
     */
    public function importarNacionais(Request $request): RedirectResponse
    {
        $this->authorize('create', Feriado::class);

        $ano = $request->filled('ano') ? (int) $request->input('ano') : (int) date('Y');

        $total = FeriadoSeeder::gerarFeriadosNacionaisParaAno($ano);

        return redirect()
            ->route('feriados.index', ['ano' => $ano])
            ->with('success', "Feriados nacionais e pontos facultativos do ano {$ano} sincronizados com sucesso ({$total} processados).");
    }
}
