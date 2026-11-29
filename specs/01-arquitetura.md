# 01 — Arquitetura

## 1. Stack

| Camada | Escolha | Observação |
|--------|---------|------------|
| Linguagem | **PHP 8.3** (versão do DirectAdmin) | Fixado em `composer.json` (`config.platform.php: "8.3.0"`), no PHPStan (`phpVersion: 80300`) e no Rector (set PHP 8.3). O PHP 8.5 local é só para rodar ferramentas: **proibido usar recursos do 8.4+** (property hooks, visibilidade assimétrica, `new` sem parênteses em encadeamento, `array_find` etc.). O CI roda em 8.3 |
| Hospedagem | **DirectAdmin** (hospedagem compartilhada) | Decisão de 2026-11-29 para um projeto curto (~1 mês) e de custo baixo. A Laravel Cloud (Starter, ~US$ 5–13/mês) fica como alternativa futura: nesse caso, reescrever a T12 (fila gerenciada, agendamento diário, e-mail externo) |
| Framework | Laravel 13 (13.44 na instalação) | Starter kit **não** é usado; a autenticação é escrita com Actions (T04) para manter o padrão e a cobertura |
| Interatividade | Livewire 4 + Alpine.js | Componentes **baseados em classe** (facilita teste e cobertura de tipos) e navegação SPA com `wire:navigate` |
| CSS | Tailwind CSS v4 | Tokens de design via `@theme` (ver 02) |
| Componentes UI | **TallStackUI** | Gratuito, completo (inputs, máscara de moeda, tags, modal/slide, toast, dialog) e usa **Tabler Icons**, o mesmo conjunto de ícones do Vuexy. Flux UI fica de fora porque vários componentes de que precisamos são pagos |
| Banco | MySQL 8 (ou MariaDB ≥ 10.6 no DirectAdmin) | Não usar recursos exclusivos de MySQL 8 (ex.: `CHECK` dependente, funções JSON avançadas). Testes rodam em MySQL |
| Fila | Driver `database` | Hospedagem compartilhada: o worker roda via cron/scheduler (ver T12) |
| E-mail | SMTP da hospedagem | Mailables em Markdown, todos em fila |
| Testes | Pest 4 + plugins: Laravel, Livewire, Type Coverage, Browser, Arch | Ver 03 |
| Qualidade | Laravel Pint, Larastan (nível máximo), Rector | Ver 03 |

### Decisão: Actions próprias em vez de `r2luna/brain`

Vamos escrever as Actions do zero. Motivos:
- o domínio é pequeno: Processes/Tasks/Queries do Brain trariam mais estrutura do que precisamos;
- controle total sobre tipos (classes `final readonly`, DTOs tipados) facilita 100% de cobertura de tipos;
- uma dependência a menos para manter em hospedagem compartilhada.

Se o domínio crescer (v2 com restrições e fluxos longos), podemos rever a decisão.

## 2. Padrão de Actions

```php
<?php

declare(strict_types=1);

namespace App\Actions\Groups;

use App\Data\Groups\CreateGroupData;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateGroup
{
    public function __construct(
        private AddParticipant $addParticipant,
        private InviteParticipants $inviteParticipants,
    ) {}

    public function handle(User $owner, CreateGroupData $data): Group
    {
        return DB::transaction(function () use ($owner, $data): Group {
            // ...
        });
    }
}
```

Regras (verificadas por testes de arquitetura no T02):

1. Ficam em `app/Actions/{Contexto}/{Verbo}{Substantivo}.php`.
2. São `final readonly`, com **um único método público `handle()`** e retorno tipado.
3. Dependências entram pelo construtor (o container resolve); uma Action pode compor outras.
4. Recebem **modelos e DTOs**, nunca `Request` nem arrays soltos. Não usam `request()`, `auth()` nem `session()`: quem chama passa o usuário.
5. **Revalidam as regras de negócio** e lançam exceções de domínio (`App\Exceptions\Domain\*`) com construtores nomeados e mensagem traduzível. A validação de formulário (formato, obrigatoriedade) fica nos Form Objects do Livewire. Regras de negócio (estado do grupo, permissões de domínio) ficam na Action.
6. Escritas em várias tabelas usam `DB::transaction`. E-mails são enfileirados com `afterCommit()`.
7. Componentes Livewire **não** acessam Eloquent para escrita: chamam Actions. Leituras simples podem usar Eloquent direto, com escopos do modelo.

