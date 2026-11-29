# T10 — Tela "Meu amigo secreto"

**Depende de:** T08
**Regras:** RN24, RN31
**Objetivo:** depois do sorteio, cada participante vê no app quem tirou e a lista de desejos atualizada dessa pessoa, e nada além disso.

## Subtasks

### T10.1 — Componente `Draw\MySecretFriend`
- [ ] Rota `/grupos/{group}/meu-amigo-secreto`, policy `viewOwnAssignment` (participante + `drawn`).
- [ ] No `mount()`, busca o assignment **pelo participante do usuário logado** (`$group->participantFor(auth()->user())->givenAssignment`). Não recebe nenhum id de assignment ou de participante pela URL nem por propriedade pública.
- [ ] Nenhuma propriedade pública expõe ids; o receiver é carregado numa `#[Computed]` e renderizado só na view.

### T10.2 — Layout da tela
- [ ] Revelação: por padrão o card mostra "Toque para revelar" (blur/cartão virado com Alpine), para que ninguém veja por cima do ombro. Ao tocar, vira e mostra o conteúdo. Puramente visual: o conteúdo já vem no HTML.
- [ ] Card principal: avatar grande, nome, e-mail com botão copiar (Clipboard API + toast "E-mail copiado").
- [ ] Linha de info: data do evento (com "faltam N dias") e faixa de valor.
- [ ] "Lista de desejos": cards com ícone `link`, apelido (ou domínio) e domínio em texto auxiliar, abrindo em nova aba com `rel="noopener noreferrer nofollow"`.
- [ ] Rodapé: "🤫 Guarde segredo!"

### T10.3 — Acessos
- [ ] Grupo `open` → 403. Estranho → 403. Owner que **não participa** → 403 (não tem amigo secreto).

## Critérios de aceite

```gherkin
Cenário: Ver meu amigo secreto
  Dado que o sorteio de "Natal da Família" foi feito e eu, Bia, tirei Caio
  Quando abro "Ver meu amigo secreto"
  E toco em "Toque para revelar"
  Então vejo "Caio", "caio@email.com", "R$ 50,00 a R$ 100,00" e os links da lista de Caio

Cenário: Lista sempre atualizada
  Dado que Caio alterou sua lista depois do sorteio
  Quando abro "Meu amigo secreto"
  Então vejo a lista nova de Caio

Cenário: Antes do sorteio
  Dado um grupo aberto do qual participo
  Quando acesso "/grupos/{grupo}/meu-amigo-secreto"
  Então recebo 403

Cenário: Organizador que não participa
  Dado um grupo sorteado que organizo sem participar
  Quando acesso "/grupos/{grupo}/meu-amigo-secreto"
  Então recebo 403

Cenário: Não há como ver o par de outra pessoa
  Dado um grupo sorteado
  Então nenhuma rota aceita id de participante ou de par para mostrar um resultado
```

## Testes obrigatórios
- `tests/Feature/Livewire/Draw/MySecretFriendTest.php` — conteúdo correto para o giver logado, 403 nos casos de T10.3, ausência de ids no snapshot do Livewire (`assertSnapshotNotSet` / inspeção do snapshot sem `receiver`), links com `rel` correto.
- `tests/Feature/Draw/RoutesSecrecyTest.php` — varre `Route::getRoutes()` e garante que nenhuma rota tem parâmetro `{assignment}` ou `{participant}` que leve a um resultado.
- `tests/Browser/MySecretFriendTest.php` — cenários acima (incluindo a revelação e o copiar e-mail).
