# T11 — Tela inicial (dashboard) e lista de grupos

**Depende de:** T05–T10
**Objetivo:** ponto de entrada do app, mostrando o que importa agora: pendências, grupos e o atalho para o amigo secreto sorteado.

## Subtasks

### T11.1 — Consultas
- [ ] Query object `App\Queries\HomeSummary` (classe `final readonly` com `handle(User $user): HomeSummaryData`), sem N+1 (eager load + `withCount`):
  - `ownedGroupsCount`, `participatingGroupsCount`;
  - `nextEvent`: grupo não cancelado com a data futura mais próxima e os dias restantes;
  - `drawnGroupsToSee`: grupos sorteados dos quais participo;
  - `incompleteWishlists`: grupos `open` em que minha lista tem menos de 3 itens;
  - `groups`: todos os grupos visíveis, ordenados por status (`open`, `drawn`, `cancelled`) e data.
- [ ] Teste de arquitetura: `App\Queries` só lê (não usa Actions nem métodos de escrita).

### T11.2 — Tela `Home`
- [ ] Saudação com o primeiro nome e o avatar (toque → perfil).
- [ ] Linha de 3 `<x-app.stat>`: Meus grupos (`users`, primary), Participando (`gift`, success), Próximo evento em N dias (`calendar-event`, warning). "—" quando não houver.
- [ ] Cards de ação, quando houver:
  - sucesso: "Seu amigo secreto de *X* já foi sorteado" → `draw.mine`;
  - aviso: "Complete sua lista de desejos em *X*" → `wishlist.edit`.
- [ ] Seção "Meus amigos secretos": cards com título, data, `<x-app.status-badge>`, até 4 avatares empilhados + "+N", badge "Organizador" quando sou o owner.
- [ ] Estado vazio: ícone `gift` tonal, "Nenhum amigo secreto ainda", CTA "Criar meu primeiro amigo secreto".
- [ ] Skeletons durante a navegação (`wire:loading.delay`).

### T11.3 — `Groups\Index`
- [ ] Lista completa com filtro em pills: Todos · Abertos · Sorteados · Cancelados (estado na query string com `#[Url]`).
- [ ] Mesmo card da Home.

## Critérios de aceite

```gherkin
Cenário: Início sem grupos
  Dado que acabei de criar minha conta
  Quando abro "/inicio"
  Então vejo "Nenhum amigo secreto ainda"
  E o botão "Criar meu primeiro amigo secreto"

Cenário: Pendência de lista de desejos
  Dado que participo de "Firma" e minha lista tem 1 link
  Quando abro "/inicio"
  Então vejo "Complete sua lista de desejos em Firma"

Cenário: Atalho para o amigo secreto
  Dado que "Natal da Família" foi sorteado e eu participo
  Quando abro "/inicio" e toco no card "Seu amigo secreto de Natal da Família já foi sorteado"
  Então estou na tela "Meu amigo secreto" de "Natal da Família"

Cenário: Filtro de grupos
  Dado que tenho 1 grupo aberto e 1 sorteado
  Quando abro "/grupos" e toco em "Sorteados"
  Então vejo apenas o grupo sorteado
  E a URL contém "status=drawn"
```

## Testes obrigatórios
- `tests/Unit/Queries/HomeSummaryTest.php` — cada campo, com datasets de cenários; contagem de queries (`DB::enableQueryLog`) constante independente do número de grupos.
- `tests/Feature/Livewire/HomeTest.php`, `tests/Feature/Livewire/Groups/IndexTest.php`.
- `tests/Browser/HomeTest.php` — cenários acima.
