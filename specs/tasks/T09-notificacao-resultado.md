# T09 — E-mail com o resultado do sorteio

**Depende de:** T08
**Regras:** RN31, RN32, RN33
**Objetivo:** cada participante recebe, só ele, um e-mail com o nome, o e-mail e os links de presentes da pessoa que tirou.

## Subtasks

### T09.1 — Mailable `SecretFriendDrawnMail`
- [ ] Recebe o `Assignment` (`ShouldQueue`, `afterCommit`), com `$tries = 3` e `backoff [60, 300, 900]`.
- [ ] Destinatário: **somente** o e-mail do giver (o participante dono do par). Sem CC/BCC.
- [ ] Assunto: "🎁 Seu amigo secreto de "{título}" foi sorteado!"
- [ ] Conteúdo (Markdown, tema do app):
  - "Olá, {nome do giver}!";
  - "Você tirou: **{nome do receiver}** ({e-mail do receiver})";
  - data do evento e faixa de valor;
  - "Lista de desejos de {primeiro nome}": os links numerados com apelido ou domínio (`parse_url` host), cada um clicável;
  - botão "Ver no app" → `route('draw.mine', $group)`;
  - rodapé: "Guarde segredo! 🤫 Nem o organizador sabe quem você tirou."
- [ ] Os links da lista entram no momento da renderização, ou seja, a versão do momento do envio (RN24).
- [ ] Sem dados de outros pares.

### T09.2 — `SendAssignmentNotifications`
- [ ] `handle(Group $group): void` — enfileira um `SecretFriendDrawnMail` por assignment com status `pending` ou `failed`.

### T09.3 — Atualização do status de envio
- [ ] Listener de `MessageSent` (identifica o assignment por um header interno `X-Assignment-Id` com o id do assignment, sem expor o par) → `notification_status = sent`, `notified_at = now()`. O header é removido antes do envio real ou usa um id opaco (ULID do assignment), nunca o id do receiver.
- [ ] Método `failed()` no Mailable/job → `notification_status = failed`.
- [x] **Decisão tomada:** job `App\Jobs\SendAssignmentEmail` (`afterCommit`, 3 tentativas, backoff 60/300/900 s). Ele envia `SecretFriendDrawnMail` com `Mail::to()->send()` (o Mailable não é enfileirado) e marca `sent`; o método `failed()` marca `failed`. Assim não é preciso listener nem header interno.

### T09.4 — `ResendAssignmentNotification`
- [ ] `handle(Assignment $assignment, User $actor): void` — o actor deve ser o owner (`resendAssignment`), o grupo deve estar `drawn`; marca `pending` e reenfileira. Limite: 1 reenvio a cada 10 min por assignment.
- [ ] UI (T08.5): botão "Reenviar" ao lado do participante na lista "Envio dos e-mails"; toast "E-mail reenviado para {nome}."
- [ ] O e-mail **sempre** vai para o giver (RN33), nunca para quem pediu o reenvio.

## Critérios de aceite

```gherkin
Cenário: Cada participante recebe seu e-mail
  Dado um grupo com Ana, Bia, Caio e Dani, todos com listas completas
  Quando a organizadora realiza o sorteio
  Então 4 e-mails "Seu amigo secreto de "Natal da Família" foi sorteado!" são enfileirados
  E cada e-mail tem exatamente um destinatário, que é o participante dono do par
  E o e-mail de cada participante contém o nome, o e-mail e os links da pessoa sorteada
  E nenhum e-mail é enviado para a organizadora sobre o par de outra pessoa

Cenário: Conteúdo do e-mail
  Dado que Bia tirou Caio, que tem 3 links na lista
  Então o e-mail de Bia contém "Caio", "caio@email.com" e os 3 links
  E contém "R$ 50,00 a R$ 100,00" e "24/12/2026"
  E contém um botão "Ver no app"

Cenário: Status de envio visível para a organizadora
  Dado que o e-mail de Caio falhou
  Quando a organizadora abre o grupo
  Então vê "Caio · Falhou" com o botão "Reenviar"
  E não vê quem Caio tirou

Cenário: Reenvio
  Quando a organizadora toca em "Reenviar" ao lado de Caio
  Então um novo e-mail é enfileirado para "caio@email.com"
  E vê "E-mail reenviado para Caio."
```

## Testes obrigatórios
- `tests/Feature/Mail/SecretFriendDrawnMailTest.php` — destinatário único, assunto, conteúdo (nome, e-mail, links, faixa, data, botão), links escapados e só `http(s)`, **não contém** dados de outros pares, fila e `afterCommit`, configuração de tentativas.
- `tests/Unit/Actions/Draw/SendAssignmentNotificationsTest.php` — enfileira para `pending` e `failed`, ignora `sent`.
- `tests/Unit/Actions/Draw/ResendAssignmentNotificationTest.php` — owner, não owner, status do grupo, intervalo.
- `tests/Feature/Draw/NotificationStatusTest.php` — transições `pending → sent` e `pending → failed`.
- `tests/Browser/DrawEmailTest.php` — cenários acima (com o mailer `array`).
