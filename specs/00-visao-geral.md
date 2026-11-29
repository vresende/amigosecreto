# 00 — Visão geral do produto

## 1. Objetivo

Aplicação web, com comportamento de **aplicativo mobile**, para criar e gerenciar grupos de amigo secreto: o organizador cria o grupo, convida as pessoas por e-mail, cada participante cadastra sua lista de desejos e, no sorteio, cada um recebe por e-mail quem tirou, com os links dos presentes desejados. **Ninguém, nem o organizador, consegue ver o resultado de outra pessoa.**

## 2. Personas

| Persona | Descrição | Pode |
|---------|-----------|------|
| **Visitante** | Pessoa sem conta | Criar conta, fazer login, abrir link de convite |
| **Organizador** | Usuário que criou o grupo (dono) | Tudo do participante + editar grupo, convidar, reenviar e revogar convites, remover participantes, cancelar o grupo, **iniciar o sorteio** |
| **Participante** | Usuário que aceitou um convite (o organizador também é participante quando marca "eu também participo") | Ver dados do grupo e lista de participantes, manter sua lista de desejos, ver **apenas o seu** amigo secreto após o sorteio |

## 3. Jornadas principais

### J1 — Organizador cria um amigo secreto
1. Cria conta (nome, e-mail, senha) ou faz login.
2. Toca em **"Novo amigo secreto"** e preenche um assistente em 3 passos:
   - **Dados:** título, data do evento, descrição opcional, "Eu também participo" (marcado por padrão).
   - **Valores:** valor mínimo e valor máximo do presente (R$).
   - **Convites:** lista de e-mails dos convidados.
3. Revisa e confirma. O grupo é criado com status **Aberto** e os convites são enviados por e-mail.
4. Se participa, é levado para cadastrar sua lista de desejos.

### J2 — Convidado entra no grupo
1. Recebe o e-mail e toca em **"Aceitar convite"** (link com token único).
2. Se **não tem conta**: vê o formulário de cadastro com o e-mail já preenchido e bloqueado; informa nome, senha e confirmação. A conta é criada já com e-mail verificado (o token prova a posse do e-mail).
3. Se **já tem conta**: faz login e o convite é aceito.
4. É levado ao cadastro da lista de desejos (1 a 5 links) e marca que está pronto(a) para o sorteio.

### J2b — Convidado entra pelo link compartilhado no WhatsApp
1. Na tela do grupo, o organizador toca em **"Compartilhar no WhatsApp"**. O WhatsApp abre com uma mensagem pronta e o **link de convite do grupo** (o mesmo link serve para todos). No celular, também há o botão "Compartilhar…", que usa o menu nativo (Web Share API), e o botão "Copiar link".
2. Qualquer pessoa com o link vê o card do grupo e:
   - se **não tem conta**: informa nome, e-mail, senha e confirmação. A conta é criada, a pessoa entra no grupo e recebe um e-mail de confirmação do endereço;
   - se **já tem conta**: faz login e entra no grupo;
   - se **já está logada**: toca em "Participar".
3. É levada ao cadastro da lista de desejos.
4. Antes do sorteio, ela precisa confirmar o e-mail (o resultado chega por e-mail, então o endereço precisa ser real).

### J3 — Organizador realiza o sorteio
1. Na tela do grupo, vê o checklist de prontidão (participantes suficientes, listas completas, convites pendentes).
2. Toca em **"Realizar sorteio"**, confirma em um bottom sheet.
3. O sistema sorteia, grava o resultado e envia um e-mail para cada participante.
4. O organizador vê apenas "Sorteio realizado em dd/mm/aaaa às hh:mm" e o status de envio dos e-mails (enviado/falhou), **sem saber quem tirou quem**.

### J4 — Participante consulta seu amigo secreto
1. Recebe o e-mail com nome, e-mail e links de presentes da pessoa sorteada, mais data e faixa de valor.
2. No app, a tela **"Meu amigo secreto"** mostra as mesmas informações (com a lista de desejos sempre atualizada).

## 4. Regras de negócio