### DTOs

`app/Data/*Data.php` (pasta única, sem subpastas por contexto): classes `final readonly` com construtor promovido. Sem pacote externo. Criação e edição de grupo usam o mesmo `GroupData`; os e-mails de convite entram como parâmetro separado de `CreateGroup::handle()`.

> **Divergências da implementação:** `ValidateGroupData` (Action) concentra RN06/RN07 para criar e editar; `HomeSummary` (`app/Queries`) atende o Início e a lista de grupos; não existe `AssignmentPolicy`, e o reenvio do resultado é a ability `resendAssignment` de `GroupPolicy`.

### Exceções de domínio

```php
final class DrawException extends DomainException
{
    public static function notEnoughParticipants(int $min): self
    {
        return new self(__('São necessários pelo menos :min participantes.', ['min' => $min]));
    }
}
```

O componente Livewire captura `DomainException` e mostra um toast de erro.

## 3. Estrutura de diretórios

```
app/
  Actions/
    Auth/            RegisterUser, AuthenticateUser, SendPasswordResetLink, ResetUserPassword,
                     UpdateProfile, UpdatePassword, DeleteAccount
    Groups/          CreateGroup, UpdateGroup, CancelGroup
    Participants/    AddParticipant, RemoveParticipant, LeaveGroup
    Invitations/     InviteParticipants, SendInvitation, ResendInvitation, RevokeInvitation,
                     FindPendingInvitation, AcceptInvitation, RegisterFromInvitation
    ShareLink/       GenerateShareLink, ToggleShareLink, FindGroupByShareToken,
                     JoinGroupViaLink, RegisterViaShareLink, BuildWhatsAppShareUrl,
                     ResendVerificationToParticipant
    Wishlist/        SyncWishlist
    Draw/            GenerateAssignments, CheckDrawReadiness, DrawGroup,
                     SendAssignmentNotifications, ResendAssignmentNotification
  Data/              DTOs por contexto (+ DrawReadiness)
  Enums/             GroupStatus, InvitationStatus, NotificationStatus
  Exceptions/Domain/ DomainException (abstrata), GroupException, InvitationException,
                     WishlistException, DrawException
  Livewire/
    Auth/            Login, Register, ForgotPassword, ResetPassword, VerifyEmail
    Groups/          Index, Create (wizard), Show, Edit, Participants
    Invitations/     Accept
    Wishlist/        Edit
    Draw/            MySecretFriend
    Profile/         Edit
    Home             (dashboard)
    Forms/           Livewire\Form por formulário
  Mail/              InvitationMail, SecretFriendDrawnMail
  Models/            User, Group, Participant, Invitation, WishlistItem, Assignment
  Policies/          GroupPolicy, ParticipantPolicy, InvitationPolicy, AssignmentPolicy
  Support/           Money (centavos ⇄ BRL), helpers puros
resources/views/
  components/        componentes Blade do app shell (ver 02)
  layouts/           app.blade.php, guest.blade.php
  livewire/          views dos componentes
  mail/              templates Markdown
tests/
  Arch/  Unit/  Feature/  Browser/
specs/
```

## 4. Modelo de dados

> Todas as tabelas têm `id` bigint e `created_at`/`updated_at`. Os modelos expostos em URL têm uma coluna `ulid` (única), usada como route key, para não expor IDs sequenciais.

### `users`
| Coluna | Tipo | Regras |
|--------|------|--------|
| name | varchar(120) | |
| email | varchar(191) unique | sempre minúsculo (mutator) |
| email_verified_at | timestamp null | |
| password | varchar(255) | cast `hashed` |
| remember_token | varchar(100) null | |

### `groups`
| Coluna | Tipo | Regras |
|--------|------|--------|
| ulid | char(26) unique | route key |
| owner_id | FK users, cascade on delete | |
| title | varchar(80) | |
| description | text null | até 500 caracteres |
| event_date | date | |
| min_value_cents | unsigned int | |
| max_value_cents | unsigned int | |
| status | varchar(20) | cast `GroupStatus` (enum PHP, coluna string para portabilidade MySQL/MariaDB) |
| drawn_at | timestamp null | |
| cancelled_at | timestamp null | |
| share_token | text null | cast `encrypted` — token do link de convite (RN35) |
| share_token_hash | char(64) null unique | SHA-256 do token, usado na busca |
| share_link_enabled | boolean default true | RN36 |

