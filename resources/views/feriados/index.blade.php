<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    Feriados & Recessos da Agenda
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Gestão de dias sem expediente para apuração precisa da taxa de ocupação real da agenda
                </p>
            </div>
            @if(Auth::user()->isAdmin())
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('feriados.importar-nacionais') }}" onsubmit="return confirm('Deseja importar/sincronizar os feriados nacionais e pontos facultativos para o ano {{ $ano }}?')">
                        @csrf
                        <input type="hidden" name="ano" value="{{ $ano }}">
                        <button type="submit" class="inline-flex items-center px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-lg font-semibold text-xs uppercase tracking-wider transition shadow-xs">
                            <svg class="w-4 h-4 me-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Sincronizar Nacionais ({{ $ano }})
                        </button>
                    </form>

                    <a href="{{ route('feriados.create') }}" class="inline-flex items-center px-4 py-2 bg-teal-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-teal-700 transition shadow-xs">
                        <svg class="w-4 h-4 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Novo Feriado / Recesso
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Card Informativo de Impacto na Ocupação -->
            <div class="bg-gradient-to-r from-purple-50 to-indigo-50 border border-purple-200 p-4 rounded-xl flex items-start gap-3 shadow-xs">
                <div class="p-2 bg-purple-100 text-purple-700 rounded-lg shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="text-xs sm:text-sm text-purple-900 leading-relaxed">
                    <strong>Como os feriados otimizam sua agenda:</strong> Ao marcar um dia como feriado com bloqueio, a capacidade de vagas daquele dia é deduzida do total do mês. Com isso, o cálculo da <strong>Taxa de Ocupação Mensal</strong> não é penalizado por dias em que a unidade esteve fechada, retratando com fidelidade a produtividade dos dias efetivamente trabalhados.
                </div>
            </div>

            <!-- Filtros de Busca e Ano -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                <form method="GET" action="{{ route('feriados.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <!-- Ano -->
                    <div class="sm:col-span-3">
                        <label for="ano" class="block text-xs font-semibold text-slate-500 mb-1">Ano Referência</label>
                        <select name="ano" id="ano" class="w-full py-2 px-3 border border-slate-300 rounded-lg text-sm focus:ring-teal-500 focus:border-teal-500">
                            @foreach($anosDisponiveis as $opcaoAno)
                                <option value="{{ $opcaoAno }}" {{ (int) $ano === (int) $opcaoAno ? 'selected' : '' }}>
                                    Ano {{ $opcaoAno }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Tipo -->
                    <div class="sm:col-span-3">
                        <label for="tipo" class="block text-xs font-semibold text-slate-500 mb-1">Tipo de Feriado</label>
                        <select name="tipo" id="tipo" class="w-full py-2 px-3 border border-slate-300 rounded-lg text-sm focus:ring-teal-500 focus:border-teal-500">
                            <option value="">Todos os tipos</option>
                            <option value="nacional" {{ $tipo === 'nacional' ? 'selected' : '' }}>Nacional</option>
                            <option value="estadual" {{ $tipo === 'estadual' ? 'selected' : '' }}>Estadual</option>
                            <option value="municipal" {{ $tipo === 'municipal' ? 'selected' : '' }}>Municipal</option>
                            <option value="ponto_facultativo" {{ $tipo === 'ponto_facultativo' ? 'selected' : '' }}>Ponto Facultativo</option>
                        </select>
                    </div>

                    <!-- Busca Textual -->
                    <div class="sm:col-span-4">
                        <label for="busca" class="block text-xs font-semibold text-slate-500 mb-1">Pesquisar por Descrição</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <input type="text" name="busca" id="busca" value="{{ $busca ?? '' }}" placeholder="Ex: Tiradentes, Padroeira..." class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-teal-500 focus:border-teal-500">
                        </div>
                    </div>

                    <!-- Botões -->
                    <div class="sm:col-span-2 flex items-end gap-2">
                        <button type="submit" class="flex-1 py-2 bg-slate-800 text-white text-sm font-semibold rounded-lg hover:bg-slate-900 transition">
                            Filtrar
                        </button>
                        @if($busca || $tipo || $ano != date('Y'))
                            <a href="{{ route('feriados.index') }}" class="px-3 py-2 bg-slate-100 text-slate-600 text-sm font-semibold rounded-lg hover:bg-slate-200 transition text-center" title="Limpar filtros">
                                Limpar
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabela de Feriados -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 min-w-[650px]">
                        <thead class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5">Data / Dia</th>
                                <th class="px-4 py-3.5">Descrição</th>
                                <th class="px-4 py-3.5 text-center">Tipo</th>
                                <th class="px-4 py-3.5 text-center">Efeito na Agenda</th>
                                @if(Auth::user()->isAdmin())
                                    <th class="px-4 py-3.5 text-right">Ações</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($feriados as $feriado)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-4 py-3.5 font-bold text-slate-900 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-700 text-xs font-mono font-bold">
                                                {{ $feriado->data->format('d') }}
                                            </span>
                                            <div>
                                                <div>{{ $feriado->data->format('d/m/Y') }}</div>
                                                <div class="text-[11px] font-normal text-slate-500 capitalize">
                                                    {{ $feriado->data->translatedFormat('l') }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-800 font-medium">
                                        {{ $feriado->descricao }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold border {{ $feriado->cor_tipo }}">
                                            {{ $feriado->tipo_formatado }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        @if($feriado->bloqueia_agendamento)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                Bloqueia Vagas (Capacidade Zerada)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                Informativo (Mantém Grade)
                                            </span>
                                        @endif
                                    </td>
                                    @if(Auth::user()->isAdmin())
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('feriados.edit', $feriado) }}" class="p-1 text-slate-400 hover:text-teal-600 transition" title="Editar Feriado">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                </a>

                                                <form action="{{ route('feriados.destroy', $feriado) }}" method="POST" class="inline" onsubmit="return confirm('Deseja realmente remover o feriado \'{{ addslashes($feriado->descricao) }}\'?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1 text-slate-400 hover:text-rose-600 transition" title="Excluir Feriado">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-slate-400">
                                        <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <p class="font-medium text-slate-600">Nenhum feriado cadastrado para os filtros informados.</p>
                                        @if(Auth::user()->isAdmin())
                                            <p class="text-xs text-slate-400 mt-1">Você pode sincronizar os feriados nacionais automaticamente ou cadastrar um novo manualmente.</p>
                                            <div class="mt-4 flex items-center justify-center gap-3">
                                                <form method="POST" action="{{ route('feriados.importar-nacionais') }}">
                                                    @csrf
                                                    <input type="hidden" name="ano" value="{{ $ano }}">
                                                    <button type="submit" class="px-4 py-2 bg-slate-800 text-white rounded-lg text-xs font-semibold hover:bg-slate-900 transition">
                                                        Sincronizar Feriados de {{ $ano }}
                                                    </button>
                                                </form>
                                                <a href="{{ route('feriados.create') }}" class="px-4 py-2 bg-teal-600 text-white rounded-lg text-xs font-semibold hover:bg-teal-700 transition">
                                                    Cadastrar Manualmente
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($feriados->hasPages())
                    <div class="p-4 border-t border-slate-200">
                        {{ $feriados->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
