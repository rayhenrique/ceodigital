# Guia de Deploy Seguro em Produção (VPS + CloudPanel)

Este manual descreve o procedimento seguro de implantação inicial e atualização contínua do **CEO Digital** em servidor Linux com **CloudPanel** (Nginx + PHP-FPM + MySQL 8.0+).

> [!IMPORTANT]
> **Política de Segurança:** Nunca armazene senhas reais, chaves privadas, tokens ou IPs sensíveis em arquivos versionados. Utilize sempre o cofre de senhas institucional e variáveis restritas no arquivo `.env` do servidor (`chmod 600 .env`).

---

## 📋 Parâmetros de Referência do Ambiente

| Parâmetro | Exemplo / Placeholder |
| :--- | :--- |
| **Painel CloudPanel** | `https://painel.seudominio.gov.br:8443` |
| **IP do Servidor** | `<IP_DA_VPS>` |
| **Domínio da Aplicação** | `ceodigital.seudominio.gov.br` |
| **Usuário Linux Isolado do Site** | `<USUARIO_DO_SITE>` (ex: `ceodigital-app`) |
| **Diretório Raiz da Aplicação** | `/home/<USUARIO_DO_SITE>/htdocs/ceodigital.seudominio.gov.br` |
| **Document Root (Público)** | `/home/<USUARIO_DO_SITE>/htdocs/ceodigital.seudominio.gov.br/public` |
| **Versão do PHP** | `PHP 8.3+` |
| **Banco de Dados / Usuário** | `<DB_DATABASE>` / `<DB_USERNAME>` |
| **Senha do Banco de Dados** | `<DEFINIDA_EXCLUSIVAMENTE_NO_CLOUDPANEL_E_ENV>` |

---

## ⚙️ FASE 1: Preparação no CloudPanel

1. **Criação do Site PHP (Laravel):**
   - No CloudPanel, crie um site PHP com template **Laravel** e usuário isolado próprio (`<USUARIO_DO_SITE>`).
   - Confirme que o **Document Root** aponta estritamente para o subdiretório `/public`:
     ```text
     /home/<USUARIO_DO_SITE>/htdocs/ceodigital.seudominio.gov.br/public
     ```

2. **Banco de Dados MySQL:**
   - Em **Databases -> Add Database**, crie o banco e um usuário exclusivo da aplicação com senha forte gerada aleatoriamente (mínimo de 24 caracteres).
   - Conceda acesso apenas local (`127.0.0.1`).

