<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    Editar Feriado ou Recesso
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Atualize as informações do dia comemorativo ou sem expediente
                </p>
            </div>
            <a href="{{ route('feriados.index', ['ano' => $feriado->data->year]) }}" class="inline-flex items-center px-4 py-2 bg-white border border-slate-300 rounded-lg font-semibold text-xs text-slate-700 uppercase tracking-widest hover:bg-slate-50 transition shadow-xs self-start sm:self-auto">
                Voltar à Lista
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-6 sm:p-8">
                <form method="POST" action="{{ route('feriados.update', $feriado) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="data" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Data do Feriado / Recesso *</label>
                        <input type="date" id="data" name="data" value="{{ old('data', $feriado->data->format('Y-m-d')) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        @error('data') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="descricao" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Descrição / Nome do Feriado *</label>
                        <input type="text" id="descricao" name="descricao" value="{{ old('descricao', $feriado->descricao) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        @error('descricao') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tipo" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tipo de Feriado *</label>
                        <select id="tipo" name="tipo" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                            <option value="municipal" {{ old('tipo', $feriado->tipo) === 'municipal' ? 'selected' : '' }}>Municipal</option>
                            <option value="estadual" {{ old('tipo', $feriado->tipo) === 'estadual' ? 'selected' : '' }}>Estadual</option>
                            <option value="nacional" {{ old('tipo', $feriado->tipo) === 'nacional' ? 'selected' : '' }}>Nacional</option>
                            <option value="ponto_facultativo" {{ old('tipo', $feriado->tipo) === 'ponto_facultativo' ? 'selected' : '' }}>Ponto Facultativo</option>
                        </select>
                        @error('tipo') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <div class="pt-0.5">
                                <input type="checkbox" id="bloqueia_agendamento" name="bloqueia_agendamento" value="1" {{ old('bloqueia_agendamento', $feriado->bloqueia_agendamento) ? 'checked' : '' }} class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                            </div>
                            <div>
                                <label for="bloqueia_agendamento" class="text-sm font-semibold text-slate-800 cursor-pointer">
                                    Bloquear agendamentos e zerar capacidade no cálculo mensal
                                </label>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Quando marcado, o sistema não soma a capacidade semanal desta data no denominador mensal, melhorando a taxa de ocupação real e impedindo que consultas sejam agendadas por engano.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <a href="{{ route('feriados.index', ['ano' => $feriado->data->year]) }}" class="px-5 py-2.5 bg-slate-100 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">
                            Cancelar
                        </a>
                        <button type="submit" class="px-6 py-2.5 bg-teal-600 text-white text-sm font-bold rounded-lg hover:bg-teal-700 transition shadow-xs">
                            Atualizar Feriado
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