Cada regra tem um ID e deve ter pelo menos um teste que a referencie no nome ou descrição (`it('RN05: ...')`).

### Conta
- **RN01** — E-mail é único no sistema e tratado em minúsculas, sem espaços.
- **RN02** — Senha com no mínimo 8 caracteres, contendo letras e números (`Password::min(8)->letters()->numbers()`), e confirmação.
- **RN03** — Login com limite de 5 tentativas por minuto por e-mail + IP.
- **RN04** — Quem se cadastra pelo fluxo normal precisa verificar o e-mail para criar grupos; quem se cadastra pelo convite já entra verificado.

### Grupo
- **RN05** — Título obrigatório, de 3 a 80 caracteres.
- **RN06** — Data do evento obrigatória e deve ser **hoje ou futura** na criação e edição.
- **RN07** — Valor mínimo ≥ R$ 0,00; valor máximo > 0 e **≥ valor mínimo**; ambos até R$ 100.000,00. São armazenados em centavos.
- **RN08** — Status possíveis: `open` (Aberto), `drawn` (Sorteado), `cancelled` (Cancelado). Transições permitidas: `open → drawn` e `open → cancelled`. Não há outra transição.
- **RN09** — Só o organizador edita o grupo, e só enquanto estiver `open`.
- **RN10** — O organizador escolhe se também participa. Se participar, conta como participante para todas as regras.
- **RN11** — Um grupo `cancelled` fica somente leitura e seus convites pendentes são revogados.

### Convites
- **RN12** — Lista de e-mails válidos, sem duplicados (comparação em minúsculas), no máximo 100 por grupo, sem o e-mail do próprio organizador e sem e-mails de quem já participa.
- **RN13** — Um convite pertence a um e-mail e a um grupo (único por par). O token tem 64 caracteres aleatórios; no banco é guardado **somente o hash SHA-256**.
- **RN14** — Convite só pode ser aceito se estiver `pending` e o grupo estiver `open`. Status: `pending`, `accepted`, `revoked`.
- **RN15** — Um usuário logado só aceita convites endereçados ao seu próprio e-mail.
- **RN16** — O organizador pode reenviar um convite pendente (no máximo 1 reenvio a cada 10 minutos por convite) ou revogá-lo.
- **RN17** — Novos convites só podem ser enviados enquanto o grupo está `open`.

### Link de convite do grupo (WhatsApp)
- **RN35** — Cada grupo tem **um link de convite compartilhável**, criado junto com o grupo e ativo por padrão. O token tem 48 caracteres aleatórios. No banco ficam o **hash SHA-256** (para busca) e o token **criptografado** (para o organizador conseguir exibir e compartilhar de novo).
- **RN36** — Só o organizador vê, compartilha, **desativa/reativa** ou **gera um novo link** (o anterior deixa de funcionar na hora). Isso só é possível com o grupo `open`.
- **RN37** — O link só funciona com o grupo `open` e o link ativo. Ao entrar pelo link valem as mesmas regras de participação (RN18) e o limite de **100 participantes** por grupo.
- **RN38** — Quem cria conta pelo link **não** entra com e-mail verificado (diferente do convite por e-mail, RN04): recebe o e-mail de verificação e pode usar o app normalmente, mas o sorteio exige que **todos os participantes tenham e-mail verificado** (ver RN27a).
- **RN39** — A mensagem do WhatsApp é gerada pelo sistema: "🎁 Você foi convidado(a) para o amigo secreto *{título}* ({data}, presentes de {faixa}). Entre pelo link: {url}". A URL usa `https://wa.me/?text={mensagem codificada}` (abre o app no celular e o WhatsApp Web no computador). Não pedimos nem guardamos telefones.
- **RN40** — Quando um e-mail com convite pendente entra pelo link do grupo, esse convite é marcado como `accepted` automaticamente.

### Participantes
- **RN18** — Um usuário participa no máximo uma vez de cada grupo.
- **RN19** — O organizador pode remover um participante enquanto o grupo está `open`; a lista de desejos da pessoa naquele grupo é apagada. O organizador não pode remover a si mesmo (ele desmarca "eu também participo" na edição).
- **RN20** — Um participante pode sair do grupo enquanto estiver `open`.

