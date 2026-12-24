# Guia de Implantação

Este documento cobre a publicação do **Sistema de Protocolo Interno** em **VPS** (Nginx + PHP-FPM + MySQL)
e em **cPanel** (SQLite/PHP nativo). Os arquivos de exemplo estão em [`deploy/`](../deploy).

## Pré-requisitos

- PHP 8.2+ com as extensões: `pdo`, `pdo_mysql` ou `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd` ou `imagick` (PDFs com imagem)
- Composer 2
- Node.js 20+ (apenas para compilar os assets no deploy)
- MySQL 8 ou MariaDB (VPS) / SQLite (cPanel)
- HTTPS com certificado válido (obrigatório: cookies de sessão são `secure` em produção)

## 1. VPS (Nginx + PHP-FPM + MySQL)

```bash
# Código
cd /var/www
git clone https://github.com/wellingtonmacedos/sistemadeprotocolointerno.git protocolo
cd protocolo

# Dependências e assets
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# Ambiente
cp .env.example .env
php artisan key:generate
# Edite o .env: APP_URL, APP_ENV=production, APP_DEBUG=false,
# DB_*, MAIL_*, TRUSTED_PROXIES, SUPER_ADMIN_PASSWORD, PROTOCOLO_MAX_UPLOAD_KB
# e BACKUP_ENCRYPTION_KEY (chave dedicada dos backups; gere com `php artisan key:generate --show`)

# Banco
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force   # perfis e permissões
php artisan db:seed --class=SuperAdminSeeder --force       # exige SUPER_ADMIN_PASSWORD no .env

# Caches de produção
php artisan optimize        # config + routes + views

# Permissões
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

Nginx: use [`deploy/nginx.conf.example`](../deploy/nginx.conf.example).
Ajuste `client_max_body_size` para um valor maior que `PROTOCOLO_MAX_UPLOAD_KB`.

> `upload_max_filesize` e `post_max_size` do `php.ini` também devem comportar o limite de anexos.

### Fila e agendador

```bash
# Worker de fila (Supervisor)
cp deploy/supervisor.conf.example /etc/supervisor/conf.d/protocolo-worker.conf
supervisorctl reread && supervisorctl update

# Agendador (cron a cada minuto) — executa backups e processa a fila
crontab -e
* * * * * cd /var/www/protocolo && php artisan schedule:run >> /dev/null 2>&1
```

## 2. cPanel (PHP nativo + MySQL)

Cenário padrão: **PHP nativo com MySQL** e o domínio/subdomínio apontando para a pasta `public`
(Document Root editável). Os anexos e backups ficam no disco privado `local`
(`storage/app/private`), fora da área pública — não é necessário `storage:link`.

### 2.1 Pré-requisitos

- **PHP 8.2+** selecionado no *MultiPHP Manager*, com as extensões: `pdo_mysql`, `mbstring`,
  `openssl`, **`fileinfo`**, `zip`, `gd`.
  - **`fileinfo` é obrigatória**: o Laravel usa `finfo` para detectar o MIME dos uploads
    (anexos, logos e envio/restauração de backup). Sem ela, `UploadedFile::getMimeType()`
    lança exceção e os uploads falham. Habilite em *Select PHP Version → Extensions*; se não
    aparecer na lista, solicite ao host — é uma extensão padrão do PHP.
  - `intl` e `imagick` **não são usadas** pelo sistema — opcionais.
- `proc_open`/`exec` **habilitados** — usados pelo agendador e pelo dump/restauração do MySQL
  (verifique em *Select PHP Version → Options* ou por `phpinfo()`).
- **Terminal (ou SSH)** do cPanel. Sem Terminal, é possível executar os comandos por uma tarefa
  cron pontual (rode `artisan`, veja 2.6).
- `composer` (normalmente disponível no Terminal). Caso contrário, envie a pasta `vendor` já
  instalada.
- **Assets compilados localmente** — o cPanel não tem Node.js.

### 2.2 Estrutura de diretórios

Mantenha o projeto **fora** de `public_html` e aponte o domínio para `public`:

```
/home/USUARIO/protocolo/          ← projeto Laravel (não exposto)
/home/USUARIO/protocolo/public/   ← Document Root do domínio/subdomínio
```

Em *Domains → (domínio/subdomínio) → Manage → **Document Root***, informe
`/home/USUARIO/protocolo/public`.

### 2.3 Preparo e envio dos arquivos

Compile no ambiente local antes de enviar (evita precisar de Node/Composer no host):

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

Envie o projeto por *File Manager* (envie um `.zip` e extraia) ou por `git clone` no Terminal.
Não é necessário enviar `node_modules` nem `tests`.

### 2.4 Banco de dados (MySQL)

Em *MySQL Databases*: crie o banco e o usuário e adicione o usuário ao banco com
**ALL PRIVILEGES**. Em cPanel os nomes são prefixados com a conta (ex.: `usuario_protocolo`).

### 2.5 Arquivo `.env`

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio.com.br
APP_TIMEZONE=America/Fortaleza
APP_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=usuario_protocolo
DB_USERNAME=usuario_protocolo
DB_PASSWORD=senha-do-banco

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

LOG_STACK=daily
LOG_DAILY_DAYS=30

# cPanel (Apache/LiteSpeed) não fica atrás de proxy: deixe vazio.
TRUSTED_PROXIES=

PROTOCOLO_MAX_UPLOAD_KB=10240
BACKUP_ENCRYPTION_KEY=
SUPER_ADMIN_EMAIL=superadmin@seu-dominio.com.br
SUPER_ADMIN_PASSWORD=uma-senha-forte

# Só informe se o backup MySQL acusar "mysqldump não disponível":
# PROTOCOLO_MYSQLDUMP_BIN=/usr/bin/mysqldump
# PROTOCOLO_MYSQL_BIN=/usr/bin/mysql
```

