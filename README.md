# CEO Digital - Sistema de Gestão e Regulação Odontológica Especializada (SUS)

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="300" alt="Laravel 13" />
</p>

<p align="center">
  <strong>Solução informatizada para gestão de Centros de Especialidades Odontológicas (CEO) municipais</strong><br>
  Integrada às diretrizes da Política Nacional de Saúde Bucal (Brasil Sorridente / SUS).
</p>

---

## 📌 Sobre o Projeto

O **CEO Digital** é um sistema web corporativo completo, desenvolvido para organizar, regular e otimizar o fluxo de atendimento em Centros de Especialidades Odontológicas (CEO) municipais. A plataforma conecta as Unidades Básicas de Saúde (UBS) de origem da atenção primária aos cirurgiões-dentistas especialistas da atenção secundária, garantindo equidade, transparência e controle rigoroso de vagas.

### Principais Recursos e Módulos:

1. **Recepção e Fluxo em Tempo Real:**
   - Controle dinâmico da fila do dia com registro rápido de chegada (timestamp).
   - Transição de status: `Agendado` ➔ `Presente (Na Recepção)` ➔ `Em Atendimento` ➔ `Concluído` ou `Falta (Ausente)`.
2. **Agenda Operacional Inteligente:**
   - Visualização diária dividida em abas por turno: **Manhã (07h às 12h)**, **Tarde (13h às 18h)** e **Noite (18h às 22h)**.
   - Respeito à grade semanal de turnos configurada por profissional.
   - Bloqueio de agendamento aos domingos.
   - **Encaixes Extraordinários (RF14):** Modal reativo em Alpine.js para inclusão extraordinária sem limite de vagas por turno.
3. **Fila de Espera Regulada (Demanda Reprimida):**
   - Classificação de risco clínica: **Urgente** (prioridade clínica imediata) vs **Normal** (ordem cronológica de entrada).
   - Promoção atômica via transação (`DB::transaction`): conversão de solicitação da fila diretamente em agendamento na agenda do profissional (**RF20**).
4. **Prontuário e Cadastro de Pacientes:**
   - Validação matemática estrita de dígitos verificadores do CPF brasileiro (`CpfRule`).
   - Higienização automática (`mutators`) para persistência de 11 dígitos numéricos limpos.
   - Vínculo obrigatório à UBS de referência e acompanhamento de Agente Comunitário de Saúde (ACS).
5. **Relatórios Gerenciais com Suporte a Impressão / PDF (`@media print`):**
   - **Absenteísmo e Faltas (RF22):** Taxa percentual de não comparecimento por UBS e lista nominal de faltosos.
   - **Produção Odontológica:** Total de atendimentos concluídos por dentista e especialidade, segregando consultas normais e encaixes.
   - **Demanda Reprimida & Tempo de Espera:** Volume de espera e cálculo de tempo médio na fila em dias.
6. **Segurança e Auditoria Imutável (RF24):**
   - Controle de acesso baseado em perfis: `admin` (Administrador geral) e `operador` (Recepção e agendamento).
   - [AuditoriaObserver](app/Observers/AuditoriaObserver.php): Registro universal automático em banco (`auditorias`) contendo usuário, IP, User-Agent e snapshots JSON (antes vs depois) com mascaramento de senhas.

---

## 🛠 Stack Tecnológica

- **Backend:** PHP 8.2+ | Laravel 13.x (`declare(strict_types=1);` em toda a base)
- **Banco de Dados:** MySQL 8.0+ / 8.4 (Engine `InnoDB`, charset `utf8mb4_unicode_ci`)
- **Frontend:** Blade Templates + Tailwind CSS + Alpine.js (Stack Laravel Breeze)
- **Bundler:** Vite 8.x
- **Testes:** PHPUnit com SQLite `:memory:` para CI/CD

---

## 💻 Manual 1: Instalação Local (Ambiente Windows com XAMPP)

Este guia orienta a instalação em computadores de desenvolvimento Windows utilizando XAMPP ou WAMP.

