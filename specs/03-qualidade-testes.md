# 03 — Qualidade e testes

## 1. Metas obrigatórias

| Métrica | Meta | Comando |
|---------|------|---------|
| Cobertura de linhas (PHP de `app/`) | **100%** | `pest --coverage --min=100` |
| Cobertura de tipos | **100%** | `pest --type-coverage --min=100` |
| Análise estática | Larastan nível `max`, zero erros, **sem baseline** | `phpstan analyse` |
| Estilo | Pint (preset `laravel` + regras estritas, abaixo) | `pint --test` |
| Refatoração | Rector sem sugestões pendentes | `rector --dry-run` |
| Comportamento | 1 teste por cenário Gherkin dos specs | `pest --testsuite=Browser` |

Driver de cobertura: **PCOV** local e no CI (mais rápido que Xdebug).

## 2. Scripts do `composer.json`

```json
"scripts": {
    "lint": ["pint --test", "rector --dry-run", "phpstan analyse --memory-limit=1G"],
    "fix": ["rector", "pint"],
    "test:arch": "pest --testsuite=Arch",
    "test:unit": "pest --testsuite=Unit",
    "test:feature": "pest --testsuite=Feature --parallel",
    "test:browser": "pest --testsuite=Browser",
    "test:types": "pest --type-coverage --min=100",
    "test:coverage": "pest --testsuite=Arch,Unit,Feature --coverage --min=100 --parallel",
    "test": ["@lint", "@test:types", "@test:coverage", "@test:browser"]
}
```

> A cobertura de 100% é medida com Arch + Unit + Feature. Os testes de Browser validam o comportamento ponta a ponta e não entram na conta de cobertura (são lentos e rodam em processo separado).

## 3. Camadas de teste

### 3.1 Arquitetura (`tests/Arch`)
- `arch()->preset()->php()`, `->security()`, `->laravel()`.
- `declare(strict_types=1)` em todo `app/`.
- Actions: `final`, `readonly`, sufixo-free (nome verbo+substantivo), só método público `handle`, não usam `Illuminate\Http\Request`, `auth()`, `request()`, `session()`.
- DTOs em `App\Data`: `final readonly`.
- Enums em `App\Enums`: backed enums string.
- Exceções de domínio estendem `App\Exceptions\Domain\DomainException`.
- Livewire: componentes em `App\Livewire` estendem `Livewire\Component`; **não** chamam `->save()`, `->create()`, `->update()`, `->delete()` de Eloquent (escrita só via Actions). Verificação: `expect('App\Livewire')->not->toUse([...])` para os helpers de escrita ou teste customizado por varredura de tokens.
- Modelos: `final`, sem `$guarded = []` (usar `$fillable` explícito ou `Model::unguard` proibido), com `casts()` tipado.
- Proibido: `dd`, `dump`, `ray`, `var_dump`, `env()` fora de `config/`.
- Sigilo: apenas `App\Actions\Draw`, `App\Livewire\Draw\MySecretFriend`, `App\Mail\SecretFriendDrawnMail`, `App\Models` e `App\Policies` podem depender de `App\Models\Assignment`.

### 3.2 Unidade (`tests/Unit`)
Lógica pura, sem HTTP. Banco só quando a Action persiste (usar `RefreshDatabase`), mas sem montar telas.
- **Actions**: todos os caminhos felizes e todas as exceções.
- `GenerateAssignments`: testes de propriedade (ver T08) com 1.000 iterações para tamanhos de 3 a 50.
- Enums: `label()`, `color()`, `canTransitionTo()` para todas as combinações (datasets).
- `Support\Money`: conversões e formatação, com datasets de borda.
- Modelos: casts, mutators (e-mail minúsculo), relacionamentos e escopos.

### 3.3 Feature (`tests/Feature`)
Integração com HTTP e Livewire.
- Componentes Livewire com `Livewire::test()` / `livewire()` do plugin: render, validação de cada campo (datasets de inválidos), autorização (403 para quem não pode), chamada correta da Action e efeitos (redirect, toast, eventos).
- Rotas: middleware (guest/auth/verified), policies e throttle.
- Mail: `Mail::fake()` e asserts de conteúdo do Mailable renderizado (`assertSeeInHtml`, `assertHasTo`).
- Fila: `Queue::fake()` para garantir o enfileiramento e `afterCommit`.
- Policies: matriz completa com datasets (papel × status × ability).

### 3.4 Comportamento (`tests/Browser`)
Pest Browser (Playwright), viewport mobile (`->on()->mobile()`, iPhone 14 por padrão), tema claro e escuro nos fluxos principais.
- Cada cenário Gherkin dos specs vira um `it()` com o mesmo título.
- Asserts de UX: `assertNoJavaScriptErrors()`, `assertNoConsoleLogs()`, smoke de acessibilidade (`assertNoAccessibilityIssues()`, quando disponível) nas telas principais.
- Mail no browser test: driver `array` e leitura do Mailable para pegar o link do convite.

## 4. Convenções de escrita

```php
<?php

declare(strict_types=1);

use App\Actions\Draw\GenerateAssignments;

describe('GenerateAssignments', function (): void {
    it('RN29: never assigns a participant to themselves', function (int $size): void {
        // ...
    })->with(range(3, 50));
});
```

- Títulos de teste em inglês, prefixados com o ID da regra quando aplicável (`RN29:`). Cenários de browser usam o título em português do Gherkin.
- Factories com estados expressivos: `Group::factory()->drawn()`, `->cancelled()`, `->withParticipants(5)`, `Participant::factory()->withWishlist(3)`, `Invitation::factory()->pending()`.
- Helpers globais em `tests/Pest.php`: `actingAsOwner()`, `createReadyGroup(int $participants = 3)`.
- Sem `sleep`; datas controladas com `$this->travelTo()`.
- Aleatoriedade: `Random\Randomizer` injetado; nos testes, `new Randomizer(new Mt19937(seed))` para ter determinismo.

## 5. Banco nos testes

- **MySQL 8** em `testing` (banco `amigosecreto_test`) para paridade com a produção. Local: container MySQL na porta 3307 (padrão do `phpunit.xml`) ou o MySQL do `docker compose` (rodando `docker compose exec app php vendor/bin/pest`).
- O `phpunit.xml` força `APP_ENV`, `DB_DATABASE`, `MAIL_MAILER`, `QUEUE_CONNECTION` etc. como `<env>` **e** `<server>` com `force="true"`. Sem isso, as variáveis do container venceriam e os testes rodariam no banco de desenvolvimento, porque o Laravel lê `$_SERVER` antes de `$_ENV`.
- CI roda uma matriz com `mysql:8.0` e `mariadb:10.6` (o DirectAdmin costuma usar MariaDB).
- `RefreshDatabase` e `--parallel` (um banco por processo, criado pelo Laravel).

## 6. CI (GitHub Actions)

`.github/workflows/ci.yml`, em todo push e PR:
1. Setup PHP (versão de produção) com PCOV, extensões `pdo_mysql`, `intl`, `bcmath`.
2. Services: MySQL/MariaDB (matriz).
3. `composer install`, `npm ci && npm run build`.
4. `composer lint`.
5. `composer test:types`.
6. `composer test:coverage` (falha se < 100%).
7. `npx playwright install --with-deps chromium` e `composer test:browser`.
8. Upload de screenshots dos testes de browser que falharem como artefato.

## 7. Mutation testing (recomendado, não bloqueante)

`pest --mutate --everything --min=90` semanalmente para as Actions de `Draw` e `Invitations`, que são as partes mais críticas. 100% de cobertura de linhas não garante asserts bons; o mutation testing mede isso.
