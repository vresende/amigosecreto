# T12 — Deploy em hospedagem DirectAdmin

**Depende de:** T01–T11
**Objetivo:** publicar a aplicação numa hospedagem compartilhada com DirectAdmin, com fila, agendador, e-mail e banco funcionando, e um processo de deploy repetível.

## Restrições do ambiente
- Sem processos persistentes (Supervisor): a fila é processada pelo scheduler via cron.
- Geralmente não há Node no servidor: os assets são compilados no CI ou localmente.
- O document root padrão é `public_html`: precisa apontar para `public/` do Laravel.
- O banco costuma ser MariaDB: a compatibilidade é garantida pela matriz do CI (T01/03).

## Subtasks

### T12.1 — Preparação no painel
- [ ] Selecionar a versão do PHP (≥ a definida no T01) e as extensões.
- [ ] Criar o banco MySQL/MariaDB e o usuário (privilégios mínimos: tudo no próprio banco).
- [ ] Criar a conta de e-mail remetente (ex.: `nao-responda@dominio`) e configurar SPF, DKIM e DMARC no DNS (essencial para os convites não caírem no spam).
- [ ] Ativar SSL (Let's Encrypt) e forçar HTTPS.
- [ ] Habilitar acesso SSH.

### T12.2 — Estrutura de diretórios no servidor
```
/home/{usuario}/
  apps/amigosecreto/           ← código (releases ou clone git)
  domains/{dominio}/public_html → symlink para apps/amigosecreto/public
```
- [ ] Se não for possível usar symlink: manter `public_html` com o conteúdo de `public/` e ajustar os caminhos de `index.php` (documentar a variante escolhida).
- [ ] `storage/` e `bootstrap/cache/` com permissão de escrita; `php artisan storage:link`.

### T12.3 — Configuração de produção
- [ ] `.env` de produção (fora do git): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `APP_KEY` gerada uma única vez (**guardar backup**: sem ela, os pares criptografados ficam ilegíveis), `DB_*`, `MAIL_MAILER=smtp`, `MAIL_*` da conta criada, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`.
- [ ] Teste `tests/Feature/Config/ProductionConfigTest.php`: com `APP_ENV=production` simulado, um *guard* no `AppServiceProvider` lança exceção se `mail.default` for `log` ou `array` (evita vazar o resultado em log, RN31) ou se `app.debug` for `true`.

### T12.4 — Cron, fila e agendador
- [ ] Cron no DirectAdmin (a cada minuto): `cd /home/{usuario}/apps/amigosecreto && php artisan schedule:run >> /dev/null 2>&1`.
- [ ] `routes/console.php`:
  - `Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')->everyMinute()->withoutOverlapping()`;
  - `Schedule::command('queue:prune-failed --hours=168')->daily()`;
  - `Schedule::command('auth:clear-resets')->everyFifteenMinutes()`;
  - `Schedule::command('model:prune')->daily()` (se houver modelos `Prunable`).
- [ ] Teste `tests/Feature/Console/ScheduleTest.php` verificando os comandos e as frequências registrados.

### T12.5 — Pipeline de deploy
- [ ] Workflow `.github/workflows/deploy.yml`, disparado por tag `v*` ou manualmente, **após o CI verde**:
  1. `composer install --no-dev --optimize-autoloader`;
  2. `npm ci && npm run build`;
  3. empacota (sem `node_modules`, `tests`, `.env`);
  4. envia por SSH/rsync (chave em GitHub Secrets) para `releases/{timestamp}`;
  5. no servidor: link de `.env` e `storage` compartilhados, `php artisan migrate --force`, `optimize` (config/route/view/event cache), troca atômica do symlink `current`, `php artisan queue:restart`;
  6. smoke test: `curl -fsS https://.../up` (health check do Laravel).
- [ ] Rollback documentado: apontar `current` para a release anterior.
- [ ] Alternativa sem SSH (se a hospedagem não liberar): deploy por FTP com `SamKirkland/FTP-Deploy-Action` e migrations via rota protegida **não** é aceitável; nesse caso, rodar as migrations pelo terminal do DirectAdmin. Documentar.

### T12.6 — Operação
- [ ] Backup diário do banco (agendado no DirectAdmin) e backup do `.env`.
- [ ] Página de manutenção (`php artisan down --render="errors::503"` com visual do app).
- [ ] Páginas de erro 403/404/419/500/503 com o visual do app (cobertas por testes de render).
- [ ] `docs/DEPLOY.md` com o passo a passo completo e o checklist pós-deploy:
  - [ ] login e cadastro funcionam;
  - [ ] convite chega na caixa de entrada (não spam);
  - [ ] fila processa (`jobs` esvazia em até 1 min);
  - [ ] `/up` responde 200.

## Critérios de aceite

```gherkin
Cenário: Deploy repetível
  Dado o CI verde na tag "v1.0.0"
  Quando o workflow de deploy roda
  Então a nova release está no ar
  E "/up" responde 200
  E as migrations foram aplicadas

Cenário: E-mails processados pela fila na hospedagem
  Dado que um convite foi criado em produção
  Quando passa 1 minuto
  Então o job foi processado pelo scheduler
  E o convidado recebeu o e-mail

Cenário: Proteção contra configuração insegura
  Dado APP_ENV=production e MAIL_MAILER=log
  Quando a aplicação inicia
  Então uma exceção impede a execução
```

## Testes obrigatórios
- `tests/Feature/Config/ProductionConfigTest.php`
- `tests/Feature/Console/ScheduleTest.php`
- `tests/Feature/ErrorPagesTest.php`