Gere as chaves:

```bash
php artisan key:generate
php artisan key:generate --show   # copie a saída para BACKUP_ENCRYPTION_KEY
```

> Mantenha `TRUSTED_PROXIES` **vazio** no cPanel comum. Use `*` somente quando houver um
> proxy/balanceador controlado à frente, para não permitir falsificação de IP/HTTPS.

### 2.6 Migração e semeadura

No Terminal do cPanel:

```bash
cd /home/USUARIO/protocolo
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force   # perfis e permissões
php artisan db:seed --class=SuperAdminSeeder --force       # exige SUPER_ADMIN_PASSWORD no .env
php artisan optimize                                       # config + routes + views
```

**Sem Terminal:** use uma tarefa cron pontual (*Cron Jobs* → *Add New Cron Job*), agendada para o
próximo minuto, e **remova-a logo depois**. É um único comando (uma linha):

```
cd $HOME/protocolo && /opt/cpanel/ea-php82/root/usr/bin/php artisan migrate --force >> storage/logs/deploy.log 2>&1 && /opt/cpanel/ea-php82/root/usr/bin/php artisan db:seed --class=RolePermissionSeeder --force >> storage/logs/deploy.log 2>&1 && /opt/cpanel/ea-php82/root/usr/bin/php artisan db:seed --class=SuperAdminSeeder --force >> storage/logs/deploy.log 2>&1 && /opt/cpanel/ea-php82/root/usr/bin/php artisan optimize >> storage/logs/deploy.log 2>&1
```

Acompanhe o resultado em `storage/logs/deploy.log` (o cPanel também envia a saída do cron por
e-mail). Se `$HOME` não for interpretado, troque por `/home/SEU_USUARIO`.

### 2.7 Permissões

```bash
chmod -R 755 storage bootstrap/cache
```

No cPanel o PHP normalmente roda como o próprio usuário da conta, então `755` costuma bastar;
se o host usar outro usuário de PHP, use `775`.

### 2.8 Agendador (Cron)

Em *Cron Jobs*, crie **uma** tarefa por minuto. Use o caminho do PHP CLI do EA PHP 8.2
(`/opt/cpanel/ea-php82/root/usr/bin/php`); varia entre hosts (`/usr/local/bin/php`, `/usr/bin/php`,
`ea-php82`, …):

```
* * * * * /opt/cpanel/ea-php82/root/usr/bin/php /home/USUARIO/protocolo/artisan schedule:run >> /dev/null 2>&1
```

