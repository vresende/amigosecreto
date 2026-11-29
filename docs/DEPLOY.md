# Deploy no DirectAdmin

Guia da tarefa [T12](../specs/tasks/T12-deploy-directadmin.md). Hospedagem compartilhada, PHP 8.3, MySQL.

## 1. Preparação no painel (uma vez)

1. **PHP:** selecione 8.3, com as extensões `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `openssl`, `fileinfo` e `zip`.
2. **Banco:** crie o banco e o usuário MySQL e anote host, nome, usuário e senha.
3. **E-mail:** crie a conta remetente (ex.: `nao-responda@seudominio.com.br`). No DNS, configure **SPF, DKIM e DMARC**. Sem isso os convites caem no spam.
4. **SSL:** ative o Let's Encrypt e force HTTPS.
5. **SSH:** habilite o acesso e cadastre a chave pública usada pelo GitHub Actions.

## 2. Estrutura no servidor (uma vez)

A aplicação roda na **subpasta** `http://viniciusresende.dev.br/amigosecreto`. O código fica **fora** do `public_html`; dentro dele há só uma pasta real com os arquivos públicos.

```
/home/USUARIO/apps/amigosecreto/
  releases/          ← cada deploy cria uma pasta aqui
  shared/.env        ← configuração de produção (fora do git; modelo: .env.production)
  shared/storage/    ← logs, cache e sessões persistentes
  current → releases/<último>
/home/USUARIO/domains/viniciusresende.dev.br/public_html/amigosecreto/
  index.php          ← aponta para apps/amigosecreto/current
  .htaccess, build/, icons/, manifest.webmanifest, sw.js, offline.html
```

```bash
mkdir -p ~/apps/amigosecreto/{releases,shared/storage}
mkdir -p ~/apps/amigosecreto/shared/storage/{app/public,framework/{cache/data,sessions,views},logs}
mkdir -p ~/domains/viniciusresende.dev.br/public_html/amigosecreto
```

> **Por que não usar symlink?** Testado num Apache: com `public_html/amigosecreto` como symlink para `public/`, o `mod_rewrite` responde 403 (`AH00037 Symbolic link not allowed`). Com pasta real e `index.php` ajustado, tudo funciona. O workflow de deploy já copia `public/` e reescreve o `index.php` a cada release.

## 3. `.env` de produção (`shared/.env`)

O arquivo `.env.production`, local e fora do git, já tem os dados reais (banco, e-mail e uma `APP_KEY` nova). Envie esse arquivo para `~/apps/amigosecreto/shared/.env`. Referência dos campos:

```dotenv
APP_NAME="Amigo Secreto"
APP_ENV=production
APP_KEY=            # gere uma vez com `php artisan key:generate --show` e GUARDE UM BACKUP
APP_DEBUG=false
APP_URL=http://viniciusresende.dev.br/amigosecreto   # https:// após ativar o SSL
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_TIMEZONE=America/Sao_Paulo

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=mail.seudominio.com.br
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=nao-responda@seudominio.com.br
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=nao-responda@seudominio.com.br
MAIL_FROM_NAME="Amigo Secreto"
```

> ⚠️ **`APP_KEY`:** sem ela, os pares do sorteio (criptografados) e os links do WhatsApp ficam ilegíveis. Faça backup.
>
> ⚠️ A aplicação **se recusa a iniciar** em produção com `MAIL_MAILER=log`/`array` (vazaria o resultado no log) ou com `APP_DEBUG=true`.

## 4. Cron (fila e agendador)

No DirectAdmin → *Cron Jobs*, a cada minuto:

```
* * * * * cd /home/USUARIO/apps/amigosecreto/current && php artisan schedule:run >> /dev/null 2>&1
```

O agendador processa a fila (`queue:work --stop-when-empty --max-time=55`) a cada minuto, limpa jobs com falha e tokens de senha vencidos.

## 5. Deploy

**Automático (recomendado):** configure os secrets do repositório (`DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_PATH`, `DEPLOY_PUBLIC_PATH`, `APP_URL`) e crie uma tag:

```bash
git tag v1.0.0 && git push origin v1.0.0
```

O workflow `.github/workflows/deploy.yml` compila os assets, envia a release por SSH, roda as migrations, ativa a nova versão de forma atômica (symlink `current`) e faz um smoke test em `/up`.

**Rollback:** aponte `current` para a release anterior:

```bash
cd ~/apps/amigosecreto && ln -sfn releases/<anterior> current && php current/artisan queue:restart
```

**Sem SSH:** gere o pacote localmente (`composer install --no-dev -o && npm ci && npm run build`), envie por FTP e rode as migrations pelo terminal do DirectAdmin. Não crie rotas web para rodar migrations.

## 6. Manutenção

```bash
php artisan down --render="errors::503"   # entra em manutenção
php artisan up
```

Agende o backup diário do banco no DirectAdmin e guarde também o `shared/.env`.

## Checklist pós-deploy

- [ ] `https://seudominio/up` responde 200
- [ ] Login e cadastro funcionam
- [ ] Um convite de teste chega na **caixa de entrada** (não no spam)
- [ ] A tabela `jobs` esvazia em até 1 minuto (cron ativo)
- [ ] O link do WhatsApp abre a tela de convite