Índices: `(owner_id, status)`.

### `participants`
| Coluna | Tipo | Regras |
|--------|------|--------|
| ulid | char(26) unique | |
| group_id | FK groups, cascade | |
| user_id | FK users, cascade | |
| joined_at | timestamp | |
| verification_requested_at | timestamp null | último reenvio da confirmação de e-mail |
| ready_at | timestamp null | RN41: pronto(a) para o sorteio |

Únicos: `(group_id, user_id)`.

### `invitations`
| Coluna | Tipo | Regras |
|--------|------|--------|
| ulid | char(26) unique | |
| group_id | FK groups, cascade | |
| invited_by_id | FK users | |
| email | varchar(191) | minúsculo |
| token_hash | char(64) unique | SHA-256 do token |
| status | varchar(20) | cast `InvitationStatus` |
| accepted_by_id | FK users null, null on delete | |
| last_sent_at | timestamp | |
| accepted_at / revoked_at | timestamp null | |

Únicos: `(group_id, email)`.

### `wishlist_items`
| Coluna | Tipo | Regras |
|--------|------|--------|
| participant_id | FK participants, cascade | |
| url | varchar(2048) | |
| label | varchar(80) null | |
| position | unsigned tinyint | 1..5 |

Únicos: `(participant_id, position)`.

### `assignments`
| Coluna | Tipo | Regras |
|--------|------|--------|
| group_id | FK groups, cascade | |
| giver_participant_id | FK participants, cascade | |
| receiver_participant_id | **text** | **cast `encrypted`**, sem FK (ver nota) |
| notification_status | varchar(20) | cast `NotificationStatus`: `pending`, `sent`, `failed` |
| notified_at | timestamp null | |

Únicos: `(group_id, giver_participant_id)`.

> **Nota de sigilo:** o destinatário fica criptografado com a `APP_KEY`, então uma consulta casual no banco (phpMyAdmin do DirectAdmin, por exemplo) não revela os pares. Isso não protege contra quem tem acesso à `APP_KEY` e ao banco ao mesmo tempo, o que é aceitável para o contexto. A integridade (todo mundo recebe exatamente uma vez) é garantida pela Action e coberta por testes, já que não há FK nem índice único na coluna criptografada.

### Relacionamentos

- `User` hasMany `Group` (como owner), hasMany `Participant`, belongsToMany `Group` via `participants`.
- `Group` belongsTo `User` owner, hasMany `Participant`, `Invitation`, `Assignment`.
- `Participant` belongsTo `Group` e `User`, hasMany `WishlistItem` (ordenado por `position`), hasOne `Assignment` como giver (`givenAssignment`).
- `Assignment` belongsTo `Group`, belongsTo `Participant` giver; o acessor `receiver()` resolve o participante a partir do id descriptografado.

### Enums (`app/Enums`)

```php
enum GroupStatus: string { case Open = 'open'; case Drawn = 'drawn'; case Cancelled = 'cancelled';
    public function label(): string; public function color(): string; public function canTransitionTo(self $to): bool; }
enum InvitationStatus: string { case Pending = 'pending'; case Accepted = 'accepted'; case Revoked = 'revoked'; }
enum NotificationStatus: string { case Pending = 'pending'; case Sent = 'sent'; case Failed = 'failed'; }
```

## 5. Rotas

URLs em português, nomes de rota em inglês.

