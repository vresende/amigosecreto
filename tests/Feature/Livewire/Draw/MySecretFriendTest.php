<?php

declare(strict_types=1);

use App\Actions\Draw\DrawGroup;
use App\Livewire\Draw\MySecretFriend;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

function drawnGroup(int $participants = 3): Group
{
    Queue::fake();
    $group = createReadyGroup($participants);
    resolve(DrawGroup::class)->handle($group, $group->owner);

    return $group->fresh();
}

it('shows only the receiver of the logged participant', function (): void {
    $group = drawnGroup(4);
    $assignment = Assignment::query()->where('group_id', $group->id)->firstOrFail();
    $giver = $assignment->giver->user;
    $receiver = $assignment->receiver();
    $others = $group->participants->reject(fn ($p): bool => in_array($p->id, [$assignment->giver_participant_id, $receiver->id], true));

    $response = $this->actingAs($giver)->get(route('draw.mine', $group))
        ->assertOk()
        ->assertSee('Toque para revelar')
        ->assertSee($receiver->user->name)
        ->assertSee($receiver->user->email)
        ->assertSee('R$ 50,00 a R$ 100,00')
        ->assertSee('rel="noopener noreferrer nofollow"', false);

    foreach ($receiver->wishlistItems as $item) {
        $response->assertSee($item->url, false);
    }

    foreach ($others as $other) {
        if ($other->id !== $assignment->giver_participant_id) {
            $response->assertDontSee($other->user->email);
        }
    }
});

it('RN24: always shows the current wishlist', function (): void {
    $group = drawnGroup();
    $assignment = Assignment::query()->where('group_id', $group->id)->firstOrFail();
    WishlistItem::factory()->for($assignment->receiver())->create(['position' => 4, 'url' => 'https://loja.com/novo', 'label' => 'Novo desejo']);

    Livewire::actingAs($assignment->giver->user)->test(MySecretFriend::class, ['group' => $group])
        ->assertSee('Novo desejo');
});

it('RN31: keeps ids out of the Livewire snapshot', function (): void {
    $group = drawnGroup();
    $assignment = Assignment::query()->where('group_id', $group->id)->firstOrFail();

    $component = Livewire::actingAs($assignment->giver->user)->test(MySecretFriend::class, ['group' => $group]);

    expect(json_encode($component->snapshot['data']))->not->toContain('receiver');
});

it('forbids before the draw, strangers and non participating owners', function (): void {
    $open = createReadyGroup(3);
    $this->actingAs($open->participants->last()->user)->get(route('draw.mine', $open))->assertForbidden();

    $drawn = drawnGroup();
    $this->actingAs(User::factory()->create())->get(route('draw.mine', $drawn))->assertForbidden();

    $notParticipating = Group::factory()->drawn()->create();
    $this->actingAs($notParticipating->owner)->get(route('draw.mine', $notParticipating))->assertForbidden();
});

it('RN31: no route exposes an assignment or participant id', function (): void {
    foreach (Route::getRoutes() as $route) {
        expect($route->uri())->not->toContain('{assignment')
            ->and($route->uri())->not->toContain('{participant');
    }
});
