# T07 — Lista de desejos (1 a 5 links) e prontidão

**Depende de:** T06
**Regras:** RN21–RN24, RN41
**Objetivo:** cada participante cadastra de 1 a 5 links de produtos que deseja ganhar, por grupo, e marca quando está pronto(a) para o sorteio.

> **Alteração (2026-11-30):** o mínimo passou de 3 para **1** link, e foi criada a marcação "Estou pronto(a) para o sorteio" (RN41): Action `SetReadiness` e coluna `participants.ready_at`. Toggle na lista de desejos e botão na tela do grupo. O sorteio exige todos prontos (RN27). Os cenários abaixo com "3 links" valem como histórico; os testes seguem a regra nova.

## Subtasks

### T07.1 — DTO e Action
- [ ] `WishlistItemData(url: string, label: ?string)`.
- [ ] `SyncWishlist::handle(Participant $participant, list<WishlistItemData> $items): Collection<WishlistItem>`
  - Transação: apaga os itens atuais e recria com `position` 1..N na ordem recebida.
  - Revalida: 1 ≤ N ≤ 5 (RN22), URLs `http`/`https` (RN22), sem duplicados após normalizar (trim e remoção da barra final) (RN23), grupo não cancelado (RN24).
  - Exceções: `WishlistException::invalidCount(min, max)`, `invalidUrl(url)`, `duplicateUrl(url)`, `groupCancelled()`.

### T07.2 — Form object `WishlistForm`
- [ ] `items: array<int, array{url: string, label: string}>`, começa com 3 linhas vazias (ou com os itens salvos).
- [ ] Regras: `items` `array|min:3|max:5`; `items.*.url` `required|url:http,https|max:2048|distinct`; `items.*.label` `nullable|string|max:80`.
- [ ] Mensagens em pt-BR com o número do item ("O link do item 2 não é válido.").

### T07.3 — Tela `Wishlist\Edit`
- [ ] Cabeçalho com o nome do grupo e a faixa de valor ("Escolha presentes entre R$ 50,00 e R$ 100,00").
- [ ] Barra de progresso "2 de 3 links mínimos".
- [ ] Cada item é um card numerado: campo URL (`inputmode="url"`, botão "Colar" via Clipboard API quando disponível), campo apelido opcional, botão remover (desabilitado quando há só 3 itens).
- [ ] Botão "Adicionar link" (oculto com 5 itens).
- [ ] Reordenar com botões ↑/↓ (acessível, sem depender de arrastar).
- [ ] Botão "Salvar lista" fixo no rodapé; toast "Lista de desejos salva!" e volta para o grupo.
- [ ] Após o sorteio: aviso informativo "Seu amigo secreto já recebeu o e-mail com a lista do momento do sorteio, mas sempre verá a versão atualizada no app."
- [ ] Grupo cancelado: 403 (policy `manageWishlist`).

### T07.4 — Indicadores de completude
- [ ] `Participant::hasCompleteWishlist(): bool` (≥ 3 itens) e escopo `withWishlistCount()`.
- [ ] Usados em Participantes (T05.7), na prontidão do sorteio (T08) e no Início (T11).

## Critérios de aceite

```gherkin
Cenário: Salvar lista com 3 links
  Dado que participo de "Natal da Família"
  Quando abro "Minha lista de desejos"
  E preencho 3 links válidos
  E toco em "Salvar lista"
  Então vejo "Lista de desejos salva!"
  E na tela do grupo aparece "Minha lista de desejos · 3/5"

Cenário: Menos de 3 links
  Quando preencho apenas 2 links e salvo
  Então vejo o erro "Informe o link do item 3."

Cenário: Mais de 5 links
  Dado que tenho 5 itens na lista
  Então o botão "Adicionar link" não aparece

Cenário: Link inválido
  Quando preencho o item 2 com "javascript:alert(1)"
  Então vejo "O link do item 2 deve começar com http:// ou https://."

Cenário: Link duplicado
  Quando preencho os itens 1 e 3 com o mesmo link
  Então vejo "O item 3 repete um link da lista."

Cenário: Listas diferentes por grupo
  Dado que participo de "Natal da Família" e de "Firma"
  Quando salvo listas diferentes em cada grupo
  Então cada grupo mostra sua própria lista

Cenário: Editar após o sorteio
  Dado que o grupo já foi sorteado
  Quando abro "Minha lista de desejos"
  Então vejo o aviso sobre a lista enviada no e-mail
  E consigo salvar alterações
```

## Testes obrigatórios
- `tests/Unit/Actions/Wishlist/SyncWishlistTest.php` — contagens 0..6 (dataset), URLs inválidas (dataset: `ftp://`, `javascript:`, sem esquema, > 2048), duplicados normalizados, ordem/posição, grupo cancelado.
- `tests/Unit/Models/ParticipantWishlistTest.php` — `hasCompleteWishlist`, escopo.
- `tests/Feature/Livewire/Wishlist/EditTest.php` — adicionar/remover/reordenar, limites dos botões, validação, policy.
- `tests/Browser/WishlistTest.php` — cenários acima.
