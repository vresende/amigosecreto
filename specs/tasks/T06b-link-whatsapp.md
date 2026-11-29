# T06b — Link de convite do grupo e compartilhamento pelo WhatsApp

**Depende de:** T06
**Regras:** RN18, RN27a, RN35–RN40
**Objetivo:** o organizador compartilha um link único do grupo pelo WhatsApp (ou outro app). Quem abre o link cria login e senha (ou entra) e passa a participar, sem precisar de convite por e-mail.

## Subtasks

### T06b.1 — Migration e modelo
- [ ] Colunas `share_token` (text, cast `encrypted`), `share_token_hash` (char 64, unique, null) e `share_link_enabled` (bool, default true) em `groups` (01-arquitetura §4).
- [ ] `Group::shareUrl(): ?string` → `route('groups.join', $token)` quando o link está ativo e o grupo está `open`.

### T06b.2 — Actions
| Action | Assinatura | Comportamento | Exceções |
|--------|-----------|---------------|----------|
| `GenerateShareLink` | `handle(Group $group): string` | gera `Str::random(48)`, grava o token criptografado e o hash, ativa o link e devolve a URL. Chamada pelo `CreateGroup` (T05) e pelo "Gerar novo link" (rotação, RN36) | `GroupException::notOpen()` |
| `ToggleShareLink` | `handle(Group $group, bool $enabled): void` | ativa ou desativa o link | `notOpen()` |
| `FindGroupByShareToken` | `handle(string $token): ?Group` | busca por hash; devolve só se `open` e `share_link_enabled` | — |
| `JoinGroupViaLink` | `handle(Group $group, User $user): Participant` | revalida RN37 (limite de 100) e chama `AddParticipant` (idempotente). Se houver convite `pending` para o e-mail do usuário, marca como `accepted` (RN40) | `GroupException::shareLinkInvalid()`, `participantLimitReached(100)` |
| `RegisterViaShareLink` | `handle(Group $group, RegisterUserData $data): User` | transação: `RegisterUser(markEmailAsVerified: false)`, que dispara o e-mail de verificação (RN38), e depois `JoinGroupViaLink` | `ValidationException` padrão do cadastro (e-mail em uso etc.) |
| `BuildWhatsAppShareUrl` | `handle(Group $group): string` | monta a mensagem de RN39 (data `d/m/Y`, faixa via `Money::range`) e devolve `https://wa.me/?text=` + `rawurlencode($mensagem)` | `GroupException::shareLinkInvalid()` se o link estiver inativo |
| `ResendVerificationToParticipant` | `handle(Participant $participant, User $actor): void` | o actor deve ser o owner; o participante não pode estar verificado; reenvia a verificação; limite de 1 a cada 10 min por participante | `GroupException::notOwner()`, `alreadyVerified()`, `resendTooSoon()` |

> Alteração no T04: o middleware `verified` **não** bloqueia quem entrou pelo link de acessar o grupo e a lista de desejos. Ele continua exigido só para **criar grupos** (RN04).

### T06b.3 — Tela pública `Groups\Join` (`/g/{token}`, layout guest)
Mesmos estados da tela de convite do T06.3, adaptados:

| Situação | Tela |
|----------|------|
| Token inválido, link desativado ou grupo não `open` | "Este link de convite não está mais ativo. Peça um novo link a quem organizou." |
| Visitante | Card do grupo (título, "Organizado por {primeiro nome}", data, faixa) + abas **"Criar conta"** (nome, e-mail, senha, confirmação) e **"Já tenho conta"** (vai para `login` com o `intended` apontando para o link) |
| Logado e já participa | "Você já participa deste amigo secreto" + botão "Abrir grupo" |
| Logado e não participa | Card do grupo + botão "Participar" |
| Limite de 100 participantes atingido | "Este amigo secreto atingiu o limite de participantes." |

- [ ] Token em `#[Locked]`; `noindex`; Open Graph neutro (01-arquitetura §7).
- [ ] Depois de entrar: toast "Bem-vindo(a) ao {título}!" e redirect para `wishlist.edit`. Para quem acabou de criar a conta, um aviso no topo: "Confirme seu e-mail para participar do sorteio."