3. **DNS e HTTPS (Let's Encrypt):**
   - Aponte o registro `A` do domínio para `<IP_DA_VPS>`.
   - Na aba **SSL/TLS** do site no CloudPanel, emita e ative o certificado **Let's Encrypt** com redirecionamento HTTPS obrigatório.

---

## 🔐 FASE 2: Chave SSH de Deploy (Somente Leitura)

Execute todos os passos de aplicação autenticado com o **usuário isolado do site** (nunca opere Git, Composer, NPM ou Artisan como `root`):

```bash
# Caso tenha conectado como root, alterne imediatamente para o usuário do site:
su - <USUARIO_DO_SITE>
```

1. **Gerar par de chaves Ed25519 com permissões restritas:**
   ```bash
   mkdir -p ~/.ssh && chmod 700 ~/.ssh
   ssh-keygen -t ed25519 -C "deploy-ceodigital" -f ~/.ssh/id_ed25519
   chmod 600 ~/.ssh/id_ed25519
   chmod 644 ~/.ssh/id_ed25519.pub
   ```

2. **Cadastrar Deploy Key no GitHub:**
   - Exiba a chave pública com `cat ~/.ssh/id_ed25519.pub`.
   - No repositório privado no GitHub, acesse **Settings -> Deploy keys -> Add deploy key**.
   - Cole a chave pública e **mantenha desmarcada** a opção *Allow write access* (acesso estritamente de leitura).

3. **Validar a impressão digital oficial do GitHub antes do primeiro acesso:**
   - Ao executar `ssh -T git@github.com`, confira se o fingerprint exibido corresponde à chave oficial Ed25519 publicada pelo GitHub (`SHA256:+DiY3wvvV6TuJJhbpZisF/zLDA0zPMSvHdkr4UvCOqU`) antes de confirmar.

---

## 💻 FASE 3: Instalação Inicial Segura (Apenas no 1º Deploy)

> [!CAUTION]
> Execute a Fase 3 **somente em uma instalação nova**. Nunca utilize `rm -rf` genérico em diretórios existentes nem regenere `APP_KEY` em ambientes já em produção.

1. **Verificar o diretório vazio do site e clonar o repositório:**
   ```bash
   cd /home/<USUARIO_DO_SITE>/htdocs/ceodigital.seudominio.gov.br
   pwd && ls -la
   ```
   Caso exista apenas o arquivo inicial padrão criado pelo CloudPanel (`index.html` ou `public/index.php` de exemplo), remova-o pontualmente antes do `git clone`:
   ```bash
   rm -f index.html
   git clone git@github.com:<ORGANIZACAO_OU_USUARIO>/ceodigital.git .
   ```

2. **Criar e proteger o arquivo `.env`:**
   ```bash
   cp .env.example .env
   chmod 600 .env
   nano .env
   ```
   Ajuste os valores de produção:
   ```ini
   APP_NAME="CEO Digital"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://ceodigital.seudominio.gov.br
   APP_TIMEZONE=America/Maceio
   APP_LOCALE=pt_BR
   APP_FALLBACK_LOCALE=pt_BR
   APP_FAKER_LOCALE=pt_BR

   LOG_CHANNEL=stack
   LOG_DEPRECATIONS_CHANNEL=null
   LOG_LEVEL=error

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=<DB_DATABASE>
   DB_USERNAME=<DB_USERNAME>
   DB_PASSWORD=<SENHA_FORTE_DEFINIDA_NO_CLOUDPANEL>

   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   SESSION_ENCRYPT=true

   QUEUE_CONNECTION=database
   CACHE_STORE=database
   ```

3. **Instalar dependências e gerar `APP_KEY` inicial:**
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   ```

4. **Compilar os assets de frontend:**
   ```bash
   npm ci
   npm run build
   ```
   *(Em servidores sem Node.js, instale o Node LTS apenas a partir de pacotes oficiais verificados via GPG ou gere `public/build` em pipeline de CI).*

5. **Executar migrações e popular somente tabelas estruturais:**
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=EspecialidadeSeeder --force
   php artisan db:seed --class=UbsSeeder --force
   ```

6. **Provisionar o Administrador Inicial (Interativo e com Senha Oculta):**
   ```bash
   php artisan admin:create
   ```
   - Informe nome, e-mail e digite a senha (a entrada fica oculta no terminal e **não** fica gravada no histórico do shell).
   - O comando jamais sobrescreve ou redefine contas existentes.

7. **Criar link de armazenamento, caches e permissões finais:**
   ```bash
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache

   chmod 600 .env
   chmod -R 775 storage bootstrap/cache
   ```

---

## ⏱️ FASE 4: Agendador de Tarefas (Cron Job)

No CloudPanel, na aba **Cron Jobs** do site (executando sob `<USUARIO_DO_SITE>`), cadastre a execução a cada minuto (`* * * * *`):

```bash
php /home/<USUARIO_DO_SITE>/htdocs/ceodigital.seudominio.gov.br/artisan schedule:run >> /dev/null 2>&1
```

---

## 🔄 FASE 5: Procedimento Seguro de Atualização (Releases Futuras)

Armazene o script de atualização no diretório pessoal do usuário (`/home/<USUARIO_DO_SITE>/deploy.sh`), **fora** da árvore `htdocs/`, com permissão restrita (`chmod 700 ~/deploy.sh`):

```bash
cat << 'EOF' > ~/deploy.sh
#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/home/<USUARIO_DO_SITE>/htdocs/ceodigital.seudominio.gov.br"
BACKUP_DIR="/home/<USUARIO_DO_SITE>/backups"

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

cd "${APP_DIR}"

echo "1. Ativando modo de manutenção..."
php artisan down --retry=60 || true

trap 'php artisan up || true' ERR

echo "2. Atualizando código via Fast-Forward..."
git fetch origin main
git merge --ff-only origin/main

echo "3. Instalando dependências PHP de produção..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "4. Executando migrações pendentes..."
php artisan migrate --force

echo "5. Compilando assets frontend..."
npm ci
npm run build

echo "6. Recarregando caches de configuração, rotas e views..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

chmod 600 .env

echo "7. Retornando aplicação ao ar..."
php artisan up

echo "Deploy concluído com sucesso."
EOF

chmod 700 ~/deploy.sh
```

> [!WARNING]
> Antes de aplicar atualizações que contenham migrações estruturais relevantes, realize sempre um backup prévio do banco MySQL em diretório privado (`chmod 700 ~/backups`), fora do `htdocs/` e fora do repositório Git.
