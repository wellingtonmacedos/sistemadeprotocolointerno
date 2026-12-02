# Sistema de Protocolo Interno

Sistema web profissional de **Gestão de Protocolos e Proposições Legislativas** para Câmaras Municipais, em arquitetura **SaaS multi-Câmaras** (banco compartilhado com isolamento lógico por `institution_id`).

## Stack

- PHP 8.3+ / Laravel 12
- MySQL 8 (produção) · SQLite (desenvolvimento local)
- Blade + Tailwind CSS v4 (Vite)
- RBAC (perfis e permissões), Laravel Storage privado, DomPDF, filas com driver `database`

## Requisitos

- PHP >= 8.2 com extensões: `pdo_mysql`, `zip`, `mbstring`, `openssl`, `fileinfo`, `gd` (ou `imagick`)
- Composer 2
- Node.js 18+ (apenas para build dos assets)
- MySQL 8 (produção)

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install && npm run build
php artisan migrate --seed --force   # defina SUPER_ADMIN_PASSWORD no .env antes de rodar
```

### Variáveis essenciais (.env)

```env
APP_NAME="Sistema de Protocolo Interno"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio.com.br
APP_TIMEZONE=America/Fortaleza
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=protocolo
DB_USERNAME=usuario
DB_PASSWORD=senha

QUEUE_CONNECTION=database
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
FILESYSTEM_DISK=local

LOG_STACK=daily
LOG_LEVEL=info
LOG_DAILY_DAYS=30

# Proxies confiáveis (Nginx/balanceador). Use "*" quando o proxy for controlado.
TRUSTED_PROXIES=*

# Credenciais do Super Admin criado pelo seeder (obrigatórias).
SUPER_ADMIN_EMAIL=superadmin@protocolo.local
SUPER_ADMIN_PASSWORD=uma-senha-forte

# Limite de upload de anexos (KB); deve caber em upload_max_filesize/post_max_size do php.ini.
PROTOCOLO_MAX_UPLOAD_KB=10240

# Chave dedicada (AES-256-GCM) para criptografar os backups. Gere com:
#   php artisan key:generate --show
# Se ficar vazia, a chave é derivada da APP_KEY (compatível com backups antigos).
# Guarde este valor em local seguro: sem ele os backups são irrecuperáveis.
BACKUP_ENCRYPTION_KEY=
```

> O disco `local` mantém anexos e backups **fora da pasta pública** (`storage/app/private`).
> Ajuste `upload_max_filesize` e `post_max_size` no `php.ini` para um valor compatível com `PROTOCOLO_MAX_UPLOAD_KB`.

### Credenciais iniciais

- Super Admin: criado pelo seeder a partir de `SUPER_ADMIN_EMAIL` / `SUPER_ADMIN_PASSWORD`. Se `SUPER_ADMIN_PASSWORD` não for definida, o seeder **não** cria o usuário.
- Ambiente local (`APP_ENV=local`) cria também a "Câmara Demo" com usuários de teste.

> Defina uma senha forte em `SUPER_ADMIN_PASSWORD` e altere-a após o primeiro acesso.

## Recuperação de senha

A tela de login tem o link **Esqueci minha senha** (`/esqueci-senha`). O fluxo usa o broker
de senhas do Laravel (tabela `password_reset_tokens`, link válido por 60 minutos) e envia um
e-mail com o link de redefinição.

Para que os e-mails sejam entregues, configure um SMTP real no `.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.seu-provedor.com
MAIL_PORT=587
MAIL_USERNAME=usuario@dominio.com
MAIL_PASSWORD=senha
MAIL_FROM_ADDRESS="nao-responda@dominio.com"
MAIL_FROM_NAME="${APP_NAME}"
```

> Em desenvolvimento, `MAIL_MAILER=log` grava o e-mail em `storage/logs/laravel.log` em vez de enviá-lo.

## Agendador (Cron)

O backup automático depende do Scheduler. Adicione ao Cron:

```cron
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

O comando `php artisan backup:run` gera, de hora em hora, os backups das Câmaras cuja configuração estiver no horário/frequência definidos. Use `--force` para execução manual imediata.

## Implantação

