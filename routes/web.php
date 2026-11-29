<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Draw\MySecretFriend;
use App\Livewire\Groups\Create;
use App\Livewire\Groups\Edit;
use App\Livewire\Groups\Index;
use App\Livewire\Groups\Join;
use App\Livewire\Groups\Participants;
use App\Livewire\Groups\Show;
use App\Livewire\Home;
use App\Livewire\Invitations\Accept;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Wishlist\Edit as WishlistEdit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(Auth::check() ? 'home' : 'login'))->name('welcome');

Route::middleware('guest')->group(function (): void {
    Route::livewire('/entrar', Login::class)->name('login');
    Route::livewire('/cadastro', Register::class)->name('register');
    Route::livewire('/esqueci-a-senha', ForgotPassword::class)->name('password.request');
    Route::livewire('/redefinir-senha/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('throttle:20,1')->group(function (): void {
    Route::livewire('/convite/{token}', Accept::class)->name('invitations.accept');
    Route::livewire('/g/{token}', Join::class)->name('groups.join');
});

Route::middleware('auth')->group(function (): void {
    Route::livewire('/verificar-email', VerifyEmail::class)->name('verification.notice');
    Route::get('/verificar-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/sair', LogoutController::class)->name('logout');

    Route::livewire('/inicio', Home::class)->name('home');
    Route::livewire('/perfil', ProfileEdit::class)->name('profile.edit');

    Route::livewire('/grupos', Index::class)->name('groups.index');
    Route::livewire('/grupos/novo', Create::class)->middleware('verified')->name('groups.create');
    Route::livewire('/grupos/{group}', Show::class)->middleware('can:view,group')->name('groups.show');
    Route::livewire('/grupos/{group}/editar', Edit::class)->middleware('can:update,group')->name('groups.edit');
    Route::livewire('/grupos/{group}/participantes', Participants::class)->middleware('can:view,group')->name('groups.participants');
    Route::livewire('/grupos/{group}/lista-de-desejos', WishlistEdit::class)->middleware('can:manageWishlist,group')->name('wishlist.edit');
    Route::livewire('/grupos/{group}/meu-amigo-secreto', MySecretFriend::class)->middleware('can:viewOwnAssignment,group')->name('draw.mine');
});
