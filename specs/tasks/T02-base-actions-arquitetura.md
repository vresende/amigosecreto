# T02 — Base de Actions, DTOs, enums, modelos e testes de arquitetura

**Depende de:** T01
**Objetivo:** criar a fundação do domínio (migrations, modelos, factories, enums, exceções, policies vazias) e as regras de arquitetura que impõem o padrão de Actions.

## Subtasks

### T02.1 — Migrations
- [ ] `users` (ajustar a padrão: `name` 120, `email` 191).
- [ ] `groups`, `participants`, `invitations`, `wishlist_items`, `assignments` exatamente como em `01-arquitetura.md` §4 (FKs, índices, únicos).
- [ ] `jobs`, `failed_jobs`, `job_batches`, `cache`, `sessions` (driver `database`).
- [ ] Rodar em MySQL 8 e MariaDB 10.6 (CI).

### T02.2 — Enums
- [ ] `GroupStatus` com `label()`, `color()` (cor semântica do design system) e `canTransitionTo()` (RN08).
- [ ] `InvitationStatus` e `NotificationStatus` com `label()` e `color()`.

**Testes:** `tests/Unit/Enums/*` com dataset de todas as combinações de transição.

### T02.3 — Modelos
- [ ] `User`, `Group`, `Participant`, `Invitation`, `WishlistItem`, `Assignment` — `final`, `$fillable` explícito, `casts()` tipado, relacionamentos com generics no PHPDoc (`@return HasMany<Participant, $this>`), para o Larastan e a cobertura de tipos.
- [ ] Trait `HasUlidRouteKey` (gera `ulid` no `creating` e define `getRouteKeyName()`).
- [ ] Mutator de e-mail minúsculo e sem espaços em `User` e `Invitation` (RN01).
- [ ] `Assignment::receiver_participant_id` com cast `encrypted` + acessor `receiver()`.
- [ ] Escopos: `Group::ownedBy(User)`, `Group::visibleTo(User)` (owner ou participante), `Group::open()`, `Invitation::pending()`.
- [ ] Helpers em `Group`: `isOwnedBy(User)`, `participantFor(User): ?Participant`, `hasParticipant(User)`.

**Testes:** `tests/Unit/Models/*` (casts, mutators, relacionamentos, escopos, `receiver()`, ULID como route key, valor criptografado no banco ≠ valor lido).

### T02.4 — Factories e helpers de teste
- [ ] Factories com estados: `Group::factory()->open()|drawn()|cancelled()|withParticipants(int)|ownerParticipates()`, `Participant::factory()->withWishlist(int)`, `Invitation::factory()->pending()|accepted()|revoked()`, `User::factory()->unverified()`.
- [ ] Helpers em `tests/Pest.php`: `createReadyGroup(int $participants = 3): Group` (grupo `open` com N participantes de listas completas, owner incluso).

### T02.5 — Exceções de domínio
- [ ] `App\Exceptions\Domain\DomainException` (abstrata, estende `\DomainException`).
- [ ] `GroupException`, `InvitationException`, `WishlistException`, `DrawException`, com construtores nomeados (criados nas tarefas seguintes, conforme a necessidade).

### T02.6 — Suporte
- [ ] `App\Support\Money`: `toCents(string $brl): int` (aceita `"1.234,56"`, `"1234,56"`, `"1234.56"`), `format(int $cents): string` (`R$ 1.234,56`), `range(int $min, int $max): string` (`R$ 50,00 a R$ 100,00`).

**Testes:** dataset de bordas (zero, centavos, milhar, entrada inválida lança `InvalidArgumentException`).

### T02.7 — Testes de arquitetura
- [ ] Implementar todas as regras listadas em `03-qualidade-testes.md` §3.1.
- [ ] Teste de arquitetura de sigilo (quem pode depender de `Assignment`).
- [ ] Action de exemplo **não** fica no código: as regras são validadas com as Actions reais a partir do T04. Até lá, os testes de arch passam com os namespaces vazios.

## Critérios de aceite

```gherkin
Cenário: Esquema completo
  Quando executo "php artisan migrate:fresh" em MySQL 8 e em MariaDB 10.6
  Então todas as tabelas de 01-arquitetura §4 existem com seus índices e únicos

Cenário: Pares criptografados
  Dado um Assignment com receiver_participant_id = 42
  Quando leio a coluna diretamente no banco
  Então o valor não contém "42" em texto puro
  E pelo modelo o valor lido é 42
```

## Testes obrigatórios
- `tests/Unit/Enums/GroupStatusTest.php`, `InvitationStatusTest.php`, `NotificationStatusTest.php`
- `tests/Unit/Models/{User,Group,Participant,Invitation,WishlistItem,Assignment}Test.php`
- `tests/Unit/Support/MoneyTest.php`
- `tests/Arch/ActionsTest.php`, `DataTest.php`, `ModelsTest.php`, `LivewireTest.php`, `SecrecyTest.php`, `ForbiddenFunctionsTest.php`
