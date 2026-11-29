# T04 — Autenticação (cadastro, login, senha, perfil)

**Depende de:** T02, T03
**Regras:** RN01, RN02, RN03, RN04
**Objetivo:** fluxos de conta escritos com Actions + Livewire, sem starter kit.

## Subtasks

### T04.1 — Actions de conta
| Action | Assinatura | Comportamento |
|--------|-----------|---------------|
| `RegisterUser` | `handle(RegisterUserData $data, bool $markEmailAsVerified = false): User` | cria o usuário (e-mail normalizado), dispara `Registered` só quando não está verificado |
| `AuthenticateUser` | `handle(string $email, string $password, bool $remember, string $throttleKey): User` | rate limit (RN03) com `RateLimiter`; lança `ValidationException` com mensagem de tentativas restantes ou tempo de bloqueio; faz `Auth::attempt`. **Exceção documentada à regra "Actions não usam `auth()`":** é a Action de autenticação |
| `SendPasswordResetLink` | `handle(string $email): void` | usa o broker; responde igual existindo ou não o e-mail (não revela contas) |
| `ResetUserPassword` | `handle(ResetPasswordData $data): void` | troca a senha, gira o `remember_token`, dispara `PasswordReset` |
| `UpdateProfile` | `handle(User $user, string $name, string $email): User` | se o e-mail mudar, zera `email_verified_at` e reenvia a verificação |
| `UpdatePassword` | `handle(User $user, string $current, string $new): void` | confere a senha atual (`InvalidArgumentException` → erro no campo) |
| `DeleteAccount` | `handle(User $user, string $password): void` | apaga a conta; grupos dos quais é owner com status `open` são cancelados antes (usa `CancelGroup` do T05; até lá, a subtask fica pendente e é concluída no T05) |

### T04.2 — Form objects
- [ ] `LoginForm`, `RegisterForm`, `ForgotPasswordForm`, `ResetPasswordForm`, `ProfileForm`, `PasswordForm` em `App\Livewire\Forms` com atributos `#[Validate]` em pt-BR.

### T04.3 — Telas (layout guest)
- [ ] `Auth\Login` — e-mail, senha (com mostrar/ocultar), "manter conectado", links "Esqueci a senha" e "Criar conta". Aceita `?email=` para pré-preencher (vindo do convite) e respeita `redirect()->intended()`.
- [ ] `Auth\Register` — nome, e-mail, senha, confirmação.
- [ ] `Auth\ForgotPassword`, `Auth\ResetPassword`.
- [ ] `Auth\VerifyEmail` — aviso + botão reenviar (throttle 1/min) + sair.
- [ ] Controller invocável de verificação (`EmailVerificationRequest`) e de logout.
- [ ] E-mails de verificação e de redefinição de senha em pt-BR com o visual do app (tema de Markdown mail personalizado com a cor primária e o logo).

### T04.4 — Perfil (layout app)
- [ ] `Profile\Edit` com seções em cards: Dados pessoais, Alterar senha, Aparência (tema claro/escuro/sistema, Alpine), Sair, Excluir conta (bottom sheet pedindo a senha).

### T04.5 — Rotas e middleware
- [ ] Rotas de `01-arquitetura.md` §5 para auth e perfil; redirecionamentos `guest → /inicio` e `auth → /entrar`.

## Critérios de aceite

```gherkin
Cenário: Cadastro com sucesso
  Dado que estou em "/cadastro"
  Quando preencho nome "Ana Souza", e-mail " Ana@Email.com ", senha "segredo123" e confirmação "segredo123"
  E toco em "Criar conta"
  Então sou redirecionado para "/verificar-email"
  E existe um usuário com e-mail "ana@email.com"
  E um e-mail de verificação foi enviado para "ana@email.com"

Cenário: Senha fraca
  Quando me cadastro com a senha "abcdefgh"
  Então vejo o erro "O campo senha deve conter pelo menos um número." (texto do pacote de tradução pt-BR)

Cenário: E-mail já cadastrado
  Dado que existe um usuário com e-mail "ana@email.com"
  Quando me cadastro com o e-mail "ANA@email.com"
  Então vejo o erro "Este e-mail já está em uso."

Cenário: Login com sucesso
  Dado que existe um usuário verificado "ana@email.com" com senha "segredo123"
  Quando entro com essas credenciais
  Então sou levado para "/inicio"

Cenário: Bloqueio após tentativas
  Quando erro a senha 5 vezes seguidas
  Então na 6ª tentativa vejo "Muitas tentativas. Tente novamente em 60 segundos."

Cenário: Usuário não verificado não cria grupo
  Dado que estou logado com e-mail não verificado
  Quando acesso "/grupos/novo"
  Então sou redirecionado para "/verificar-email"

Cenário: Redefinir senha
  Dado que pedi a redefinição para "ana@email.com"
  Quando abro o link do e-mail e informo a nova senha "novaSenha9"
  Então consigo entrar com "novaSenha9"

Cenário: Esqueci a senha não revela contas
  Quando peço redefinição para "naoexiste@email.com"
  Então vejo a mesma mensagem de sucesso exibida para e-mails existentes
```

## Testes obrigatórios
- `tests/Unit/Actions/Auth/*Test.php` — uma por Action, incluindo rate limit (RN03) e normalização de e-mail (RN01).
- `tests/Feature/Livewire/Auth/*Test.php` — validação de cada campo (datasets), redirects, intended URL, `?email=` pré-preenchido.
- `tests/Feature/Auth/EmailVerificationTest.php`, `LogoutTest.php`, `MiddlewareTest.php`.
- `tests/Feature/Livewire/Profile/EditTest.php`.
- `tests/Browser/AuthTest.php` — cenários acima.
