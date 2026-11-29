# 02 — Design system e UX mobile

Referência visual: **Vuexy** (Pixinvent), demo 1 — https://demos.pixinvent.com/vuexy-html-laravel-admin-template/demo-1

Usamos a *linguagem visual* do Vuexy (paleta, tipografia, cards suaves, badges tonais, ícones Tabler), adaptada para um layout de **aplicativo mobile**. Não copiamos HTML, CSS nem assets do template: tudo é recriado com Tailwind + TallStackUI.

## 1. Tokens

Definidos em `resources/css/app.css` via `@theme` do Tailwind v4 e repassados à personalização do TallStackUI.

### Cores

| Token | Claro | Escuro | Uso |
|-------|-------|--------|-----|
| `primary` | `#7367F0` | `#7367F0` | ações principais, links, item ativo |
| `primary-tonal` | `rgba(115,103,240,.16)` | idem | fundo de badges e ícones |
| `success` | `#28C76F` | idem | sorteio realizado, e-mail enviado |
| `warning` | `#FF9F43` | idem | convites pendentes, listas incompletas |
| `danger` | `#FF4C51` | idem | erros, ações destrutivas |
| `info` | `#00BAD1` | idem | dicas |
| `secondary` | `#808390` | idem | texto auxiliar |
| `body-bg` | `#F8F7FA` | `#25293C` | fundo da aplicação |
| `surface` | `#FFFFFF` | `#2F3349` | cards, sheets, barras |
| `heading` | `#444050` | `#E1DEF5` (≈ 90%) | títulos |
| `body` | `#6D6B77` | `#ACABC1` | texto |
| `border` | `#E6E6E8` | `#44485E` | divisórias |

Cada cor semântica tem variante **tonal** (16% de opacidade) para badges e avatares, como no Vuexy.

### Tipografia
- Fonte **Public Sans** (Google Fonts, pesos 400/500/600/700), com `system-ui` como fallback.
- Escala mobile: título de página 22px/600, título de card 18px/600, corpo 15px/400, auxiliar 13px.

### Formas e sombras
- Raio: cards `0.75rem` (um pouco maior que o Vuexy, para combinar com mobile), inputs e botões `0.5rem`, bottom sheet `1.25rem` só nos cantos superiores, pills `9999px`.
- Sombra do card: `0 3px 12px 0 rgba(47,43,61,.14)`; no escuro: `0 3px 12px 0 rgba(19,17,32,.2)`.
- Botão primário: `0 2px 6px 0 rgba(115,103,240,.3)`.

### Ícones
> **Divergência:** a implementação usa **Heroicons** (o conjunto padrão do TallStackUI). Para usar Tabler seria preciso outro pacote (BladeUI) e remapear os ícones internos dos componentes. Os equivalentes usados são `gift`, `home`, `users`, `user-circle`, `plus`, `envelope`, `link`, `calendar-days`, `banknotes`, `arrows-right-left` (sorteio), `lock-closed` (sigilo), `check` e `exclamation-triangle`. O ícone do WhatsApp é um SVG próprio (`<x-app.whatsapp-icon>`).

Plano original: **Tabler Icons**. Ícones-chave: `gift` (marca/grupo), `home`, `users`, `user-circle`, `plus`, `mail`, `link`, `calendar-event`, `cash`, `arrows-shuffle` (sorteio), `lock` (sigilo), `check`, `alert-triangle`.

### Tema escuro
Segue `prefers-color-scheme` e tem alternância no Perfil, guardada em `localStorage` via Alpine (`dark` na tag `<html>`). Sem flash: script inline no `<head>`.

## 2. App shell (layout `layouts/app.blade.php`)

```
┌───────────────────────────────┐  ← safe-area-inset-top
│ ←  Título da tela        ⋮    │  Top app bar (sticky, 56px, surface + sombra ao rolar)
├───────────────────────────────┤
│                               │
│   conteúdo rolável            │  padding 16px, max-width 640px centralizado
│   (cards empilhados)          │
│                               │
├───────────────────────────────┤
│  🏠 Início   (＋)   👤 Perfil  │  Bottom nav (fixa, 64px + safe-area-inset-bottom)
└───────────────────────────────┘
```

- **Mobile first.** Em telas ≥ 768px o conteúdo continua centralizado (máx. 640px), com o fundo `body-bg` e um padrão decorativo sutil. A navegação inferior continua: a experiência é a mesma do celular.
- **Top app bar:** botão voltar (quando não é a raiz), título, menu de contexto opcional (slot `actions`).
- **Bottom nav:** 3 destinos: **Início** (`home`), **Novo** (FAB central circular, primário, ícone `plus`, leva a `groups.create`) e **Perfil**. Item ativo em `primary` com indicador.
- **Layout guest** (login, cadastro, convite): sem bottom nav, ilustração/ícone `gift` no topo, card central.
- `<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">`, `theme-color` de acordo com o tema.

## 3. Comportamento "de aplicativo"