| Método | URL | Nome | Componente / ação | Middleware |
|--------|-----|------|-------------------|------------|
| GET | `/` | `welcome` | redireciona para `home` (logado) ou `login` | — |
| GET | `/entrar` | `login` | `Auth\Login` | guest |
| GET | `/cadastro` | `register` | `Auth\Register` | guest |
| GET | `/esqueci-a-senha` | `password.request` | `Auth\ForgotPassword` | guest |
| GET | `/redefinir-senha/{token}` | `password.reset` | `Auth\ResetPassword` | guest |
| GET | `/verificar-email` | `verification.notice` | `Auth\VerifyEmail` | auth |
| GET | `/verificar-email/{id}/{hash}` | `verification.verify` | controller invocável | auth, signed, throttle |
| POST | `/sair` | `logout` | controller invocável | auth |
| GET | `/convite/{token}` | `invitations.accept` | `Invitations\Accept` | throttle:20,1 |
| GET | `/g/{token}` | `groups.join` | `Groups\Join` (link do WhatsApp; URL curta de propósito) | throttle:20,1 |
| GET | `/inicio` | `home` | `Home` | auth |
| GET | `/grupos` | `groups.index` | `Groups\Index` | auth |
| GET | `/grupos/novo` | `groups.create` | `Groups\Create` | auth, verified |
| GET | `/grupos/{group}` | `groups.show` | `Groups\Show` | auth, `can:view,group` |
| GET | `/grupos/{group}/editar` | `groups.edit` | `Groups\Edit` | auth, `can:update,group` |
| GET | `/grupos/{group}/participantes` | `groups.participants` | `Groups\Participants` | auth, `can:view,group` |
| GET | `/grupos/{group}/lista-de-desejos` | `wishlist.edit` | `Wishlist\Edit` | auth, `can:manageWishlist,group` |
| GET | `/grupos/{group}/meu-amigo-secreto` | `draw.mine` | `Draw\MySecretFriend` | auth, `can:viewOwnAssignment,group` |
| GET | `/perfil` | `profile.edit` | `Profile\Edit` | auth |

## 6. Autorização (Policies)

| Policy | Ability | Regra |
|--------|---------|-------|
| GroupPolicy | `view` | é owner **ou** participante |
| | `update` | é owner e status `open` |
| | `cancel` | é owner e status `open` |
| | `invite` | é owner e status `open` |
| | `manageShareLink` | é owner e status `open` (ver, compartilhar, ativar/desativar, gerar novo link) |
| | `draw` | é owner e status `open` |
| | `manageWishlist` | é participante e status ≠ `cancelled` |
| | `viewOwnAssignment` | é participante e status `drawn` |
| | `resendAssignment` | é owner e status `drawn` |
| ParticipantPolicy | `remove` | é owner do grupo, o alvo não é o owner, status `open` |
| | `leave` | é o próprio participante, não é owner, status `open` |
| InvitationPolicy | `resend` / `revoke` | é owner do grupo, convite `pending`, grupo `open` |

> **Não existe** ability que permita ver o `Assignment` de outra pessoa. `Draw\MySecretFriend` busca sempre `assignment where giver = participante do usuário logado`, sem receber id de assignment pela URL.

## 7. Segurança

- CSRF e proteção de propriedades do Livewire (`#[Locked]` em ids e modelos).
- Link do grupo (WhatsApp): token de 48 caracteres (não adivinhável), busca por hash, rotação a qualquer momento (RN36). A tela pública do link mostra só título, organizador (primeiro nome), data e faixa: **nunca** a lista de participantes. Tem `<meta name="robots" content="noindex">` e metatags Open Graph neutras (título do app e o texto "Você foi convidado para um amigo secreto"), para a prévia do WhatsApp não expor dados além do necessário.
- Rate limiting: login (RN03), cadastro (5/min/IP), esqueci a senha (3/min/e-mail), aceite de convite e link do grupo (20/min/IP), reenvio de convite (RN16), sorteio (1 execução por grupo graças ao lock).
- Tokens de convite: `Str::random(64)`, guardados como `hash('sha256', $token)`, comparação por hash.
- Links de desejos: renderizados com `rel="noopener noreferrer nofollow" target="_blank"`, sempre escapados, e somente `http`/`https` (bloqueia `javascript:`).
- Logs e exceções: nunca registrar `receiver_participant_id` nem o conteúdo do e-mail de sorteio. Em produção, `MAIL_MAILER=log` é **proibido** (vazaria o resultado no log). Há um teste de configuração para isso (T12).
- Cabeçalhos de segurança via middleware (`X-Frame-Options`, `Referrer-Policy`, `X-Content-Type-Options`, `Permissions-Policy`).
- Senhas com `hashed` cast (bcrypt).