O passo a passo completo está em **[docs/DEPLOY.md](docs/DEPLOY.md)**, com arquivos de exemplo em [`deploy/`](deploy).

### cPanel (hospedagem compartilhada)

O passo a passo completo (MySQL, Document Root, cron e backups) está em
**[docs/DEPLOY.md § cPanel](docs/DEPLOY.md#2-cpanel-php-nativo--mysql)**. Resumo:

1. Envie o projeto para uma pasta **fora** de `public_html` (ex.: `/home/usuario/protocolo`) e aponte o domínio/subdomínio para `protocolo/public`.
2. Ajuste o `.env` (MySQL do cPanel, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`, `BACKUP_ENCRYPTION_KEY`, `SUPER_ADMIN_PASSWORD`). Deixe `TRUSTED_PROXIES` **vazio** no cPanel comum.
3. Compile os assets localmente (`npm ci && npm run build`) e envie; instale as dependências com `composer install --no-dev --optimize-autoloader`.
4. Pelo Terminal do cPanel:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=RolePermissionSeeder --force
   php artisan db:seed --class=SuperAdminSeeder --force
   php artisan optimize        # config + routes + views
   ```
5. Ajuste permissões de escrita em `storage/` e `bootstrap/cache/`.
6. Configure **uma** tarefa cron por minuto: `php artisan schedule:run`.

### VPS (Ubuntu + Nginx)

- Use os modelos [`deploy/nginx.conf.example`](deploy/nginx.conf.example) e [`deploy/supervisor.conf.example`](deploy/supervisor.conf.example).
- HTTPS é obrigatório (os cookies de sessão são `secure` em produção). Use Let's Encrypt.
- Rode `php artisan optimize` após cada deploy.

### Monitoramento

- `GET /up` retorna `200` quando a aplicação e o banco respondem; `500` quando o banco está indisponível — use em monitoramento/balanceador.
- Logs diários em `storage/logs/laravel-AAAA-MM-DD.log` (canal `daily`).

## Testes

### Unidade e integração

```bash
php artisan test
php artisan test --filter=ProtocolFlowTest   # apenas um arquivo
```

No CI (GitHub Actions), a suíte roda com cobertura de código habilitada (`.github/workflows/tests.yml`).

### Navegador (E2E) com Laravel Dusk

Os testes E2E abrem um navegador real (Chrome) contra a aplicação **em execução** e usam os
dados de demonstração. Requisitos: Google Chrome instalado e o ChromeDriver compatível:

```bash
php artisan dusk:install        # instala o scaffold (uma vez) e o ChromeDriver
# ou, apenas para atualizar o driver:
php artisan dusk:chrome-driver --detect
```

Roteiro:

1. Prepare a base de dados local (cria a "Câmara Demo" com usuários de teste):

```bash
php artisan migrate --seed
```

2. Suba o servidor em `http://127.0.0.1:8000` — deve coincidir com o `APP_URL` do `.env`:

```bash
php artisan serve --port=8000
```

3. Em outro terminal, execute os testes:

```bash
php artisan dusk
```

> O Dusk **não** inicia o servidor: sem a aplicação no ar, os testes falham por conexão recusada.
> As capturas de tela das falhas são salvas em `tests/Browser/screenshots`.

## Manutenção

```bash
php artisan migrate --force        # aplicar migrations
php artisan config:cache           # cachear configuração
php artisan queue:work             # processar filas
```

## Backup e Restauração

Disponível na **Central de Backup** do painel:

- Backup por **Câmara** ou da **Plataforma** (todas as Câmaras), com manifesto e hash SHA-256.
- Geração manual, automática (Scheduler) e restauração a partir de arquivo `.zip`.
- Arquivos armazenados em `storage/app/private/backups` (fora da área pública).

Os backups são criptografados com **AES-256-GCM** usando `BACKUP_ENCRYPTION_KEY`. Quando essa
variável não é definida, a chave é derivada da `APP_KEY` (compatível com backups antigos) —
defina `BACKUP_ENCRYPTION_KEY` para poder rotacionar a `APP_KEY` sem invalidar os backups.

---

Desenvolvido por **W-Tech Solutions**.
