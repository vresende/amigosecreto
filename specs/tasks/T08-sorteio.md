# T08 — Sorteio

**Depende de:** T07
**Regras:** RN25–RN31, RN34
**Objetivo:** o organizador realiza o sorteio uma única vez, de forma segura, atômica e **sem ter acesso ao resultado**.

## Algoritmo

`GenerateAssignments` recebe a lista de IDs de participantes e devolve um mapa `giverId => receiverId`:

1. Embaralha a lista com `Random\Randomizer::shuffleArray()`; o engine padrão é `Random\Engine\Secure` (CSPRNG) (RN30).
2. Monta um **ciclo único**: `lista[i]` presenteia `lista[(i + 1) % n]`.

Propriedades garantidas:
- ninguém tira a si mesmo, já que n ≥ 3 e cada um aponta para o vizinho (RN29);
- todo mundo dá e recebe exatamente uma vez (é uma permutação);
- não há pares mútuos (A→B e B→A) nem "panelinhas": é um ciclo só, que é o comportamento esperado num amigo secreto em roda;
- para cada participante, o destinatário é uniformemente distribuído entre os outros n−1.

O algoritmo é isolado e puro (sem banco), para permitir restrições na v2.

## Subtasks

### T08.1 — `GenerateAssignments` (puro)
- [ ] `final readonly class GenerateAssignments { public function __construct(private Randomizer $randomizer) {} public function handle(list<int> $participantIds): array<int, int> }`.
- [ ] Binding no container: `Randomizer` com `new Secure()`.
- [ ] `DrawException::notEnoughParticipants(3)` se n < 3; `InvalidArgumentException` se houver IDs repetidos.

### T08.2 — `CheckDrawReadiness`
- [ ] `handle(Group $group): DrawReadiness`, um DTO com: `participantsCount`, `minParticipants` (3), `incompleteWishlists` (lista de nomes), `unverifiedEmails` (lista de nomes, RN27a), `pendingInvitationsCount`, `isReady(): bool`, `blockingReasons(): list<string>`.
- [ ] Não lança exceção: é usado pela tela para montar o checklist.

### T08.3 — `DrawGroup`
- [ ] `handle(Group $group, User $actor): void`:
  1. `DB::transaction`: recarrega o grupo com `lockForUpdate()` (RN34);
  2. confere se `$actor` é o owner (RN25) e se o status é `open`; senão, `DrawException::notOwner()` / `alreadyDrawn()` / `groupNotOpen()`;
  3. `CheckDrawReadiness`; se não estiver pronto, `DrawException::notReady($reasons)` (RN26, RN27);
  4. revoga os convites pendentes (RN28);
  5. `GenerateAssignments` e grava um `Assignment` por participante com `notification_status = pending`;
  6. grupo → `drawn`, `drawn_at = now()`;
  7. após o commit: `SendAssignmentNotifications` (T09).
- [ ] Nenhum log, evento ou exceção contém pares (RN31).

### T08.4 — UI na tela do grupo (owner, status `open`)
- [ ] Card **"Prontidão do sorteio"** com `<x-app.checklist-item>`:
  - "Pelo menos 3 participantes (atual: N)";
  - "Todos prontos para o sorteio (X de Y)" (RN27/RN41), com os nomes pendentes ao expandir;
  - "Todos os e-mails confirmados (X de Y)" (RN27a, ver T06b.5), com os nomes pendentes ao expandir;
  - "Convites pendentes: N" (aviso, não bloqueia).
- [ ] Botão **"Realizar sorteio"** (ícone `arrows-shuffle`), desabilitado enquanto não estiver pronto.
- [ ] Bottom sheet de confirmação:
  - "O sorteio não pode ser desfeito.";
  - "Cada participante receberá um e-mail com seu amigo secreto.";
  - "Nem você, como organizador, verá quem tirou quem.";
  - quando houver convites pendentes: "N convites pendentes serão cancelados.";
  - botões "Cancelar" e "Sortear agora" (com `wire:loading` e desabilitado durante o envio, contra duplo toque).
- [ ] Sucesso: animação curta (confete com CSS/Alpine, respeitando `prefers-reduced-motion`) + toast "Sorteio realizado! Os e-mails estão sendo enviados."
- [ ] Erro de domínio: toast com a mensagem da exceção.