### T06b.4 — Card "Convide pelo WhatsApp" (tela do grupo, owner, `open`)
- [ ] Botão **"Compartilhar no WhatsApp"**: link `<a href="{BuildWhatsAppShareUrl}" target="_blank" rel="noopener">` (funciona sem JavaScript).
- [ ] Botão **"Compartilhar…"**: Alpine com `navigator.share({ title, text, url })`, renderizado só quando a API existe.
- [ ] Botão **"Copiar link"**: Clipboard API, com fallback de selecionar o campo; toast "Link copiado".
- [ ] Campo somente leitura com a URL.
- [ ] Menu ⋮: "Gerar novo link" (bottom sheet: "Quem ainda não entrou pelo link antigo não conseguirá mais usá-lo.") e "Desativar link" / "Ativar link".
- [ ] Também no **passo de Revisão do assistente** (T05.4) e no toast de sucesso da criação: "Agora compartilhe o link no WhatsApp". Por isso a lista de e-mails do passo 3 passa a ser **opcional** (o organizador pode convidar só pelo WhatsApp).

### T06b.5 — Verificação de e-mail na prontidão do sorteio
- [ ] Participantes (T05.7): badge "E-mail não confirmado" (warning) para quem não verificou; para o owner, a ação "Reenviar confirmação".
- [ ] Checklist do sorteio (T08.4): item "Todos os e-mails confirmados (X de Y)" (bloqueante, RN27a).

## Critérios de aceite

```gherkin
Cenário: Compartilhar no WhatsApp
  Dado que sou organizadora de "Natal da Família", com data 24/12/2026 e faixa R$ 50,00 a R$ 100,00
  Quando abro o grupo
  Então vejo o botão "Compartilhar no WhatsApp"
  E o link dele começa com "https://wa.me/?text="
  E a mensagem decodificada contém "Natal da Família", "24/12/2026", "R$ 50,00 a R$ 100,00" e a URL "/g/"

Cenário: Novo usuário entra pelo link do WhatsApp
  Dado o link de convite de "Natal da Família"
  Quando um visitante abre o link
  E preenche nome "Edu Rocha", e-mail "edu@email.com", senha "presente123" e confirmação
  E toca em "Criar conta e participar"
  Então está logado e na tela "Minha lista de desejos" de "Natal da Família"
  E vê "Confirme seu e-mail para participar do sorteio."
  E um e-mail de verificação foi enviado para "edu@email.com"

Cenário: Usuário com conta entra pelo link
  Dado que "caio@email.com" tem conta e não está logado
  Quando abre o link do grupo, toca em "Já tenho conta" e faz login
  Então volta para o grupo já como participante

Cenário: Convite por e-mail pendente é aceito ao entrar pelo link
  Dado um convite pendente para "bia@email.com"
  Quando Bia entra pelo link do grupo com essa conta
  Então o convite fica como aceito

Cenário: Gerar novo link invalida o anterior
  Dado que gerei um novo link do grupo
  Quando alguém abre o link antigo
  Então vê "Este link de convite não está mais ativo."

Cenário: Link desativado
  Dado que desativei o link do grupo
  Então o card mostra "Link desativado" e o botão "Ativar link"
  E quem abre o link vê "Este link de convite não está mais ativo."

Cenário: Link não funciona após o sorteio
  Dado um grupo já sorteado
  Quando alguém abre o link do grupo
  Então vê "Este link de convite não está mais ativo."

Cenário: Sorteio bloqueado por e-mail não confirmado
  Dado um grupo pronto em que "Edu" não confirmou o e-mail
  Então o checklist mostra "Todos os e-mails confirmados (3 de 4)"
  E o botão "Realizar sorteio" está desabilitado
  Quando toco em "Reenviar confirmação" ao lado de "Edu"
  Então um novo e-mail de verificação é enviado para "edu@email.com"

Cenário: Prévia do link não expõe participantes
  Quando abro "/g/{token}" sem estar logado
  Então a página não contém nomes nem e-mails de participantes
  E contém a meta tag robots "noindex"
```

## Testes obrigatórios
- `tests/Unit/Actions/ShareLink/*Test.php` — uma por Action: token com 48 caracteres, hash persistido e token criptografado (o valor puro não fica no banco), rotação invalida o antigo, toggle, limite de 100, idempotência, aceite automático do convite pendente (RN40), mensagem e encoding do `wa.me` (dataset com acentos, `&`, emoji e `#` no título).
- `tests/Feature/Livewire/Groups/JoinTest.php` — os 5 estados da tabela T06b.3, cadastro com validação (datasets), `intended` após login, throttle, `noindex`, sem dados de participantes.
- `tests/Feature/Livewire/Groups/ShareCardTest.php` — visível só para owner com `open`, ações do menu, policy `manageShareLink`.
- `tests/Feature/Policies/GroupPolicyTest.php` — inclui `manageShareLink` na matriz.
- `tests/Unit/Actions/Draw/CheckDrawReadinessTest.php` — inclui o bloqueio por e-mail não verificado (RN27a).
- `tests/Browser/WhatsAppShareTest.php` — cenários acima (o `navigator.share` é simulado via `script` no browser test).