### Lista de desejos
- **RN21** — A lista é **por participante e por grupo** (posso querer coisas diferentes em grupos diferentes).
- **RN22** — De **1 a 5** itens (alterado em 2026-11-30; antes eram 3 a 5). Cada item tem URL obrigatória (`http`/`https`, até 2048 caracteres) e um apelido opcional (até 80 caracteres).
- **RN23** — URLs duplicadas na mesma lista não são permitidas.
- **RN24** — A lista pode ser editada a qualquer momento enquanto o grupo não estiver cancelado, inclusive depois do sorteio (o e-mail traz um retrato do momento do sorteio; o app mostra a versão atual).

- **RN41** — O participante marca **"Estou pronto(a) para o sorteio"**, na lista de desejos ou na tela do grupo. Só é possível marcar com **pelo menos 1 link** salvo e enquanto o grupo está `open`; também dá para desmarcar. Editar a lista não desmarca a prontidão. O organizador vê quem está pronto.

### Sorteio
- **RN25** — Só o organizador inicia o sorteio, e só com o grupo `open`.
- **RN26** — São necessários **no mínimo 3 participantes**.
- **RN27** — Todos os participantes precisam estar **prontos para o sorteio** (RN41).
- **RN27a** — Todos os participantes precisam ter o **e-mail verificado** (relevante para quem entrou pelo link do grupo, RN38). O organizador vê quem falta e pode pedir o reenvio do e-mail de verificação dessas pessoas.
- **RN28** — Convites pendentes não impedem o sorteio, mas o organizador é avisado e, ao confirmar, eles são revogados.
- **RN29** — **Ninguém tira a si mesmo.** Todo participante dá exatamente um presente e recebe exatamente um presente.
- **RN30** — O sorteio usa gerador aleatório criptograficamente seguro e é **feito uma única vez**: não existe "sortear de novo".
- **RN31** — O resultado é **secreto**: nenhuma tela, endpoint, e-mail, log ou notificação mostra a um usuário o amigo secreto de outro. O organizador vê apenas que o sorteio aconteceu e o status de envio dos e-mails.
- **RN32** — Após o sorteio, cada participante recebe um e-mail com: título do grupo, data do evento, faixa de valor, **nome e e-mail** da pessoa sorteada e os **links** da lista de desejos dela.
- **RN33** — O organizador pode pedir o **reenvio** do e-mail de um participante (quando falhou, por exemplo). O e-mail vai sempre para o próprio participante, nunca para o organizador.
- **RN34** — O sorteio é atômico: ou todos os pares são gravados e o grupo passa para `drawn`, ou nada muda. Dois cliques simultâneos não podem gerar dois sorteios (lock pessimista no grupo).

## 5. Glossário

| Termo (UI) | Termo (código) | Significado |
|------------|----------------|-------------|
| Amigo secreto / grupo | `Group` | O evento com seus participantes |
| Organizador | `owner` | Usuário que criou o grupo |
| Participante | `Participant` | Vínculo usuário ↔ grupo |
| Convite | `Invitation` | Convite enviado a um e-mail |
| Link de convite do grupo | `Group::share_token` | Link único do grupo para compartilhar no WhatsApp |
| Lista de desejos | `WishlistItem` | Links de produtos de um participante em um grupo |
| Sorteio | `Draw` (ação) | Geração dos pares |
| Par sorteado | `Assignment` | "Quem dá" (`giver`) → "quem recebe" (`receiver`) |

## 6. Fora de escopo (v1)

- Login social, autenticação em dois fatores.
- Restrições do tipo "fulano não pode tirar ciclano" (ficam para a v2; o algoritmo deve ser isolado para permitir isso).
- Chat e mensagens anônimas.
- Busca de preço ou prévia (scraping) dos links.
- Pagamentos.
- App nativo — o "app" é um PWA instalável.
- Vários idiomas (somente pt-BR, mas todos os textos passam por `__()` para permitir tradução futura).