| Padrão | Implementação |
|--------|---------------|
| Navegação sem recarregar | `wire:navigate` em todos os links internos + `@persist` na bottom nav |
| Barra de progresso | progress bar do Livewire na cor `primary` |
| Transições | View Transitions API (`@view-transition` CSS) com fade/slide curto (150–200ms); respeita `prefers-reduced-motion` |
| Confirmações | **Bottom sheet** (slide do TallStackUI na posição `bottom`), nunca `confirm()` do navegador |
| Feedback | Toast no topo (TallStackUI `toast`) para sucesso e erro |
| Carregamento | `wire:loading` com spinner no botão e skeletons nos cards de lista (`wire:loading.delay`) |
| Alvos de toque | mínimo 44×44px; espaço de 8px entre ações |
| Formulários | um campo por linha, `inputmode`/`autocomplete` corretos (`email`, `new-password`, `url`), botão principal fixo no rodapé quando o formulário é longo |
| Estados vazios | ilustração (ícone tonal grande) + texto + CTA |
| Pull-to-refresh | fora de escopo da v1 |
| PWA | `manifest.webmanifest` (nome, ícones 192/512/maskable, `display: standalone`, `theme_color #7367F0`, `background_color`), service worker mínimo com página offline. Instalável no Android e iOS (meta tags Apple) |

## 4. Componentes Blade do projeto (`resources/views/components`)

Componentes próprios só quando o TallStackUI não cobrir o caso:

| Componente | Props | Descrição |
|------------|-------|-----------|
| `<x-app.top-bar>` | `title`, `back` (url\|null) | barra superior |
| `<x-app.bottom-nav>` | — | navegação inferior com FAB |
| `<x-app.page>` | `title`, `back` | página: top-bar + conteúdo + slot `footer` |
| `<x-app.card>` | `title?`, `subtitle?` | card no estilo Vuexy |
| `<x-app.stat>` | `icon`, `color`, `label`, `value` | mini card de estatística (ícone tonal + número) |
| `<x-app.avatar>` | `name`, `color?` | avatar com iniciais e cor tonal estável (hash do nome) |
| `<x-app.status-badge>` | `status` (enum) | badge tonal a partir de `label()`/`color()` do enum |
| `<x-app.empty-state>` | `icon`, `title`, `action?` | estado vazio |
| `<x-app.stepper>` | `steps`, `current` | indicador de passos do assistente |
| `<x-app.checklist-item>` | `done`, `label`, `hint?` | item do checklist de prontidão do sorteio |

Componentes TallStackUI usados: `input`, `password`, `date`, `currency` (máscara BRL), `tag` (lista de e-mails), `textarea`, `toggle`, `button`, `slide` (bottom sheet), `toast`, `dialog`, `badge`, `avatar`, `loading`.

## 5. Telas (wireframes de baixa fidelidade)

### Início (`home`)
- Saudação "Olá, {primeiro nome}" + avatar.
- Linha de stats: **Meus grupos**, **Participando**, **Próximo evento (dias)**.
- Card de destaque quando há sorteio feito: "🎁 Seu amigo secreto de *{grupo}* já foi sorteado" → `draw.mine`.
- Card de pendências: "Complete sua lista de desejos em *{grupo}*".
- Lista de grupos (card com título, data, badge de status, avatares empilhados dos participantes).

### Novo amigo secreto (wizard)
Stepper com 3 passos + revisão. Botões "Voltar" e "Continuar" fixos no rodapé. O estado fica no componente até o envio final.

### Grupo (`groups.show`)
- Header card: título, data (ícone `calendar-event`), faixa de valor (ícone `cash`), badge de status.
- **Organizador + status `open`:** card "Prontidão do sorteio" (checklist: ≥ 3 participantes, listas completas X/Y, convites pendentes N) + botão **Realizar sorteio** (desabilitado enquanto não estiver pronto).
- **Status `drawn`:** card de sucesso "Sorteio realizado em …" com ícone `lock` e o texto "Ninguém, nem o organizador, pode ver os pares." Para o participante: botão **Ver meu amigo secreto**.
- Atalhos: Participantes, Minha lista de desejos, Editar (organizador).
- **Organizador + status `open`:** card "Convide pelo WhatsApp" com o botão principal **verde WhatsApp** (`#25D366`, ícone `brand-whatsapp`, texto branco; é a única exceção à paleta, porque as pessoas reconhecem a marca), mais os botões secundários "Compartilhar…" (só aparece se `navigator.share` existir) e "Copiar link" (ícone `copy`, toast "Link copiado"). O menu ⋮ do card tem "Gerar novo link" e "Desativar link" (bottom sheets de confirmação).

### Meu amigo secreto
Card grande com avatar e nome, e-mail (toque para copiar), faixa de valor e data, lista de links (card por item com ícone `link`, apelido ou domínio, abre em nova aba).

## 6. Acessibilidade

- Contraste AA nos textos (validar `body` sobre `body-bg` nos dois temas).
- Todo ícone que é botão tem `aria-label`; a bottom nav usa `<nav aria-label="Navegação principal">` e `aria-current="page"`.
- Foco visível (`ring-primary`), ordem de tabulação lógica, sheets com trap de foco (TallStackUI).
- Mensagens de erro ligadas ao campo (`aria-describedby`).
