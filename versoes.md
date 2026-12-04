# Controle de Versões e Registro de Entregas (Changelog) - CEO Digital

Este documento registra todo o histórico de engenharia, melhorias arquiteturais, novas funcionalidades e correções implementadas no **CEO Digital** (Sistema de Gestão e Regulação Odontológica Especializada do SUS), desde o lançamento inicial até a operação contínua em produção.

---

## 📌 Sumário de Versões

- [v1.5.0 (04/12/2026) - Segurança, Integridade da Agenda, Autorização e Privacidade da Auditoria](#v150---04122026)
- [v1.4.1 (04/12/2026) - Controles de Ordenação, Paginação Configurável e Totalizador na Demanda Reprimida](#v141---04122026)
- [v1.4.0 (03/12/2026) - Busca Unificada de Pacientes na Demanda Reprimida](#v140---03122026)
- [v1.3.0 (15/09/2026) - Módulo de Feriados, Recálculo da Taxa de Ocupação & Controle de Versões](#v130---15092026)
- [v1.2.0 (12/09/2026) - Flexibilização SUS, Encaixes Extraordinários & Carga de Dados Real](#v120---12092026)
- [v1.1.0 (08/09/2026) - Nova Arquitetura de Layout (Sidebar Fixa), Responsividade Total & Gestão de Acessos](#v110---08092026)
- [v1.0.0 (05/09/2026) - Lançamento da Plataforma CEO Digital (Arquitetura SUS)](#v100---05092026)

---

## [v1.5.0] - 04/12/2026
### 🎯 Foco: Endurecimento de Segurança, Integridade Operacional e LGPD

#### 🔐 Credenciais
- Removidas senhas/segredos fixos de seeders, `README.md` e `deploy.md`; `DummyDataSeeder` bloqueado em produção.
- Novo comando `php artisan admin:create` (senha oculta, não redefine contas existentes).
- `deploy.md` sem instruções destrutivas; revisão de `.gitignore` e `.env.example`.

#### 📅 Agenda (`AgendamentoService`)
- Validações centralizadas para `agendar()`, `realizarEncaixe()` e `promoverDemandaReprimida()`: feriados/recessos, dentista ativo e compatível, escala (`DentistaGrade`) obrigatória (removido fallback de 8 vagas), limite de vagas normais e rollback mantendo a demanda `aguardando`.
- Máquina de estados de status (`TRANSICOES_OPERACIONAIS` / `TRANSICOES_CORRECAO_ADMIN`), preservação de `horario_chegada` e correções administrativas com justificativa auditada (`agendamentos.correcao_status`).

#### 🛡️ Autorização
- Policies para Paciente, UBS, Especialidade, Dentista, Feriado e Auditoria; `authorize()` nos FormRequests; UI condicionada ao perfil.
- Middleware `active` revoga sessões de usuários desativados; proteção do último administrador ativo; recuperação de senha com throttle e resposta anti-enumeração.

#### 🕵️ Auditoria / LGPD
- Mascaramento de CPF, CNS, telefones, endereço, nascimento, observações, senhas e tokens nos novos registros, na visualização e no CSV (histórico preservado no banco, mascarado na exibição); proteção contra CSV injection.
- Registros imutáveis; expurgo automático desativado (`AUDIT_AUTO_PRUNE_ENABLED=false`); exportação, expurgo (painel/CLI) e redefinição de senha auditados; throttle nas rotas sensíveis.
- Observers em `Especialidade` e `Ubs`; exclusão de grades via Eloquent; logs de erro sem mensagens/bindings com dados pessoais.

---

## [v1.4.1] - 04/12/2026
### 🎯 Foco: Ordenação Cronológica, Controle de Registros por Página e Totalizador na Demanda Reprimida

#### 🚀 Novas Funcionalidades
- **Controle de Ordenação da Fila (`ordenacao`):**
  - Suporte às ordenações `prioridade` (padrão), `mais_antigos` (`data_solicitacao ASC`) e `mais_recentes` (`data_solicitacao DESC`) com validação estrita no backend.
- **Paginação Configurável (`por_pagina`):**
  - Seletor com opções `10`, `25`, `50` e `100` registros por página, preservando `15` como valor padrão e validando entradas inválidas no backend.
- **Totalizador de Registros Encontrados:**
  - Exibição da faixa exibida e da quantidade total de solicitações retornadas pelos filtros e busca ativos.

---

## [v1.4.0] - 03/12/2026
### 🎯 Foco: Busca Unificada de Pacientes e Agilidade Regulatória na Demanda Reprimida

#### 🚀 Novas Funcionalidades
- **Busca Integrada na Fila de Espera (`/demanda-reprimida`):**
  - Pesquisa no backend abrangendo todos os registros da fila por **nome do paciente**, **CPF**, **CNS** e **telefones** (`telefone_1` e `telefone_2`).
  - Suporte a termos parciais, acentuação e documentos/telefones informados com ou sem máscara.
  - Preservação integral dos filtros de status, especialidade e classificação de risco, mantendo a ordenação por prioridade clínica (`urgente` primeiro) e a paginação com query string na URL.
  - Campo responsivo com ícone de lupa integrado ao card de filtros e limpeza unificada no botão *"Limpar"*.

---

## [v1.3.0] - 15/09/2026
### 🎯 Foco: Módulo de Feriados, Otimização da Taxa de Ocupação Real e Sistema de Release Notes

#### 🚀 Novas Funcionalidades
- **Módulo de Feriados e Recessos da Agenda:**
  - Criação da tabela e model `feriados` com classificação por abrangência (`nacional`, `estadual`, `municipal` e `ponto_facultativo`).
  - Sincronizador inteligente de feriados nacionais e móveis com cálculo automatizado a partir da data da Páscoa (Carnaval, Sexta-feira Santa e Corpus Christi).
  - Gestão administrativa completa (CRUD) para inclusão de feriados municipais e pontos facultativos locais.
- **Otimização Matemática da Taxa de Ocupação Real:**
  - Desconsideração da capacidade semanal de dentistas em dias marcados com feriado e bloqueio total.
  - O cálculo mensal da taxa de ocupação passa a refletir estritamente os dias efetivamente úteis trabalhados, eliminando vagas ociosas artificiais no denominador.
- **Trava de Segurança Operacional:**
  - Bloqueio automático de agendamentos e encaixes em datas comemorativas ou feriados com aviso amigável ao operador.
- **Destaque Visual no Calendário Mensal:**
  - Célula com tom diferenciado em roxo/índigo, badge comemorativo e aviso *"Sem expediente"*.
  - Nova legenda explicativa no rodapé do mapa mensal.
- **Sistema de Controle de Versões & Notificação de Primeiro Login:**
  - Modal automático em Alpine.js exibindo as novidades e melhorias no primeiro acesso de cada usuário após uma atualização.
  - Tela dedicada de histórico de versões (`/novidades`).
  - Rastreamento por usuário via coluna `users.ultima_versao_lida`.

---

## [v1.2.0] - 12/09/2026
### 🎯 Foco: Flexibilização SUS, Encaixes Extraordinários e Carga de Dados Municipais

#### 🚀 Novas Funcionalidades & Ajustes
- **Atendimento de Encaixe Extraordinário Sem Limite (RF14):**
  - Remoção de travas de limite de vagas para pacientes de encaixe, permitindo que a recepção atenda urgências sem restrições de turno.
  - Transação atômica (`DB::transaction`) com registro formal de auditoria.
- **Flexibilização de Cadastro para Acesso Universal (SUS):**
  - Torna os campos de **CPF** e **UBS de Referência** opcionais no cadastro e edição de pacientes, garantindo atendimento imediato a cidadãos em situação de vulnerabilidade, crianças ou sem documentação no momento.
- **Importação de Dados Oficiais de Teotônio Vilela/AL:**
  - Script automatizado de carga e normalização das 19 Unidades Básicas de Saúde (UBS) do município.
  - Vinculação de equipes e base histórica de pacientes.

---

## [v1.1.0] - 08/09/2026
### 🎯 Foco: Experiência do Usuário (UX), Nova Sidebar Fixa e Responsividade Total

#### 🚀 Melhorias de Interface & Arquitetura
- **Nova Sidebar Lateral Fixa:**
  - Migração de layout da barra superior legada para uma barra lateral fixa no Desktop com navegação segmentada em:
    - *Atendimento & Fluxo*
    - *Cadastros Clínicos*
    - *Inteligência & Gestão*
    - *Administração*
  - Gaveta retrátil off-canvas para smartphones e tablets com suporte a toque e backdrop blur.
- **Gestão de Segurança e Acessos:**
  - Recurso para o Administrador redefinir a senha de qualquer usuário/operador diretamente pelo painel administrativo.
  - Políticas de autorização rigorosas (`UserPolicy` e middleware `admin`).
- **Filtros Dinâmicos e Usabilidade:**
  - Busca rápida de pacientes por nome, CPF e UBS de referência com máscaras reativas de formulário.
  - Modal de confirmação seguro para exclusão de registros com travas de integridade referencial.

---

## [v1.0.0] - 05/09/2026
### 🎯 Foco: Lançamento Inicial da Plataforma CEO Digital

#### 🏛 Núcleo do Sistema (Core)
- **Recepção e Fluxo do Dia em Tempo Real:**
  - Fila dinâmica de recepção com registro de chegada e transição de status (`Agendado` ➔ `Presente` ➔ `Em Atendimento` ➔ `Concluído` / `Falta`).
  - Abas operacionais divididas por turnos: Manhã (07h-12h), Tarde (13h-18h) e Noite (18h-22h).
- **Regulação e Demanda Reprimida (Fila de Espera):**
  - Cadastro de solicitações com classificação de risco clínico (**Urgente** vs **Normal**).
  - Promoção atômica direta da fila para a agenda do cirurgião-dentista especialista.
- **Prontuário Odontológico & Cadastro:**
  - Validação estrita de dígitos verificadores do CPF (`CpfRule`) e higienização automática (`11 dígitos numéricos`).
- **Grades Operacionais dos Dentistas:**
  - Configuração de capacidade e turnos por profissional e especialidade.
- **Relatórios Gerenciais Prontos para Impressão (`@media print`):**
  - Indicador de Absenteísmo e Taxa de Faltas por UBS de origem.
  - Produção Odontológica individualizada por dentista e especialidade.
  - Tempo médio de espera na fila regulada.
- **Segurança & Trilha Imutável de Auditoria (RF24):**
  - Observer universal (`AuditoriaObserver`) registrando IP, navegador e snapshots JSON de modificações com mascaramento de senhas.
