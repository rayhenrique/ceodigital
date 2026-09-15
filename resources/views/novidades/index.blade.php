<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-teal-100 text-teal-800 border border-teal-200">
                        Versão Atual: v{{ $versaoAtual }}
                    </span>
                    <span class="inline-flex items-center gap-1 text-xs text-slate-500 font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Produção Ativa
                    </span>
                </div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    Central de Novidades & Histórico de Versões
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Acompanhe a evolução, novas funcionalidades e aprimoramentos técnicos da plataforma
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 bg-white border border-slate-300 rounded-lg font-semibold text-xs text-slate-700 uppercase tracking-widest hover:bg-slate-50 transition shadow-xs self-start sm:self-auto">
                <svg class="w-4 h-4 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Voltar ao Painel
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            <!-- Card de Apresentação -->
            <div class="bg-gradient-to-r from-teal-700 via-teal-600 to-cyan-700 rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
                <div class="relative z-10 max-w-2xl">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/20 text-white uppercase tracking-wider backdrop-blur-xs border border-white/20 inline-block mb-3">
                        Transparência e Inovação Contínua
                    </span>
                    <h3 class="text-2xl font-black tracking-tight text-white mb-2">
                        Evolução constante do CEO Digital
                    </h3>
                    <p class="text-sm text-teal-100 leading-relaxed">
                        Todas as melhorias desenvolvidas para otimizar o fluxo de regulação odontológica, garantir agilidade à recepção e manter conformidade estrita com o SUS são registradas e disponibilizadas nesta linha do tempo.
                    </p>
                </div>
                <div class="absolute -right-8 -bottom-8 opacity-10 pointer-events-none text-9xl">
                    🏥
                </div>
            </div>

            <!-- Linha do Tempo das Versões -->
            <div class="space-y-6">
                @foreach($releases as $numVersao => $release)
                    @php
                        $isAtual = ($numVersao === $versaoAtual);
                    @endphp
                    <div class="bg-white rounded-2xl border {{ $isAtual ? 'border-teal-300 ring-2 ring-teal-500/10' : 'border-slate-200' }} shadow-xs overflow-hidden transition hover:shadow-md">
                        
                        <!-- Topo da Release -->
                        <div class="p-5 sm:p-6 border-b border-slate-100 {{ $isAtual ? 'bg-teal-50/40' : 'bg-slate-50/50' }} flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1 rounded-xl text-sm font-black {{ $isAtual ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-200 text-slate-800' }}">
                                    {{ $release['versao'] ?? "v{$numVersao}" }}
                                </span>
                                <div>
                                    <h4 class="font-bold text-base sm:text-lg text-slate-900 leading-tight">
                                        {{ $release['titulo'] }}
                                    </h4>
                                    @if(!empty($release['subtitulo']))
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $release['subtitulo'] }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 self-start sm:self-auto">
                                @if($isAtual)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Versão Atual
                                    </span>
                                @endif
                                <span class="text-xs text-slate-500 font-mono">
                                    {{ $release['data'] }}
                                </span>
                            </div>
                        </div>

                        <!-- Destaque da Versão -->
                        @if(!empty($release['destaque']))
                            <div class="px-6 pt-4 pb-2">
                                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200/70 text-xs sm:text-sm text-slate-700 leading-relaxed">
                                    <strong>Resumo da Entrega:</strong> {{ $release['destaque'] }}
                                </div>
                            </div>
                        @endif

                        <!-- Tópicos Detalhados -->
                        <div class="p-5 sm:p-6 space-y-5">
                            @if(!empty($release['topicos']))
                                @foreach($release['topicos'] as $topico)
                                    <div>
                                        <div class="flex items-center gap-2 mb-2.5">
                                            <span class="w-2.5 h-2.5 rounded-full 
                                                {{ ($topico['cor'] ?? '') === 'purple' ? 'bg-purple-500' : (($topico['cor'] ?? '') === 'amber' ? 'bg-amber-500' : (($topico['cor'] ?? '') === 'blue' ? 'bg-blue-500' : 'bg-teal-500')) }}">
                                            </span>
                                            <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                                {{ $topico['categoria'] }}
                                            </h5>
                                        </div>
                                        <ul class="space-y-2 pl-1">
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

                    </div>
                @endforeach
            </div>

            <!-- Rodapé Informativo -->
            <div class="text-center text-xs text-slate-400 py-4">
                CEO Digital • Sistema de Gestão Odontológica Especializada (SUS) • Desenvolvido por KL Tecnologia
            </div>

        </div>
    </div>
</x-app-layout>
