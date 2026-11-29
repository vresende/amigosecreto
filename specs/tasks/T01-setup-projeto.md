# T01 — Setup do projeto e ferramentas de qualidade

**Depende de:** —
**Objetivo:** deixar o repositório pronto para desenvolver com a stack definida, com o pipeline de qualidade (100% de cobertura de linhas e de tipos) funcionando desde o primeiro commit.

## Subtasks

### T01.1 — Pré-requisitos e decisão de versões
- [x] Hospedagem definida: DirectAdmin, **PHP 8.3** (confirmado em 2026-11-29).
- [ ] Repositório: `git@github.com:vresende/amigosecreto.git`.
- [ ] Confirmar no painel do DirectAdmin: extensões (`pdo_mysql`, `mbstring`, `intl`, `bcmath`, `openssl`, `fileinfo`), versão de MySQL/MariaDB, acesso SSH, Composer e cron.
- [ ] Registrar as versões em `specs/01-arquitetura.md` (tabela Stack).
- [ ] Instalar localmente: MySQL 8 (DBngin/Herd/Docker), PCOV, Node LTS.

**Entrega:** versões anotadas no spec.

### T01.2 — Projeto Laravel
- [ ] `composer create-project laravel/laravel .` (sem starter kit).
- [ ] `git init`, `.gitignore` revisado, primeiro commit.
- [ ] `.env.example` com MySQL, `APP_LOCALE=pt_BR`, `APP_FALLBACK_LOCALE=pt_BR`, `APP_FAKER_LOCALE=pt_BR`, `APP_TIMEZONE=America/Sao_Paulo`, `QUEUE_CONNECTION=database`, `MAIL_MAILER=smtp`.
- [ ] Fixar `config.platform.php` em `"8.3.0"` no `composer.json`, para que o Composer resolva dependências compatíveis com o servidor mesmo rodando PHP 8.5 localmente.
- [ ] `phpstan.neon` com `phpVersion: 80300` e Rector com `LevelSetList::UP_TO_PHP_83`, para impedir sintaxe de 8.4+.
- [ ] Confirmar que as versões instaladas de Laravel, Livewire, TallStackUI e Pest suportam PHP 8.3; se a última versão de algum exigir 8.4+, usar a última compatível e registrar aqui.
- [ ] Traduções pt-BR de validação/auth/senhas (`lang/pt_BR`, pacote `lucascudo/laravel-pt-br-localization` ou arquivos próprios).
- [ ] Remover a rota e a view `welcome` padrão.

### T01.3 — Front-end
- [ ] Livewire (última estável) e configuração (`config/livewire.php`: layout padrão `layouts.app`, `navigate.show_progress_bar`).
- [ ] TallStackUI instalado e configurado (prefixo de componentes `ts-` para não colidir com os nossos `x-app.*`).
- [ ] Tailwind CSS v4 via Vite, com a fonte Public Sans.
- [ ] Alpine vem pelo Livewire: **não** instalar separado.
- [ ] `npm run build` funcionando.

### T01.4 — Ferramentas de qualidade
- [ ] Pest (última versão) + `pest-plugin-laravel`, `pest-plugin-livewire`, `pest-plugin-type-coverage`, `pest-plugin-browser`, arch (nativo).
- [ ] Remover PHPUnit tests de exemplo; criar suites `Arch`, `Unit`, `Feature`, `Browser` em `phpunit.xml`.
- [ ] `phpunit.xml`: `<source>` incluindo `app/`, com MySQL de teste e `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`.
- [ ] Larastan nível `max` (`phpstan.neon`, sem baseline).
- [ ] Pint com `pint.json` (preset laravel + `declare_strict_types`, `final_class`, `strict_comparison`, `fully_qualified_strict_types`, `ordered_imports`).
- [ ] Rector com `rector-laravel` (sets: PHP da versão alvo, code quality, dead code, type declarations).
- [ ] Scripts do `composer.json` conforme `03-qualidade-testes.md` §2.
- [ ] Playwright instalado (`npm i -D playwright && npx playwright install chromium`).

### T01.5 — Ajustes de base do Laravel
- [ ] `AppServiceProvider::boot()`: `Model::shouldBeStrict(! app()->isProduction())`, `Model::automaticallyEagerLoadRelationships()` se disponível, `DB::prohibitDestructiveCommands(app()->isProduction())`, `Date::use(CarbonImmutable::class)`, `Password::defaults()` (RN02), `URL::forceHttps()` em produção.
- [ ] Middleware de cabeçalhos de segurança (ver 01 §7).
- [ ] Testes cobrindo o provider e o middleware (o código de base também entra nos 100%).

### T01.5b — Ambiente Docker local (adicionado a pedido)
- [x] `docker-compose.yml`: app (PHP 8.3, servidor embutido), worker da fila, build de assets (Node 22), MySQL 8 e Mailpit.
- [x] O banco de teste `amigosecreto_test` é criado por `docker/mysql/init.sql`.

### T01.6 — CI
- [ ] `.github/workflows/ci.yml` conforme `03-qualidade-testes.md` §6.
- [ ] Badge de status no `README.md` do projeto.

## Critérios de aceite

```gherkin
Cenário: Pipeline verde em projeto recém-criado
  Dado um clone novo do repositório com .env configurado
  Quando executo "composer install && npm ci && npm run build && composer test"
  Então todas as etapas passam
  E a cobertura de linhas e a de tipos são 100%

Cenário: Cabeçalhos de segurança
  Quando faço uma requisição GET para "/entrar"
  Então a resposta contém "X-Frame-Options: DENY"
  E contém "X-Content-Type-Options: nosniff"
  E contém "Referrer-Policy: strict-origin-when-cross-origin"
```

## Testes obrigatórios
- `tests/Feature/SecurityHeadersTest.php`
- `tests/Unit/Providers/AppServiceProviderTest.php` (strict mode fora de produção, defaults de senha)
- `tests/Arch/PresetsTest.php` (presets php/security/laravel e strict types)
