# T06 — Convites por e-mail e aceite via link

**Depende de:** T05
**Regras:** RN04, RN12–RN18
**Objetivo:** enviar convites, permitir que o convidado crie a conta (login + senha) ou entre pelo link, e dar ao organizador o controle dos convites pendentes.

## Subtasks

### T06.1 — Actions
| Action | Assinatura | Comportamento | Exceções |
|--------|-----------|---------------|----------|
| `InviteParticipants` | `handle(Group $group, User $inviter, list<string> $emails): Collection<Invitation>` | normaliza (trim + minúsculas), remove duplicados, valida RN12 e RN17, cria cada `Invitation` e chama `SendInvitation` | `InvitationException::groupNotOpen()`, `selfInvite()`, `alreadyParticipant(email)`, `alreadyInvited(email)`, `limitExceeded(100)` |
| `SendInvitation` | `handle(Invitation $invitation): void` | gera token novo (`Str::random(64)`), grava `token_hash` e `last_sent_at`, enfileira `InvitationMail` com o token em texto puro (`afterCommit`) | — |
| `ResendInvitation` | `handle(Invitation $invitation): void` | só `pending` e grupo `open`; respeita o intervalo de 10 min (RN16); chama `SendInvitation` (o token antigo deixa de valer) | `InvitationException::notPending()`, `resendTooSoon(minutes)` |
| `RevokeInvitation` | `handle(Invitation $invitation): void` | `pending → revoked` | `notPending()` |
| `FindPendingInvitation` | `handle(string $token): ?Invitation` | busca por `hash('sha256', $token)`, status `pending` e grupo `open` | — |
| `AcceptInvitation` | `handle(Invitation $invitation, User $user): Participant` | RN14, RN15; `AddParticipant`; marca `accepted`, `accepted_by_id`, `accepted_at` | `invalid()`, `emailMismatch()` |
| `RegisterFromInvitation` | `handle(Invitation $invitation, string $name, string $password): User` | transação: `RegisterUser(markEmailAsVerified: true)` com o e-mail do convite (RN04) + `AcceptInvitation` | `InvitationException::accountExists()` se o e-mail já tiver conta |

> Um convite **revogado** cujo e-mail é convidado de novo volta para `pending` com token novo (respeitando o único `(group_id, email)`).

### T06.2 — E-mail `InvitationMail` (fila, Markdown)
- [ ] Assunto: "{Nome do organizador} convidou você para o amigo secreto "{título}"".
- [ ] Conteúdo: título, data, faixa de valor, descrição, botão **"Aceitar convite"** → `route('invitations.accept', $token)`, aviso "Se você não esperava este convite, ignore este e-mail."
- [ ] Tema Markdown com cor primária e logo (o mesmo do T04).

### T06.3 — Tela de aceite (`Invitations\Accept`, layout guest)
Estado decidido no `mount()` a partir do token:

| Situação | Tela |
|----------|------|
| Token inválido, revogado, aceito ou grupo não `open` | Estado de erro: "Este convite não é mais válido." + botão "Ir para o início" |
| Visitante e e-mail **sem** conta | Card do grupo (título, organizador, data, faixa) + formulário: e-mail (bloqueado), nome, senha, confirmação → "Criar conta e participar" |
| Visitante e e-mail **com** conta | Card do grupo + "Você já tem uma conta com {e-mail}" + botão "Entrar para aceitar" → `login?email=...` com o `intended` apontando para o convite |
| Logado com o **mesmo** e-mail | Card do grupo + botão "Participar" |
| Logado com **outro** e-mail | Aviso "Este convite foi enviado para {e-mail}. Saia e entre com a conta correta." + botão "Sair" |

- [ ] O token fica em propriedade `#[Locked]`.
- [ ] Depois de aceitar: login (no caso de cadastro), toast "Bem-vindo(a) ao {título}!" e redirect para `wishlist.edit`.

### T06.4 — Gestão de convites na tela de Participantes (owner)
- [ ] Seção "Convites pendentes": e-mail, "enviado há X", ações **Reenviar** (desabilitado durante o intervalo, mostrando o tempo restante) e **Revogar** (bottom sheet).
- [ ] Botão "Convidar mais pessoas" (bottom sheet com o mesmo campo de tags do assistente), só com `open`.
- [ ] `InvitationPolicy` (`resend`, `revoke`).

## Critérios de aceite

```gherkin
Cenário: Convidado sem conta cria login e senha pelo link
  Dado que "Ana" convidou "bia@email.com" para "Natal da Família"
  E "bia@email.com" não tem conta
  Quando Bia abre o link do convite
  Então vê "Natal da Família", "Organizado por Ana" e o e-mail "bia@email.com" bloqueado
  Quando informa nome "Bia Lima", senha "presente123" e confirmação "presente123"
  E toca em "Criar conta e participar"
  Então está logada
  E está na tela "Minha lista de desejos" de "Natal da Família"
  E sua conta já está com e-mail verificado

Cenário: Convidado que já tem conta
  Dado que "caio@email.com" já tem conta e foi convidado
  Quando Caio abre o link sem estar logado
  E toca em "Entrar para aceitar"
  E entra com sua senha
  Então volta para o convite já aceito e está na lista de desejos do grupo

Cenário: Logado com conta diferente
  Dado que estou logado como "dani@email.com"
  Quando abro um convite enviado para "bia@email.com"
  Então vejo "Este convite foi enviado para bia@email.com"
  E não consigo aceitá-lo

Cenário: Convite revogado
  Dado que o convite de "bia@email.com" foi revogado
  Quando Bia abre o link
  Então vê "Este convite não é mais válido."

Cenário: Token antigo após reenvio
  Dado que o convite de "bia@email.com" foi reenviado
  Quando Bia abre o link do primeiro e-mail
  Então vê "Este convite não é mais válido."

Cenário: Reenvio respeita intervalo
  Dado que reenviei o convite de "bia@email.com" agora
  Então o botão "Reenviar" fica desabilitado com "Disponível em 10 min"

Cenário: Convidar mais pessoas depois
  Dado um grupo meu aberto
  Quando abro "Convidar mais pessoas" e adiciono "edu@email.com"
  Então "edu@email.com" aparece em "Convites pendentes"
  E um convite foi enviado para "edu@email.com"

Cenário: Convite para grupo sorteado
  Dado um convite pendente de um grupo que acabou de ser sorteado
  Quando o convidado abre o link
  Então vê "Este convite não é mais válido."
```

## Testes obrigatórios
- `tests/Unit/Actions/Invitations/*Test.php` — uma por Action: normalização, duplicados, limite, token com hash (o token puro não é persistido), intervalo de reenvio com `travelTo`, reconvite de revogado.
- `tests/Feature/Mail/InvitationMailTest.php` — assunto, conteúdo, link com token, fila, `afterCommit`.
- `tests/Feature/Livewire/Invitations/AcceptTest.php` — os 5 estados da tabela de T06.3, throttle.
- `tests/Feature/Policies/InvitationPolicyTest.php`.
- `tests/Browser/InvitationsTest.php` — cenários acima.
