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
    'versao_atual' => '1.5.0',

    /*
    |--------------------------------------------------------------------------
    | Histórico de Versões e Release Notes
    |--------------------------------------------------------------------------
    */
    'releases' => [
        '1.5.0' => [
            'versao' => 'v1.5.0',
            'data' => '04/12/2026',
            'titulo' => 'Mais Segurança e Privacidade no Dia a Dia',
            'subtitulo' => 'Agenda mais confiável, acessos mais protegidos e dados dos pacientes mais preservados',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Esta versão reforça a segurança do sistema e evita erros na agenda, sem mudar a forma como você trabalha.',
            'topicos' => [
                [
                    'categoria' => 'Agenda',
                    'cor' => 'blue',
                    'itens' => [
                        'O sistema impede agendamentos em feriados, recessos e dias sem atendimento do dentista.',
                        'As vagas do dia são respeitadas, mantendo os encaixes autorizados.',
                        'Consultas já concluídas, canceladas ou com falta não podem ser alteradas por engano.',
                        'Correções de situação ficam com o administrador e exigem uma justificativa.',
                    ],
                ],
                [
                    'categoria' => 'Acesso e Segurança',
                    'cor' => 'green',
                    'itens' => [
                        'Usuários desativados perdem o acesso na hora.',
                        'A recuperação de senha ficou mais segura.',
                        'Exclusão de pacientes, cadastro de UBSs e configurações ficam restritos ao administrador.',
                    ],
                ],
                [
                    'categoria' => 'Privacidade',
                    'cor' => 'purple',
                    'itens' => [
                        'O histórico de alterações mostra CPF, cartão SUS, telefone e outros dados pessoais de forma parcial.',
                        'O histórico não é mais apagado automaticamente.',
                    ],
                ],
            ],
        ],
        '1.4.1' => [
            'versao' => 'v1.4.1',
            'data' => '04/12/2026',
            'titulo' => 'Novas Opções de Ordem e Exibição na Fila de Espera',
            'subtitulo' => 'Mais praticidade para organizar e acompanhar os pacientes na Demanda Reprimida',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Agora você pode escolher a ordem da lista, definir quantos pacientes aparecem por vez e ver o total de resultados encontrados.',
            'topicos' => [
                [
                    'categoria' => 'Fila de Espera',
                    'cor' => 'purple',
                    'itens' => [
                        'Ordene a fila por prioridade de atendimento, pelos pedidos mais antigos ou pelos mais recentes.',
                        'Escolha ver 10, 25, 50 ou 100 pacientes de uma vez na tela.',
                        'Veja no topo da tabela quantos registros foram encontrados na sua busca.',
                    ],
                ],
            ],
        ],
        '1.4.0' => [
            'versao' => 'v1.4.0',
            'data' => '03/12/2026',
            'titulo' => 'Busca Rápida de Pacientes na Fila de Espera',
            'subtitulo' => 'Encontre pacientes na Demanda Reprimida em poucos segundos',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Agora ficou mais rápido encontrar qualquer paciente na fila de espera usando nome, CPF, Cartão SUS ou telefone.',
            'topicos' => [
                [
                    'categoria' => 'Fila de Espera',
                    'cor' => 'purple',
                    'itens' => [
                        'Pesquise pelo nome, parte do nome, CPF, Cartão SUS ou telefone do paciente.',
                        'Digite documentos e telefones com ou sem pontos e traços.',
                        'A busca procura em toda a fila de espera, mantendo os filtros escolhidos e os casos urgentes no topo.',
                    ],
                ],
            ],
        ],
        '1.3.0' => [
            'versao' => 'v1.3.0',
            'data' => '15/09/2026',
            'titulo' => 'Módulo de Feriados e Ocupação Real da Agenda',
            'subtitulo' => 'Agenda protegida em dias sem expediente e números mais fiéis à rotina da unidade',
            'is_apresentacao_inicial' => true,
            'destaque' => 'Os feriados e recessos agora entram no calendário e não distorcem mais a taxa de ocupação do mês.',
            'topicos' => [
                [
                    'categoria' => 'Agenda e Feriados',
                    'cor' => 'purple',
                    'itens' => [
                        'Cadastre feriados municipais, estaduais, nacionais e pontos facultativos pelo menu lateral.',
                        'Importe os feriados nacionais do ano com um clique, incluindo Carnaval, Páscoa e Corpus Christi.',
                        'O sistema avisa e evita marcações por engano em datas sem expediente.',
                        'A taxa de ocupação mensal considera apenas os dias realmente trabalhados.',
                    ],
                ],
                [
                    'categoria' => 'Atendimento e Recepção',
                    'cor' => 'teal',
                    'itens' => [
                        'Registre encaixes de urgência mesmo quando as vagas do turno estiverem preenchidas.',
                        'Cadastre pacientes mesmo sem CPF ou UBS no momento do atendimento.',
                        'Acompanhe em tempo real quem chegou, quem está em consulta e quem já foi atendido.',
                    ],
                ],
                [
                    'categoria' => 'Navegação e Segurança',
                    'cor' => 'amber',
                    'itens' => [
                        'Navegue com mais facilidade no computador, tablet ou celular pelo menu lateral.',
                        'Consulte as novidades do sistema a qualquer momento pelo menu.',
                        'Acompanhe o histórico de ações realizadas e exporte os dados para planilha.',
                    ],
                ],
            ],
        ],
        '1.2.0' => [
            'versao' => 'v1.2.0',
            'data' => '12/09/2026',
            'titulo' => 'Atendimento de Urgência e Cadastro Facilitado',
            'subtitulo' => 'Mais agilidade na recepção para acolher todos os pacientes',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Atenda urgências sem bloqueio de vagas e cadastre pacientes mesmo sem todos os documentos em mãos.',
            'topicos' => [
                [
                    'categoria' => 'Acolhimento na Recepção',
                    'cor' => 'teal',
                    'itens' => [
                        'Inclua encaixes de urgência no turno sem travas por limite de vagas.',
                        'Cadastre novos pacientes mesmo quando não tiverem CPF ou UBS informados na hora.',
                        'As 19 Unidades Básicas de Saúde do município já estão disponíveis para seleção.',
                    ],
                ],
            ],
        ],
        '1.1.0' => [
            'versao' => 'v1.1.0',
            'data' => '08/09/2026',
            'titulo' => 'Novo Menu Lateral e Uso Facilitado no Celular',
            'subtitulo' => 'Visual organizado para facilitar a rotina da recepção e da coordenação',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Menu lateral organizado por setores no computador e adaptado para uso em celulares e tablets.',
            'topicos' => [
                [
                    'categoria' => 'Organização e Acesso',
                    'cor' => 'blue',
                    'itens' => [
                        'Encontre rapidamente a agenda, os cadastros e os relatórios no menu lateral.',
                        'Administradores podem redefinir a senha da equipe de forma simples e rápida.',
                        'CPF e telefone recebem pontos e traços automaticamente durante a digitação.',
                    ],
                ],
            ],
        ],
        '1.0.0' => [
            'versao' => 'v1.0.0',
            'data' => '05/09/2026',
            'titulo' => 'Lançamento do CEO Digital',
            'subtitulo' => 'Sistema de organização da agenda e da fila de espera odontológica',
            'is_apresentacao_inicial' => false,
            'destaque' => 'Organização completa da recepção, das escalas dos dentistas, da fila de espera e dos relatórios da unidade.',
            'topicos' => [
                [
                    'categoria' => 'Atendimento e Gestão',
                    'cor' => 'slate',
                    'itens' => [
                        'Controle diário da recepção separado pelos turnos da manhã, tarde e noite.',
                        'Fila de espera organizada por especialidade e prioridade de atendimento.',
                        'Agendamento direto de pacientes da fila de espera para a vaga do dentista.',
                        'Escalas de atendimento organizadas por dentista e especialidade.',
                        'Relatórios claros e prontos para impressão sobre atendimentos, faltas e fila de espera.',
                    ],
                ],
            ],
        ],
    ],
];
