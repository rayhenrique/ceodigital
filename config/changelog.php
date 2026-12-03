<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Versão Atual da Aplicação
    |--------------------------------------------------------------------------
    |
    | Esta constante define a versão ativa no servidor. Quando incrementada,
    | o sistema exibirá automaticamente o modal de novidades no próximo
    | login dos usuários cuja coluna 'ultima_versao_lida' seja anterior.
    |
    */
    'versao_atual' => '1.4.0',

    /*
    |--------------------------------------------------------------------------
    | Histórico de Versões e Release Notes
    |--------------------------------------------------------------------------
    */
    'releases' => [
        '1.4.0' => [
            'versao' => 'v1.4.0',
            'data' => '03/12/2026',
            'titulo' => 'Busca Unificada de Pacientes na Demanda Reprimida',
            'subtitulo' => 'Localização rápida na fila de espera combinada aos filtros regulatórios',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Agora você pode localizar qualquer paciente na fila da Demanda Reprimida por nome, CPF, Cartão SUS (CNS) ou telefone, com ou sem máscara!',
            'topicos' => [
                [
                    'categoria' => 'Regulação & Fila de Espera',
                    'cor' => 'purple',
                    'itens' => [
                        'Busca Unificada no Backend: Pesquisa abrangendo todas as páginas da fila por nome completo, CPF, CNS e telefones.',
                        'Flexibilidade de Máscara: Suporte completo a termos parciais e documentos ou telefones digitados com ou sem pontuação.',
                        'Integração Total com Filtros: Combinação simultânea da busca com status da fila, especialidade, classificação de risco, ordenação por prioridade e paginação.',
                    ],
                ],
            ],
        ],
        '1.3.0' => [
            'versao' => 'v1.3.0',
            'data' => '15/09/2026',
            'titulo' => 'Módulo de Feriados, Taxa Real de Ocupação & Controle de Versões',
            'subtitulo' => 'Apresentação das principais novidades da plataforma e otimizações na gestão da agenda',
            'is_apresentacao_inicial' => true,
            'destaque' => 'Agora os feriados e recessos municipais não prejudicam mais a taxa de ocupação da sua agenda mensal!',
            'topicos' => [
                [
                    'categoria' => 'Agenda & Produtividade',
                    'cor' => 'purple',
                    'itens' => [
                        'Novo Módulo de Feriados & Recessos: Cadastro de feriados municipais, estaduais e nacionais na barra lateral.',
                        'Taxa de Ocupação Real: A capacidade de dias de recesso é zerada, tornando o cálculo mensal fidedigno aos dias trabalhados.',
                        'Sincronização em 1 Clique: Importação automática de todos os feriados nacionais e móveis do Brasil (Carnaval, Páscoa, Corpus Christi).',
                        'Segurança na Marcação: Bloqueio automático de agendamentos e encaixes em datas sem expediente.',
                    ],
                ],
                [
                    'categoria' => 'Atendimento & Fluxo do SUS',
                    'cor' => 'teal',
                    'itens' => [
                        'Encaixes Extraordinários: Atendimento de urgências sem restrições ou travas de limites de vagas por turno.',
                        'Flexibilização de Cadastro: CPF e UBS de referência agora são opcionais para garantir o acolhimento universal de pacientes.',
                        'Fila de Recepção em Tempo Real: Controle dinâmico de chegada, triagem e conclusão de consultas do dia.',
                    ],
                ],
                [
                    'categoria' => 'Gestão, Segurança e Auditoria',
                    'cor' => 'amber',
                    'itens' => [
                        'Nova Sidebar Lateral: Navegação ágil e 100% responsiva para computadores, tablets e celulares.',
                        'Histórico de Atualizações: Central de novidades acessível diretamente pelo menu lateral.',
                        'Auditoria Imutável: Rastreabilidade completa de ações e suporte a expurgo e exportação em planilhas.',
                    ],
                ],
            ],
        ],
        '1.2.0' => [
            'versao' => 'v1.2.0',
            'data' => '12/09/2026',
            'titulo' => 'Flexibilização SUS & Atendimento de Urgência',
            'subtitulo' => 'Garantia de acesso humanizado e inclusão de encaixes extraordinários',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Remoção de travas de vagas para encaixes de emergência e cadastro flexível.',
            'topicos' => [
                [
                    'categoria' => 'Acolhimento ao Cidadão',
                    'cor' => 'teal',
                    'itens' => [
                        'Encaixe extraordinário de turno sem teto numérico de vagas.',
                        'Cadastro de pacientes sem obrigatoriedade de CPF ou UBS imediata.',
                        'Carga oficial das 19 Unidades Básicas de Saúde municipais.',
                    ],
                ],
            ],
        ],
        '1.1.0' => [
            'versao' => 'v1.1.0',
            'data' => '08/09/2026',
            'titulo' => 'Nova Interface com Sidebar Fixa e Responsividade',
            'subtitulo' => 'Design moderno focado na rotina dos operadores e dentistas',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Nova barra lateral fixa no desktop e gaveta retrátil otimizada para tablets e celulares.',
            'topicos' => [
                [
                    'categoria' => 'Interface & Segurança',
                    'cor' => 'blue',
                    'itens' => [
                        'Barra lateral ergonômica com separação clara por setores clínicos.',
                        'Redefinição de senhas de usuários e operadores direto pelo administrador.',
                        'Busca rápida com máscaras interativas de telefone e CPF.',
                    ],
                ],
            ],
        ],
        '1.0.0' => [
            'versao' => 'v1.0.0',
            'data' => '05/09/2026',
            'titulo' => 'Lançamento Oficial da Plataforma CEO Digital',
            'subtitulo' => 'Primeira versão do sistema integrado de regulação odontológica SUS',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Implantação completa do fluxo de recepção, fila de espera e relatórios de produção.',
            'topicos' => [
                [
                    'categoria' => 'Núcleo da Plataforma',
                    'cor' => 'slate',
                    'itens' => [
                        'Fila do dia com registro de chegadas e tempos de espera.',
                        'Demanda reprimida regulada com classificação de risco clínico.',
                        'Grades operacionais de cirurgiões-dentistas por especialidade.',
                        'Relatórios de absenteísmo, faltas e produção com impressão padronizada.',
                    ],
                ],
            ],
        ],
    ],
];
