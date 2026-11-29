<?php

declare(strict_types=1);

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

describe('Login', function (): void {
    it('renders with the e-mail prefilled from the query string', function (): void {
        $this->get(route('login', ['email' => 'bia@email.com']))
            ->assertOk()
            ->assertSee('Bem-vindo(a) de volta!')
            ->assertSee('bia@email.com');
    });

    it('logs in and goes home', function (): void {
        User::factory()->create(['email' => 'ana@email.com', 'password' => 'segredo123']);

        Livewire::test(Login::class)
            ->set('email', 'ana@email.com')
            ->set('password', 'segredo123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticated();
    });

    it('validates and reports wrong credentials', function (): void {
        Livewire::test(Login::class)->call('login')->assertHasErrors(['email' => 'required', 'password' => 'required']);

        Livewire::test(Login::class)
            ->set('email', 'ana@email.com')
            ->set('password', 'errada')
            ->call('login')
            ->assertHasErrors('email')
            ->assertSee('E-mail ou senha incorretos.');
    });
});

describe('Register', function (): void {
    it('RN01: creates the account and asks for verification', function (): void {
        Notification::fake();

        Livewire::test(Register::class)
            ->set('name', 'Ana Souza')
            ->set('email', ' Ana@Email.com ')
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ana@email.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmailNotification::class);
        $this->assertAuthenticatedAs($user);
    });

    it('RN02: validates the fields', function (string $field, mixed $value, string $rule): void {
        User::factory()->create(['email' => 'ana@email.com']);

        Livewire::test(Register::class)
            ->set('name', 'Ana')
            ->set('email', 'nova@email.com')
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->set($field, $value)
            ->call('register')
            ->assertHasErrors([str_replace('_confirmation', '', $field) => $rule]);
    })->with([
        ['name', '', 'required'],
        ['email', 'nao-e-email', 'email'],
        ['email', 'ANA@email.com', 'unique'],
        ['password', 'abcdefgh', Illuminate\Validation\Rules\Password::class],
        ['password', '12345678', Illuminate\Validation\Rules\Password::class],
        ['password', 'abc12', Illuminate\Validation\Rules\Password::class],
        ['password_confirmation', 'outra123', 'confirmed'],
    ]);

    it('shows the friendly duplicated e-mail message', function (): void {
        User::factory()->create(['email' => 'ana@email.com']);

        Livewire::test(Register::class)
            ->set('name', 'Ana')->set('email', 'ana@email.com')
            ->set('password', 'segredo123')->set('password_confirmation', 'segredo123')
            ->call('register')
            ->assertSee('Este e-mail já está em uso.');
    });

    it('throttles registrations per IP', function (): void {
        foreach (range(1, 6) as $i) {
            $component = Livewire::test(Register::class)
                ->set('name', 'Pessoa')->set('email', "p{$i}@email.com")
                ->set('password', 'segredo123')->set('password_confirmation', 'segredo123')
                ->call('register');
        }

        $component->assertHasErrors('email');
        expect(User::query()->count())->toBe(5);
    });
});

describe('ForgotPassword', function (): void {
    it('shows the same confirmation for existing and unknown e-mails', function (string $email): void {
        Notification::fake();
        User::factory()->create(['email' => 'ana@email.com']);

        Livewire::test(ForgotPassword::class)
            ->set('email', $email)
            ->call('send')
            ->assertSet('sent', true)
            ->assertSee('Se houver uma conta com este e-mail');
    })->with(['ana@email.com', 'naoexiste@email.com']);

    it('throttles requests per e-mail', function (): void {
        Notification::fake();
        $component = Livewire::test(ForgotPassword::class)->set('email', 'ana@email.com');

        foreach (range(1, 3) as $i) {
            $component->call('send');
        }

        $component->set('sent', false)->call('send')->assertHasErrors('email');
    });

    it('validates the e-mail', function (): void {
        Livewire::test(ForgotPassword::class)->call('send')->assertHasErrors(['email' => 'required']);
    });
});

describe('ResetPassword', function (): void {
    it('resets the password and goes to login', function (): void {
        $user = User::factory()->create(['email' => 'ana@email.com']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'ana@email.com']))->assertOk()->assertSee('ana@email.com');

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@email.com')
            ->set('password', 'novaSenha9')
            ->set('password_confirmation', 'novaSenha9')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));
    });

    it('reports an invalid token', function (): void {
        User::factory()->create(['email' => 'ana@email.com']);

        Livewire::test(ResetPassword::class, ['token' => 'invalid'])
            ->set('email', 'ana@email.com')
            ->set('password', 'novaSenha9')
            ->set('password_confirmation', 'novaSenha9')
            ->call('resetPassword')
            ->assertHasErrors('email');
    });
});

describe('VerifyEmail', function (): void {
    it('resends the verification once per minute', function (): void {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $component = Livewire::actingAs($user)->test(VerifyEmail::class)
            ->assertSee($user->email)
            ->call('resend');

        $component->call('resend');

        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    });

    it('sends verified users home', function (): void {
        Livewire::actingAs(User::factory()->create())->test(VerifyEmail::class)->assertRedirect(route('home'));
    });
});

it('uses translated notification e-mails', function (): void {
    $user = User::factory()->create(['email' => 'ana@email.com']);

    $verify = (new VerifyEmailNotification)->toMail($user);
    $reset = (new ResetPasswordNotification('token'))->toMail($user);

    expect($verify->subject)->toBe('Confirme seu e-mail')
        ->and($verify->actionText)->toBe('Confirmar e-mail')
        ->and($reset->subject)->toBe('Redefinir senha')
        ->and($reset->actionUrl)->toContain('/redefinir-senha/token')
        ->and($reset->actionUrl)->toContain('email=ana%40email.com');
});