### T08.5 — UI pós-sorteio (todos)
- [ ] Card de sucesso: "Sorteio realizado em dd/mm/aaaa às hh:mm", ícone `lock`, "Ninguém, nem o organizador, pode ver os pares."
- [ ] Participante: botão **"Ver meu amigo secreto"** → `draw.mine` (T10).
- [ ] Owner: lista "Envio dos e-mails" com o **nome de quem recebe o e-mail** e o status (`Enviado` / `Pendente` / `Falhou`), além do botão "Reenviar" (T09). **Nunca mostrar o destinatário do par.**

## Critérios de aceite

```gherkin
Cenário: Sorteio realizado com sucesso
  Dado que sou organizadora de "Natal da Família" com 4 participantes de listas completas
  Quando abro o grupo
  Então o checklist de prontidão está todo marcado
  Quando toco em "Realizar sorteio"
  E confirmo em "Sortear agora"
  Então vejo "Sorteio realizado! Os e-mails estão sendo enviados."
  E o status do grupo é "Sorteado"
  E existem 4 pares sorteados
  E ninguém tirou a si mesmo
  E cada participante recebe exatamente um amigo secreto

Cenário: Menos de 3 participantes
  Dado um grupo meu aberto com 2 participantes
  Então o item "Pelo menos 3 participantes (atual: 2)" está pendente
  E o botão "Realizar sorteio" está desabilitado

Cenário: Lista de desejos incompleta
  Dado um grupo meu com 3 participantes, e "Caio" tem só 1 link
  Então vejo "Todas as listas de desejos completas (2 de 3)"
  E ao expandir vejo "Caio"
  E o botão "Realizar sorteio" está desabilitado

Cenário: Convites pendentes são cancelados
  Dado um grupo pronto com 1 convite pendente
  Quando confirmo o sorteio
  Então o bottom sheet avisou "1 convite pendente será cancelado."
  E o convite fica revogado

Cenário: Organizador não vê o resultado
  Dado um grupo meu já sorteado
  Quando abro o grupo
  Então vejo "Ninguém, nem o organizador, pode ver os pares."
  E a página não contém o nome do meu amigo secreto associado a outro participante
  E o HTML da página não contém nenhum par de outro participante

Cenário: Participante comum não sorteia
  Dado que participo de um grupo do qual não sou organizador
  Então não vejo o botão "Realizar sorteio"
  E chamar a ação de sorteio diretamente resulta em 403

Cenário: Sorteio duplicado
  Dado um grupo já sorteado
  Quando a ação de sorteio é chamada de novo
  Então recebo o erro "Este amigo secreto já foi sorteado."
  E os pares não mudam
```

## Testes obrigatórios
- `tests/Unit/Actions/Draw/GenerateAssignmentsTest.php`
  - RN29, testes de propriedade: para n em 3..50 (dataset) × 1.000 execuções com seeds diferentes (`Mt19937`), nenhum `giver === receiver`; `array_keys` e `array_values` são permutações da entrada; o grafo é um único ciclo de tamanho n.
  - Distribuição: n = 5, 20.000 execuções, a frequência de cada destinatário para um giver fixo fica em 25% ± 2%.
  - n < 3 lança exceção; IDs duplicados lançam exceção; seed fixa gera resultado determinístico.
- `tests/Unit/Actions/Draw/CheckDrawReadinessTest.php` — todas as combinações de bloqueios.
- `tests/Unit/Actions/Draw/DrawGroupTest.php` — sucesso, não owner, já sorteado, cancelado, não pronto, revogação de pendentes, atomicidade (falha simulada no meio → nada persistido, status `open`), notificações chamadas só após o commit.
- `tests/Feature/Draw/ConcurrencyTest.php` — duas chamadas seguidas ao `DrawGroup` (a segunda recebe `alreadyDrawn`) e uso de `lockForUpdate` verificado.
- `tests/Feature/Livewire/Groups/ShowDrawTest.php` — checklist, botão desabilitado, bottom sheet, 403 para não owner, **assert de sigilo**: o HTML renderizado para o owner não contém o nome de nenhum destinatário de outro participante.
- `tests/Feature/Draw/NoLeakTest.php` — após o sorteio, os logs (`Log::spy`) não recebem os IDs dos pares; a página de grupo de todos os papéis não vaza pares.
- `tests/Browser/DrawTest.php` — cenários acima.
