<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\ProductionGuard;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Random\Engine\Secure;
use Random\Randomizer;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Randomizer::class, fn (): Randomizer => new Randomizer(new Secure));
    }

    public function boot(): void
    {
        $production = $this->app->isProduction();

        ProductionGuard::check($production, config('mail.default'), config('app.debug'));

        Model::shouldBeStrict(! $production);
        Model::automaticallyEagerLoadRelationships();
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands($production);

        // Only force https when the configured URL is https (the site may start on plain http).
        if ($production && str_starts_with(config()->string('app.url'), 'https://')) {
            URL::forceHttps();
        }

        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        VerifyEmail::toMailUsing(fn (mixed $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject(__('Confirme seu e-mail'))
            ->greeting(__('Olá!'))
            ->line(__('Toque no botão abaixo para confirmar seu e-mail no Amigo Secreto.'))
            ->action(__('Confirmar e-mail'), $url)
            ->line(__('Se você não criou uma conta, ignore este e-mail.')));

        ResetPassword::toMailUsing(fn (mixed $notifiable, string $token): MailMessage => (new MailMessage)
            ->subject(__('Redefinir senha'))
            ->greeting(__('Olá!'))
            ->line(__('Recebemos um pedido para redefinir a senha da sua conta.'))
            ->action(__('Redefinir senha'), route('password.reset', [
                'token' => $token,
                'email' => $notifiable instanceof User ? $notifiable->email : null,
            ]))
            ->line(__('O link expira em :count minutos.', ['count' => config()->integer('auth.passwords.users.expire')]))
            ->line(__('Se você não pediu, nenhuma ação é necessária.')));
    }
}
