# T05 — Criação e gestão de grupos de amigo secreto

**Depende de:** T04
**Regras:** RN05–RN11, RN18, RN19, RN20
**Objetivo:** o organizador cria o grupo num assistente mobile (dados → valores → convites → revisão), edita, cancela e gerencia os participantes.

> O envio dos convites é feito pela Action `InviteParticipants` do **T06**. Neste T05, o passo "Convites" do assistente já coleta e valida os e-mails, e `CreateGroup` chama `InviteParticipants`. Para não bloquear, implemente T05 e T06 em sequência no mesmo ciclo, ou crie `InviteParticipants` primeiro com o teste do T06.

## Subtasks

### T05.1 — DTOs
- [ ] `CreateGroupData(title, description?, eventDate: CarbonImmutable, minValueCents, maxValueCents, ownerParticipates: bool, inviteEmails: list<string>)`.
- [ ] `UpdateGroupData(title, description?, eventDate, minValueCents, maxValueCents, ownerParticipates)`.

### T05.2 — Actions
| Action | Comportamento | Exceções |
|--------|---------------|----------|
| `CreateGroup` | transação: cria o grupo `open`; chama `GenerateShareLink` (T06b); se `ownerParticipates`, chama `AddParticipant`; se houver e-mails (a lista é **opcional**), chama `InviteParticipants` | revalida RN06 e RN07 → `GroupException::invalidDate()`, `invalidValueRange()` |
| `UpdateGroup` | só com status `open` (RN09); alternar `ownerParticipates` adiciona (`AddParticipant`) ou remove (`RemoveParticipant`, apagando a lista) o owner | `GroupException::notEditable()` |
| `CancelGroup` | `open → cancelled` (RN08), grava `cancelled_at`, revoga convites pendentes (RN11) | `GroupException::invalidTransition()` |
| `AddParticipant` | cria o `Participant` se ainda não existir (idempotente, RN18) | `GroupException::notOpen()` |
| `RemoveParticipant` | só com `open`; apaga a lista de desejos (cascade) (RN19) | `GroupException::cannotRemoveOwner()`, `notOpen()` |
| `LeaveGroup` | o próprio participante sai (RN20) | `GroupException::ownerCannotLeave()`, `notOpen()` |

### T05.3 — Policies
- [ ] `GroupPolicy` (`view`, `update`, `cancel`, `invite`, `draw`, `manageWishlist`, `viewOwnAssignment`, `resendAssignment`) e `ParticipantPolicy` (`remove`, `leave`) conforme `01-arquitetura.md` §6.
- [ ] Teste em matriz: papel (owner participante, owner não participante, participante, estranho) × status (`open`, `drawn`, `cancelled`) × ability.

### T05.4 — Assistente "Novo amigo secreto" (`Groups\Create`)
- [ ] Passo 1 **Dados:** título, data (date picker, mínimo hoje), descrição opcional (contador 0/500), toggle "Eu também participo" (ligado).
- [ ] Passo 2 **Valores:** valor mínimo e máximo com máscara BRL (`ts-currency`), dica "Sugestão: R$ 50 a R$ 100" com chips de faixa rápida (R$ 30–50, 50–100, 100–200).
- [ ] Passo 3 **Convites:** texto "Convide por e-mail agora ou compartilhe o link no WhatsApp depois de criar". Campo de tags **opcional** para e-mails (aceita colar uma lista separada por vírgula, ponto e vírgula, espaço ou quebra de linha), contador, validação por e-mail (RN12) com o e-mail inválido destacado. Aviso informativo quando o total de participantes previsto for < 3 ("Você poderá convidar mais pessoas depois").
- [ ] Passo 4 **Revisão:** resumo em cards e botão **"Criar e enviar convites"**.
- [ ] Validação por passo (`validateOnly` das propriedades do passo) antes de avançar; "Voltar" preserva os dados.
- [ ] Ao concluir: toast "Amigo secreto criado! Convites enviados." e redirect para `wishlist.edit` (se participa) ou `groups.show`.

