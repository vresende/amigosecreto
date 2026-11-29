# Amigo Secreto — Especificações

Este diretório reúne a especificação completa do projeto. **Nenhum código deve ser escrito antes de o spec da tarefa estar aprovado.** Cada tarefa tem seu próprio arquivo com subtasks, critérios de aceite e testes obrigatórios.

## Documentos base

| # | Documento | Conteúdo |
|---|-----------|----------|
| 00 | [Visão geral do produto](00-visao-geral.md) | Objetivo, personas, regras de negócio, glossário, fora de escopo |
| 01 | [Arquitetura](01-arquitetura.md) | Stack, decisões, padrão de Actions, modelo de dados, rotas, segurança |
| 02 | [Design system e UX mobile](02-design-system.md) | Tokens visuais (referência Vuexy), app shell, componentes, padrões de interação |
| 03 | [Qualidade e testes](03-qualidade-testes.md) | Estratégia Pest: unidade, tipos, feature, browser, arch, 100% de cobertura |

## Tarefas (ordem de execução)

| ID | Tarefa | Depende de | Status |
|----|--------|-----------|--------|
| [T01](tasks/T01-setup-projeto.md) | Setup do projeto e ferramentas de qualidade | — | ✅ |
| [T02](tasks/T02-base-actions-arquitetura.md) | Base de Actions, DTOs, enums e testes de arquitetura | T01 | ✅ |
| [T03](tasks/T03-design-system-app-shell.md) | Design system, app shell mobile e PWA | T01 | ✅ |
| [T04](tasks/T04-autenticacao.md) | Autenticação (cadastro, login, senha, perfil) | T02, T03 | ✅ |
| [T05](tasks/T05-grupos.md) | Criação e gestão de grupos de amigo secreto | T04 | ✅ |
| [T06](tasks/T06-convites.md) | Convites por e-mail e aceite via link | T05 | ✅ |
| [T06b](tasks/T06b-link-whatsapp.md) | Link de convite do grupo e compartilhamento pelo WhatsApp | T06 | ✅ |
| [T07](tasks/T07-lista-de-desejos.md) | Lista de desejos (3 a 5 links) | T06 | ✅ |
| [T08](tasks/T08-sorteio.md) | Sorteio | T07 | ✅ |
| [T09](tasks/T09-notificacao-resultado.md) | E-mail com o resultado do sorteio | T08 | ✅ |
| [T10](tasks/T10-meu-amigo-secreto.md) | Tela "Meu amigo secreto" | T08 | ✅ |
| [T11](tasks/T11-inicio-dashboard.md) | Tela inicial (dashboard) e lista de grupos | T05–T10 | ✅ |
| [T12](tasks/T12-deploy-directadmin.md) | Deploy em hospedagem DirectAdmin | T01–T11 | 🟨 |

Legenda: ⬜ não iniciado · 🟨 em andamento · ✅ concluído

> **Estado em 2026-11-29:** T01–T11 implementadas e verificadas (`composer test` verde: 433 testes em Arch/Unit/Feature/Browser, 100% de cobertura de linhas e de tipos, PHPStan nível máximo). T12 tem workflow de deploy, cron/agendador, trava de produção e guia em `docs/DEPLOY.md`, mas **ainda não foi executada no servidor**. Há também um ambiente Docker local (`docker-compose.yml`), que não estava no plano original.

## Convenções dos specs

- Cada subtask tem um ID (`T05.3`), uma descrição, os **arquivos esperados** e os **testes obrigatórios**.
- Critérios de aceite são escritos em Gherkin (`Dado / Quando / Então`) e cada cenário vira **um teste de comportamento** (Pest Browser ou Feature com Livewire).
- Uma tarefa só é ✅ quando cumpre a **Definition of Done** global (abaixo).

## Definition of Done (vale para todas as tarefas)

1. Todas as subtasks marcadas.
2. `composer test` verde, o que inclui:
   - `pest --coverage --min=100` (cobertura de linhas **100%**);
   - `pest --type-coverage --min=100` (cobertura de tipos **100%**);
   - testes de arquitetura (`tests/Arch`);
   - testes de browser (`tests/Browser`) da tarefa.
3. `composer lint` sem erros (Pint + PHPStan/Larastan nível máximo + Rector em modo dry-run).
4. Nenhum `@codeCoverageIgnore`, `@phpstan-ignore` ou `// @pest-ignore-type` sem justificativa escrita no PR.
5. Textos da interface em português do Brasil; identificadores de código em inglês.
6. Spec atualizado caso a implementação tenha divergido (o spec é a fonte da verdade).
