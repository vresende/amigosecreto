<?php

declare(strict_types=1);

use App\Actions\Auth\AuthenticateUser;
use App\Actions\Auth\DeleteAccount;
use App\Actions\Auth\RegisterUser;
use App\Actions\Auth\ResetUserPassword;
use App\Actions\Auth\SendPasswordResetLink;
use App\Actions\Auth\UpdatePassword;
use App\Actions\Auth\UpdateProfile;
use App\Data\RegisterUserData;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

describe('RegisterUser', function (): void {
    it('RN01/RN04: creates an unverified user and fires Registered', function (): void {
        Event::fake([Registered::class]);

        $user = resolve(RegisterUser::class)->handle(new RegisterUserData(' Ana Souza ', ' Ana@Email.com ', 'segredo123'));

        expect($user->name)->toBe('Ana Souza')
            ->and($user->email)->toBe('ana@email.com')
            ->and($user->hasVerifiedEmail())->toBeFalse()
            ->and(Hash::check('segredo123', $user->password))->toBeTrue();

        Event::assertDispatched(Registered::class);
    });

    it('RN04: can create a verified user without firing Registered', function (): void {
        Event::fake([Registered::class]);

        $user = resolve(RegisterUser::class)->handle(new RegisterUserData('Bia', 'bia@email.com', 'segredo123'), markEmailAsVerified: true);

        expect($user->hasVerifiedEmail())->toBeTrue();
        Event::assertNotDispatched(Registered::class);
    });
});

describe('AuthenticateUser', function (): void {
    it('logs the user in with normalized e-mail', function (): void {
        $user = User::factory()->create(['email' => 'ana@email.com', 'password' => 'segredo123']);

        $logged = resolve(AuthenticateUser::class)->handle(' ANA@email.com', 'segredo123', true, 'key');

        expect($logged->is($user))->toBeTrue()
            ->and(Auth::check())->toBeTrue();
    });

    it('rejects wrong credentials', function (): void {
        User::factory()->create(['email' => 'ana@email.com']);

        resolve(AuthenticateUser::class)->handle('ana@email.com', 'wrong', false, 'key');
    })->throws(ValidationException::class, 'E-mail ou senha incorretos.');

    it('RN03: blocks after 5 failed attempts', function (): void {
        User::factory()->create(['email' => 'ana@email.com']);
        $action = resolve(AuthenticateUser::class);

        foreach (range(1, 5) as $attempt) {
            try {
                $action->handle('ana@email.com', 'wrong', false, 'throttle-key');
            } catch (ValidationException) {
            }
        }

        $action->handle('ana@email.com', 'password1', false, 'throttle-key');
    })->throws(ValidationException::class, 'Muitas tentativas.');
});

describe('Password reset', function (): void {
    it('sends the reset link without revealing whether the account exists', function (): void {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@email.com']);

        resolve(SendPasswordResetLink::class)->handle(' ANA@email.com ');
        resolve(SendPasswordResetLink::class)->handle('naoexiste@email.com');

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
    });

    it('resets the password with a valid token', function (): void {
        Event::fake([PasswordReset::class]);
        $user = User::factory()->create(['email' => 'ana@email.com']);
        $token = Password::createToken($user);

        resolve(ResetUserPassword::class)->handle($token, 'ANA@email.com', 'novaSenha9');

        expect(Hash::check('novaSenha9', $user->fresh()->password))->toBeTrue();
        Event::assertDispatched(PasswordReset::class);
    });

    it('rejects an invalid token', function (): void {
        User::factory()->create(['email' => 'ana@email.com']);

        resolve(ResetUserPassword::class)->handle('invalid', 'ana@email.com', 'novaSenha9');
    })->throws(ValidationException::class, 'inválido ou expirou');
});

describe('Profile', function (): void {
    it('updates the name keeping the verification when the e-mail is the same', function (): void {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@email.com']);

        resolve(UpdateProfile::class)->handle($user, ' Ana Maria ', 'ANA@email.com');

        expect($user->fresh()->name)->toBe('Ana Maria')
            ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
        Notification::assertNothingSent();
    });

    it('requires a new verification when the e-mail changes', function (): void {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@email.com']);

        resolve(UpdateProfile::class)->handle($user, 'Ana', 'nova@email.com');

        expect($user->fresh()->email)->toBe('nova@email.com')
            ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
        Notification::assertSentTo($user, VerifyEmail::class);
    });

    it('changes the password when the current one matches', function (): void {
        $user = User::factory()->create();

        resolve(UpdatePassword::class)->handle($user, 'password1', 'outraSenha2');

        expect(Hash::check('outraSenha2', $user->fresh()->password))->toBeTrue();
    });

    it('refuses to change the password with a wrong current one', function (): void {
        resolve(UpdatePassword::class)->handle(User::factory()->create(), 'wrong', 'outraSenha2');
    })->throws(ValidationException::class, 'A senha atual está incorreta.');
});

describe('DeleteAccount', function (): void {
    it('deletes the account and owned groups', function (): void {
        $group = createReadyGroup(3);
        $owner = $group->owner;

        resolve(DeleteAccount::class)->handle($owner, 'password1');

        expect(User::query()->find($owner->id))->toBeNull()
            ->and(Group::query()->find($group->id))->toBeNull();
    });

    it('requires the right password', function (): void {
        resolve(DeleteAccount::class)->handle(User::factory()->create(), 'wrong');
    })->throws(ValidationException::class, 'A senha está incorreta.');

    it('refuses while participating in an upcoming drawn group', function (): void {
        $group = Group::factory()->drawn()->create(['event_date' => now()->addWeek()->toDateString()]);
        $participant = Participant::factory()->for($group)->create();

        resolve(DeleteAccount::class)->handle($participant->user, 'password1');
    })->throws(ValidationException::class, 'já sorteado');

    it('allows deleting after the event of a drawn group', function (): void {
        $group = Group::factory()->drawn()->create(['event_date' => now()->addWeek()->toDateString()]);
        $participant = Participant::factory()->for($group)->create();
        $this->travel(8)->days();

        resolve(DeleteAccount::class)->handle($participant->user, 'password1');

        expect(User::query()->find($participant->user_id))->toBeNull();
    });
});
