@auth
    @php
        $versaoAtual = (string) config('changelog.versao_atual', '1.0.0');
        $ultimaVersaoLida = (string) (Auth::user()->ultima_versao_lida ?? '');
        $deveExibirModal = ($ultimaVersaoLida !== $versaoAtual);
        $releases = config('changelog.releases', []);
        $releaseAtual = $releases[$versaoAtual] ?? [];
    @endphp

    @if($deveExibirModal && !empty($releaseAtual))
        <div x-data="{
                aberto: true,
                fechando: false,
                fechar() {
                    this.aberto = false;
                    fetch('{{ route('novidades.marcar-lida') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]') ? document.querySelector('meta[name=csrf-token]').content : '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ versao: '{{ $versaoAtual }}' })
                    }).catch(err => console.error('Erro ao registrar ciência de versão:', err));
                }
            }"
            x-show="aberto"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-title" role="dialog" aria-modal="true"
            style="display: none;">

            <!-- Backdrop escurecido com blur -->
            <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs transition-opacity"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div x-show="aberto"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="transition ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     @click.outside="fechar()"
                     class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-slate-100">

                    <!-- Cabeçalho com Gradiente e Ícone Comemorativo -->
                    <div class="bg-gradient-to-r from-teal-700 via-teal-600 to-cyan-600 px-6 py-6 text-white relative">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center text-2xl shadow-inner shrink-0">
                                    🚀
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-white/20 text-white uppercase tracking-wider backdrop-blur-xs border border-white/20">
                                            {{ $releaseAtual['versao'] ?? "v{$versaoAtual}" }}
                                        </span>
                                        <span class="text-xs text-teal-100 font-medium">
                                            Atualização de {{ $releaseAtual['data'] ?? date('d/m/Y') }}
                                        </span>
                                    </div>
                                    <h3 class="text-xl font-black text-white tracking-tight" id="modal-title">
                                        {{ $releaseAtual['titulo'] ?? 'O que há de novo no CEO Digital!' }}
                                    </h3>
                                </div>
                            </div>
                            <!-- Botão Fechar Rápido (X) -->
                            <button @click="fechar()" type="button" class="text-white/70 hover:text-white transition p-1 rounded-lg hover:bg-white/10">
                                <span class="sr-only">Fechar</span>
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        @if(!empty($releaseAtual['destaque']))
                            <div class="mt-4 p-3 rounded-xl bg-white/10 backdrop-blur-xs border border-white/15 text-xs sm:text-sm text-teal-50 leading-relaxed font-medium">
                                💡 <strong>Destaque:</strong> {{ $releaseAtual['destaque'] }}
                            </div>
                        @endif
                    </div>

                    <!-- Corpo das Novidades -->
                    <div class="px-6 py-5 max-h-[60vh] overflow-y-auto space-y-5 divide-y divide-slate-100">
                        @if(!empty($releaseAtual['topicos']))
                            @foreach($releaseAtual['topicos'] as $topico)
                                <div class="pt-4 first:pt-0">
                                    <div class="flex items-center gap-2 mb-2.5">
                                        <span class="w-2 h-2 rounded-full 
                                            {{ ($topico['cor'] ?? '') === 'purple' ? 'bg-purple-500' : (($topico['cor'] ?? '') === 'amber' ? 'bg-amber-500' : (($topico['cor'] ?? '') === 'blue' ? 'bg-blue-500' : 'bg-teal-500')) }}">
                                        </span>
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                            {{ $topico['categoria'] }}
                                        </h4>
                                    </div>
                                    <ul class="space-y-2">
                                        @foreach($topico['itens'] as $item)
                                            <li class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                                <svg class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>{{ $item }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <!-- Rodapé do Modal -->
                    <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                        <a href="{{ route('novidades.index') }}" @click="fechar()" class="text-xs font-semibold text-teal-700 hover:text-teal-900 transition flex items-center justify-center gap-1">
                            <span>Ver histórico de todas as versões</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>

                        <button type="button" @click="fechar()" class="inline-flex justify-center items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold rounded-xl transition shadow-md shadow-teal-600/20">
                            Entendi, acessar o sistema!
                        </button>
                    </div>

                </div>
            </div>
        </div>
    @endif
@endauth