### 1.1 Pré-requisitos
- **PHP 8.2 ou superior** (com extensões ativas: `pdo_mysql`, `curl`, `mbstring`, `openssl`, `xml`, `zip`, `intl`).
- **Composer 2.x** ([getcomposer.org](https://getcomposer.org/))
- **Node.js 18+ e npm** ([nodejs.org](https://nodejs.org/))
- **MySQL 8.0+** ativo no XAMPP na porta padrão `3306`.
- **Git for Windows** ([git-scm.com](https://git-scm.com/))

### 1.2 Passo a Passo de Configuração

#### 1. Clonar ou Acessar o Diretório
Abra o PowerShell ou Prompt de Comando e navegue até a pasta `htdocs` do seu XAMPP:
```powershell
cd C:\xampp\htdocs\ceodigital
```

#### 2. Instalar Dependências PHP
```powershell
composer install
```

#### 3. Configurar o Arquivo de Ambiente (`.env`)
Se o arquivo `.env` ainda não existir, copie o modelo:
```powershell
copy .env.example .env
```
Gere a chave da aplicação:
```powershell
php artisan key:generate
```

Abra o arquivo `.env` e confirme as credenciais do seu banco de dados MySQL local:
```ini
APP_NAME="CEO Digital"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_TIMEZONE=America/Maceio
APP_URL=http://localhost:8000
APP_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ceodigital
DB_USERNAME=root
DB_PASSWORD=
```

#### 4. Criar o Banco de Dados no MySQL
Acesse o MySQL pelo phpMyAdmin (`http://localhost/phpmyadmin`) ou via terminal e crie o banco:
```sql
CREATE DATABASE IF NOT EXISTS ceodigital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### 5. Executar Migrações, Dados Estruturais e Criar Administrador
Execute as migrações e popule os cadastros estruturais (especialidades odontológicas e UBSs):
```powershell
php artisan migrate --seed
```
Em seguida, provisione sua conta administrativa de forma interativa (a senha digitada permanece oculta no terminal e contas existentes nunca são sobrescritas):
```powershell
php artisan admin:create
```

#### 6. Instalar Dependências Frontend e Compilar
```powershell
npm install
npm run build
```
*(Para desenvolvimento ativo com Hot Reload, utilize `npm run dev`)*.

#### 7. Iniciar o Servidor Local
```powershell
php artisan serve
```

Acesse o sistema no navegador:
👉 **URL Pública / Landing Page:** `http://127.0.0.1:8000`  
👉 **Login do Sistema:** `http://127.0.0.1:8000/login`

Utilize o e-mail e a senha definidos interativamente no comando `php artisan admin:create`.

---

## 🚀 Manual 2: Instalação e Deploy em VPS Hostinger (CloudPanel)

O **CloudPanel** é um painel de controle gratuito de alto desempenho para servidores Linux (Ubuntu/Debian) baseado em Nginx e PHP-FPM, padrão recomendado em instâncias VPS da Hostinger.

### 2.1 Passo a Passo no Painel CloudPanel

#### Passo 1: Criar o Site PHP no CloudPanel
1. Acesse o painel de controle do CloudPanel: `https://seu-ip-vps:8443`.
2. No menu lateral, clique em **Sites** ➔ **Add Site** ➔ **Create a PHP Site**.
3. Preencha as configurações:
   - **Domain Name:** `ceodigital.seudominio.gov.br` (ou o domínio/subdomínio apontado para o IP da VPS).
   - **Site User:** escolha ou crie um usuário (ex: `ceodigital`).
   - **App Template:** selecione **Laravel**.
   - **PHP Version:** selecione **PHP 8.2** ou **PHP 8.3**.
   - **Document Root:** verifique se está apontando obrigatoriamente para a pasta `/public`:
     ```text
     /home/ceodigital/htdocs/ceodigital.seudominio.gov.br/public
     ```
4. Clique em **Create**.

#### Passo 2: Criar o Banco de Dados MySQL
1. No menu lateral do CloudPanel, clique em **Databases** ➔ **Add Database**.
2. Preencha os campos:
   - **Database Name:** `ceodigital_db`
   - **Database User:** `ceodigital_user`
   - **Database User Password:** *Defina uma senha forte e anote.*
3. Clique em **Save**.

---

### 2.2 Passo a Passo no Terminal SSH da VPS

Conecte-se via SSH e opere sempre com o **usuário isolado do site** criado no CloudPanel (evitando arquivos com permissão de `root`):
```bash
ssh ceodigital@IP_DA_SUA_VPS
# Ou, caso conectado como root: su - ceodigital
```

#### 1. Navegar até o diretório do site
```bash
cd /home/ceodigital/htdocs/ceodigital.seudominio.gov.br
```

#### 2. Clonar o Código na Instalação Inicial
Em uma instalação limpa recém-criada pelo CloudPanel, remova apenas o arquivo de exemplo padrão se existir e clone o repositório:
```bash
rm -f index.html public/index.php
git clone git@github.com:sua-organizacao/ceodigital.git .
```

#### 3. Configurar as Variáveis de Ambiente de Produção
Copie o modelo `.env.example` e restrinja imediatamente suas permissões de leitura ao usuário do site:
```bash
cp .env.example .env
chmod 600 .env
nano .env
```
Configure com as credenciais exclusivas geradas no CloudPanel e parâmetros de produção:
```ini
APP_NAME="CEO Digital"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ceodigital.seudominio.gov.br
APP_TIMEZONE=America/Maceio
APP_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ceodigital_db
DB_USERNAME=ceodigital_user
DB_PASSWORD=<SENHA_FORTE_DEFINIDA_NO_CLOUDPANEL>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
```
Salve e saia (`Ctrl + O`, `Enter`, `Ctrl + X`).

#### 4. Instalar Dependências PHP e Gerar `APP_KEY` (Apenas na 1ª Instalação)
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
```
> **Atenção:** Nunca execute `key:generate` novamente em ambientes já em operação, pois isso invalida sessões e dados criptografados existentes.

#### 5. Compilar os Arquivos Frontend (Vite)
```bash
npm ci
npm run build
```

#### 6. Executar Migrações, Dados Estruturais e Provisionar Administrador
```bash
php artisan migrate --force

# Apenas na instalação inicial (cadastros base sem usuários):
php artisan db:seed --class=EspecialidadeSeeder --force
php artisan db:seed --class=UbsSeeder --force

# Provisionamento interativo seguro do administrador (senha oculta, sem sobrescrever contas):
php artisan admin:create
```

#### 7. Otimizar Caches do Laravel
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### 8. Verificar Permissões Seguras
Como todos os comandos foram executados com o usuário `ceodigital`, valide apenas as permissões restritas do `.env` e pastas de escrita:
```bash
chmod 600 .env
chmod -R 775 storage bootstrap/cache
```

---

### 2.3 Configurações Finais no CloudPanel

#### 1. Ativar Certificado SSL Gratuito (Let's Encrypt)
1. No painel do CloudPanel, acesse seu site.
2. Clique na aba **SSL/TLS**.
3. Clique em **New Let's Encrypt Certificate**.
4. Marque seu domínio e clique em **Create Certificate**.
O CloudPanel configurará a renovação automática a cada 90 dias e forçará o tráfego seguro HTTPS.

#### 2. Configurar o Cron Job do Agendador do Laravel
Para rotinas automáticas (como limpeza de filas e relatórios):
1. No CloudPanel, vá na aba **Cron Jobs** do seu site.
2. Clique em **Add Cron Job**.
3. Configuração:
   - **Minute:** `*` | **Hour:** `*` | **Day:** `*` | **Month:** `*` | **Weekday:** `*` (ou selecione `Every Minute`)
   - **Command:**
     ```bash
     php /home/ceodigital/htdocs/ceodigital.seudominio.gov.br/artisan schedule:run >> /dev/null 2>&1
     ```
4. Clique em **Save**.

---

## 🧪 Executando os Testes Automatizados

O sistema conta com suíte de testes cobrindo validação de CPF, controle de acesso a perfis restritos, regras de negócio de encaixe, auditoria e fluxo de demanda reprimida:

```bash
php artisan test
```

Saída esperada:
```text
Pass: 35 tests, 94 assertions, 0 failures, 0 errors.
```

---

## 🏛 Estrutura de Diretórios em Destaque

```text
app/
├── Http/
│   ├── Controllers/        # Controllers dedicados (Agenda, Demanda, Relatórios, etc.)
│   ├── Middleware/         # EnsureUserIsAdmin para proteção de rotas admin
│   └── Requests/           # FormRequests dedicados com validações estritas
├── Models/                 # Paciente, Agendamento, DemandaReprimida, Dentista, etc.
├── Observers/              # AuditoriaObserver universal (registro automático de eventos)
├── Policies/               # UserPolicy para controle de autorização
├── Rules/                  # CpfRule com validação matemática de dígitos verificadores
└── Services/               # AgendamentoService (regras atômicas) e RelatorioService
resources/
├── views/
│   ├── agenda/             # Painel operacional de turnos e modais Alpine.js
│   ├── demanda-reprimida/  # Regulação da fila de espera e modal de promoção
│   ├── relatorios/         # Views analíticas e templates formatados para impressão
│   ├── landing.blade.php   # Portal público informativo institucional
│   └── dashboard.blade.php # Painel de recepção e KPIs do dia
routes/
├── web.php                 # Rotas da aplicação protegidas por middleware
└── auth.php                # Fluxo de login restrito
```

---

## 📄 Licença

Este projeto é desenvolvido para utilização em gestão de saúde pública municipal e está licenciado sob os termos da licença [MIT](LICENSE).