Isso processa a fila (`queue:work --stop-when-empty`, a cada minuto) e dispara o backup horário
(`backup:run`).

> Em cPanel não há Supervisor: a fila é processada pelo agendador.
> Se `proc_open` estiver **bloqueado**, o agendador não consegue invocar comandos — nesse caso
> crie tarefas cron diretas:
> `... artisan queue:work --stop-when-empty --max-time=280` (a cada minuto) e
> `... artisan backup:run` (a cada hora).

### 2.9 HTTPS

Ative o **AutoSSL** (*SSL/TLS Status*) e acesse sempre por `https://`. Com
`SESSION_SECURE_COOKIE=true`, o login **não persiste por HTTP**.

### 2.10 Backups em cPanel (MySQL)

- O dump usa **`mysqldump`** (`--single-transaction`) e a restauração usa o cliente **`mysql`**;
  ambos exigem `proc_open` habilitado e os binários acessíveis (ajuste `PROTOCOLO_MYSQLDUMP_BIN`
  / `PROTOCOLO_MYSQL_BIN` — ver 2.5).
- A **restauração da plataforma** (banco inteiro) funciona normalmente.
- A **restauração por Câmara** cria um banco temporário (`CREATE DATABASE`) — privilégio
  normalmente **indisponível** em cPanel. Nesse cenário, use a restauração da plataforma ou o
  **Backup Wizard / phpMyAdmin** do cPanel para cópia manual do banco.

### 2.11 API de integração (sistema de gabinete)

A API REST usa o pacote **Laravel Sanctum** (já declarado no `composer.json`). Após subir os
arquivos, rode `composer install --no-dev --optimize-autoloader` e `php artisan migrate --force`
(cria a tabela `personal_access_tokens`). Depois, emita um token para o usuário do gabinete:

```bash
php artisan api:token gabinete@camara.gov.br --name="Sistema de Gabinete"
```

O token é exibido **uma única vez** e autentica as rotas `/api/propositions`. O usuário do token
precisa estar vinculado a uma Câmara e a um vereador. Detalhes de uso em
[MANUAL.md §15](MANUAL.md#15-integração-com-o-sistema-de-gabinete-api).

## 3. Monitoramento

- **Health check:** `GET /up`
  Retorna `200 OK` quando a aplicação responde e a conexão com o banco está saudável;
  retorna `500` quando o banco está indisponível. Use-o no UptimeRobot, no balanceador ou em um cron:
  `curl -fsS https://seu-dominio/up || echo "sistema fora do ar"`
- **Logs:** `storage/logs/laravel-AAAA-MM-DD.log` (canal `daily`, retenção de `LOG_DAILY_DAYS` dias).
- **Backups:** gerados pelo agendador e gerenciáveis em *Central de Backup* (`/backups`).

## 4. Checklist de go-live

- [ ] `APP_ENV=production` e `APP_DEBUG=false`
- [ ] `APP_KEY` gerada e **guardada em local seguro**
- [ ] `BACKUP_ENCRYPTION_KEY` definida e guardada em local seguro (os backups são criptografados com ela; sem ela são irrecuperáveis)
- [ ] HTTPS ativo e `SESSION_SECURE_COOKIE=true`
- [ ] `TRUSTED_PROXIES` configurado (se houver proxy/balanceador)
- [ ] `SUPER_ADMIN_PASSWORD` forte e senha alterada após o primeiro acesso
- [ ] SMTP testado (fluxo "Esqueci minha senha")
- [ ] Cron do agendador ativo e fila processando
- [ ] `php artisan optimize` executado após cada deploy
- [ ] Permissões de `storage` e `bootstrap/cache` aplicadas
- [ ] (Se usar a API) `composer install`, `migrate` e token emitido (`php artisan api:token`)

## 5. Atualizações e rollback

```bash
# Atualização
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize

# Rollback do código
git checkout <commit-anterior>
php artisan optimize
```

> Migrações são incrementais e não destrutivas. Antes de restaurar um backup pela
> interface, o sistema cria automaticamente um snapshot do estado atual.
