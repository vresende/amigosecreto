# Amigo Secreto 🎁

[![CI](https://github.com/vresende/amigosecreto/actions/workflows/ci.yml/badge.svg)](https://github.com/vresende/amigosecreto/actions/workflows/ci.yml)

Sorteio e gestão de amigo secreto com cara de aplicativo mobile. Quem organiza cria o grupo (data, título, faixa de valor), convida por e-mail ou **pelo WhatsApp**, cada participante cadastra de 3 a 5 links de presentes e, no sorteio, todos recebem por e-mail quem tiraram. **Ninguém, nem o organizador, vê o resultado dos outros.**

**Stack:** Laravel 13 · Livewire 4 · Alpine.js · Tailwind CSS 4 · TallStackUI · MySQL · Pest 4 · PHP 8.3

## Rodando localmente com Docker

```bash
docker compose up -d
docker compose exec app php artisan db:seed   # opcional: dados de exemplo
```

| Serviço | Endereço |
|---------|----------|
| App | http://localhost:8000 |
| Mailpit (e-mails enviados) | http://localhost:8026 |
| MySQL | `localhost:33060` (usuário `amigosecreto`, senha `secret`) |

Com o seed: entre como `ana@example.com` / `password1`. O grupo "Natal da Família" já está pronto para o sorteio.

Portas configuráveis: `APP_PORT`, `MAILPIT_PORT`, `MYSQL_PORT` (ex.: `APP_PORT=8080 docker compose up -d`).

## Rodando sem Docker

Requisitos: PHP 8.3 (com `pdo_mysql`, `intl`, `bcmath`, `zip` e PCOV para cobertura), Composer, Node 22 e um MySQL 8.

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate   # ajuste DB_* no .env
php artisan migrate --seed
php artisan serve
php artisan queue:work   # em outro terminal, para enviar os e-mails
```

## Qualidade

```bash
composer lint            # Pint + Rector + PHPStan (nível max, sem baseline)
composer test:types      # cobertura de tipos 100%
composer test:coverage   # Arch + Unit + Feature com cobertura de linhas 100%
composer test:browser    # comportamento no Chromium (viewport de iPhone)
composer test            # tudo acima
```

Os testes usam MySQL (banco `amigosecreto_test`; veja `phpunit.xml`). Para os testes de browser: `npx playwright install chromium`.

## Documentação

- [Especificações (produto, arquitetura, design, testes e tarefas)](specs/README.md)
- [Deploy no DirectAdmin](docs/DEPLOY.md)