### T05.5 — Tela do grupo (`Groups\Show`)
- [ ] Header card (título, data, faixa, status, descrição).
- [ ] Atalhos (lista de cards com chevron): Participantes (com contagem), Minha lista de desejos (se participante, com o status "3/5 links"), Editar grupo (owner, `open`).
- [ ] Área do sorteio fica como *slot* e é preenchida no T08/T10.
- [ ] Owner com `open`: menu ⋮ com "Cancelar amigo secreto" (bottom sheet de confirmação com texto destrutivo).
- [ ] Participante não owner com `open`: "Sair do grupo" (bottom sheet).

### T05.6 — Editar grupo (`Groups\Edit`)
- [ ] Mesmo formulário dos passos 1 e 2 numa única tela; desmarcar "Eu também participo" avisa que a lista de desejos do organizador será apagada.

### T05.7 — Participantes (`Groups\Participants`)
- [ ] Lista com avatar, nome, e-mail **visível só para o owner** (para os demais, somente nome), badge "Organizador", indicador de lista completa (✓ / "2/3").
- [ ] Owner com `open`: ação "Remover" por participante (bottom sheet).
- [ ] A seção de convites (pendentes, reenviar, revogar, convidar mais) é adicionada no T06.

## Critérios de aceite

```gherkin
Cenário: Criar amigo secreto com sucesso
  Dado que estou logado e verificado como "Ana"
  Quando toco em "Novo" na navegação inferior
  E preencho o título "Natal da Família" e a data "24/12/2026"
  E toco em "Continuar"
  E informo valor mínimo "50,00" e máximo "100,00"
  E toco em "Continuar"
  E adiciono os e-mails "bia@email.com, caio@email.com"
  E toco em "Continuar"
  Então vejo o resumo com "Natal da Família", "24/12/2026" e "R$ 50,00 a R$ 100,00"
  Quando toco em "Criar e enviar convites"
  Então vejo "Amigo secreto criado! Convites enviados."
  E estou na tela "Minha lista de desejos" do grupo
  E 2 convites foram enviados

Cenário: Valor máximo menor que o mínimo
  Quando informo mínimo "100,00" e máximo "50,00" e toco em "Continuar"
  Então vejo o erro "O valor máximo deve ser maior ou igual ao mínimo."
  E continuo no passo "Valores"

Cenário: Data no passado
  Quando informo a data de ontem
  Então vejo o erro "A data do evento deve ser hoje ou uma data futura."

Cenário: E-mail inválido na lista de convites
  Quando adiciono "bia@email.com, nao-e-email"
  Então "nao-e-email" aparece destacado como inválido
  E não consigo avançar

Cenário: Convidar o próprio e-mail
  Quando adiciono meu próprio e-mail na lista de convites
  Então vejo o erro "Você não precisa se convidar."

Cenário: Organizador que não participa
  Quando crio um grupo com "Eu também participo" desligado
  Então sou levado para a tela do grupo
  E não apareço na lista de participantes

Cenário: Editar grupo sorteado é proibido
  Dado um grupo meu já sorteado
  Quando acesso a URL de edição
  Então recebo 403

Cenário: Cancelar amigo secreto
  Dado um grupo meu aberto com 2 convites pendentes
  Quando toco em "Cancelar amigo secreto" e confirmo
  Então o status do grupo é "Cancelado"
  E os 2 convites ficam revogados

Cenário: Estranho não vê o grupo
  Dado um grupo do qual não participo
  Quando acesso sua URL
  Então recebo 403

Cenário: Remover participante
  Dado um grupo meu aberto com "Caio" participando
  Quando removo "Caio" e confirmo
  Então "Caio" não aparece mais na lista
  E a lista de desejos de "Caio" naquele grupo foi apagada
```

## Testes obrigatórios
- `tests/Unit/Actions/Groups/{CreateGroup,UpdateGroup,CancelGroup}Test.php`
- `tests/Unit/Actions/Participants/{AddParticipant,RemoveParticipant,LeaveGroup}Test.php`
- `tests/Feature/Policies/GroupPolicyTest.php`, `ParticipantPolicyTest.php` (matriz)
- `tests/Feature/Livewire/Groups/{Create,Show,Edit,Participants}Test.php` (validação por passo com datasets, autorização, redirects)
- `tests/Browser/GroupsTest.php` — cenários acima
