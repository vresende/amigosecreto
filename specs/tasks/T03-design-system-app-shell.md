# T03 — Design system, app shell mobile e PWA

**Depende de:** T01
**Objetivo:** implementar os tokens visuais, os layouts e os componentes base de `02-design-system.md`, para que as telas seguintes só montem conteúdo.

## Subtasks

### T03.1 — Tokens e tema
- [ ] `resources/css/app.css` com `@theme`: cores (claro/escuro), tonais, raios, sombras, fonte Public Sans.
- [ ] Personalização do TallStackUI (cores `primary`, raios e sombras) para casar com os tokens.
- [ ] Dark mode por classe `dark` em `<html>`, script inline anti-flash no `<head>`, store Alpine `theme` (`light`/`dark`/`system`) persistida em `localStorage` com `try/catch`.

### T03.2 — Layouts
- [ ] `layouts/app.blade.php`: `<x-app.top-bar>`, conteúdo central com `max-w-[640px]`, `<x-app.bottom-nav>` com `@persist('bottom-nav')`, toasts do TallStackUI, safe areas (`env(safe-area-inset-*)`).
- [ ] `layouts/guest.blade.php`: card central com a marca (ícone `gift` em círculo tonal primário + "Amigo Secreto").
- [ ] Barra de progresso do `wire:navigate` na cor primária.
- [ ] View Transitions com fallback e respeito a `prefers-reduced-motion`.

### T03.3 — Componentes `x-app.*`
- [ ] `top-bar`, `bottom-nav`, `page`, `card`, `stat`, `avatar`, `status-badge`, `empty-state`, `stepper`, `checklist-item`, conforme a tabela de `02-design-system.md` §4.
- [ ] `avatar`: cor estável derivada do nome (`crc32($name) % 6` sobre as 6 cores semânticas) e iniciais (até 2 letras, com acento preservado).
- [ ] `bottom-nav`: item ativo por `request()->routeIs()`, `aria-current="page"`, FAB central.

### T03.4 — PWA
- [ ] `public/manifest.webmanifest`, ícones 192/512/maskable (presente em fundo `#7367F0`), meta tags Apple (`apple-touch-icon`, `apple-mobile-web-app-capable`, `status-bar-style`).
- [ ] `public/sw.js`: cache da página offline e dos assets do build (estratégia *network first* para HTML); registro condicional (`'serviceWorker' in navigator`).
- [ ] `resources/views/offline.blade.php` (versão estática gerada em `public/offline.html` no build).

### T03.5 — Página de amostra de componentes (somente em ambiente local)
- [ ] Rota `/_ui` disponível **só** em `local` (registrada condicionalmente), mostrando todos os componentes nos dois temas, para revisão visual.

## Critérios de aceite

```gherkin
Cenário: App shell no celular
  Dado que estou logado num viewport de iPhone 14
  Quando abro "/inicio"
  Então vejo a barra superior com o título "Início"
  E vejo a navegação inferior com "Início", "Novo" e "Perfil"
  E o item "Início" está marcado como página atual
  E não há erros de JavaScript

Cenário: Navegação sem recarregar a página
  Dado que estou em "/inicio"
  Quando toco em "Perfil" na navegação inferior
  Então a URL muda para "/perfil" sem recarregar o documento
  E a navegação inferior continua a mesma instância (persistida)

Cenário: Tema escuro
  Dado que meu sistema está no modo escuro
  Quando abro qualquer página
  Então a tag html tem a classe "dark" desde o primeiro paint

Cenário: Instalável como app
  Quando abro "/entrar"
  Então a página referencia "manifest.webmanifest" com display "standalone"
```

## Testes obrigatórios
- `tests/Feature/Components/*Test.php` — render de cada componente Blade com props (`$this->blade(...)`), incluindo `avatar` (iniciais e cor estável) e `status-badge` (todos os status).
- `tests/Feature/UiPlaygroundRouteTest.php` — `/_ui` 404 fora de `local`.
- `tests/Browser/AppShellTest.php` — cenários acima.
