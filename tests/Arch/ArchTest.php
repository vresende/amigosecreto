<?php

declare(strict_types=1);

use App\Exceptions\Domain\DomainException;
use App\Jobs\SendAssignmentEmail;
use App\Livewire\Draw\MySecretFriend;
use App\Livewire\Groups\Show;
use App\Livewire\Home;
use App\Mail\SecretFriendDrawnMail;
use App\Models\Assignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Form;

arch()->preset()->php();

arch()->preset()->security();

arch('strict types everywhere')
    ->expect('App')
    ->toUseStrictTypes();

arch('actions are final readonly classes with a handle method')
    ->expect('App\Actions')
    ->toBeClasses()
    ->toBeFinal()
    ->toBeReadonly()
    ->toHaveMethod('handle');

arch('actions do not depend on the HTTP layer')
    ->expect('App\Actions')
    ->not->toUse([
        Request::class,
        'request',
        'session',
        'auth',
        'App\Livewire',
    ]);

arch('data objects are final readonly')
    ->expect('App\Data')
    ->toBeFinal()
    ->toBeReadonly();

arch('queries are final readonly and read-only')
    ->expect('App\Queries')
    ->toBeFinal()
    ->toBeReadonly()
    ->not->toUse('App\Actions');

arch('enums are string backed')
    ->expect('App\Enums')
    ->toBeStringBackedEnums();

arch('domain exceptions')
    ->expect('App\Exceptions\Domain')
    ->toExtend(DomainException::class)
    ->ignoring(DomainException::class);

arch('models are final eloquent models')
    ->expect('App\Models')
    ->classes()
    ->toBeFinal()
    ->toExtend(Model::class)
    ->ignoring('App\Models\Concerns');

arch('livewire components')
    ->expect(['App\Livewire\Auth', 'App\Livewire\Draw', 'App\Livewire\Groups', 'App\Livewire\Invitations', 'App\Livewire\Profile', 'App\Livewire\Wishlist', Home::class])
    ->toExtend(Component::class)
    ->toBeFinal();

arch('livewire forms')
    ->expect('App\Livewire\Forms')
    ->toExtend(Form::class)
    ->toBeFinal();

arch('livewire components never write through Eloquent directly')
    ->expect('App\Livewire')
    ->not->toUse([DB::class]);

arch('policies are final')
    ->expect('App\Policies')
    ->toBeFinal()
    ->toHaveSuffix('Policy');

arch('no debugging leftovers')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die'])
    ->not->toBeUsed();

arch('env is only read inside config')
    ->expect('env')
    ->not->toBeUsedIn('App');

arch('secrecy: only allowed layers know about assignments')
    ->expect(Assignment::class)
    ->toOnlyBeUsedIn([
        'App\Actions\Draw',
        SendAssignmentEmail::class,
        MySecretFriend::class,
        Show::class,
        SecretFriendDrawnMail::class,
        'App\Models',
        'Database\Factories',
    ]);
