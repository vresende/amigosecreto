<?php

declare(strict_types=1);

use App\Enums\GroupStatus;
use App\Mail\InvitationMail;
use App\Mail\SecretFriendDrawnMail;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Contracts\Queue\ShouldQueue;

it('renders the invitation e-mail with the acceptance link', function (): void {
    $owner = User::factory()->create(['name' => 'Ana Souza']);
    $group = Group::factory()->for($owner, 'owner')->create([
        'title' => 'Natal da Família',
        'event_date' => '2026-12-24',
        'description' => 'Na casa da vó',
    ]);
    $invitation = Invitation::factory()->for($group)->for($owner, 'inviter')->create(['email' => 'bia@email.com']);

    $mail = new InvitationMail($invitation, 'plain-token');

    $mail->assertHasSubject('Ana Souza convidou você para o amigo secreto "Natal da Família"');
    $mail->assertSeeInHtml('Aceitar convite');
    $mail->assertSeeInHtml(route('invitations.accept', 'plain-token'), false);
    $mail->assertSeeInHtml('24/12/2026');
    $mail->assertSeeInHtml('R$ 50,00 a R$ 100,00');
    $mail->assertSeeInHtml('Na casa da vó');

    expect($mail)->toBeInstanceOf(ShouldQueue::class)
        ->and($mail->afterCommit)->toBeTrue();
});

it('RN32: renders the result e-mail with the receiver data and wishlist only', function (): void {
    $group = createReadyGroup(3);
    $group->update(['title' => 'Natal da Família', 'event_date' => '2026-12-24', 'status' => GroupStatus::Drawn]);
    [$bia, $caio, $dani] = $group->participants;
    $bia->user->update(['name' => 'Bia Lima']);
    $caio->user->update(['name' => 'Caio Prado', 'email' => 'caio@email.com']);
    $dani->user->update(['name' => 'Dani Rocha', 'email' => 'dani@email.com']);
    $caio->wishlistItems()->delete();
    WishlistItem::factory()->for($caio)->create(['position' => 1, 'url' => 'https://loja.com/livro', 'label' => 'Livro <b>raro</b>']);
    WishlistItem::factory()->for($caio)->create(['position' => 2, 'url' => 'https://www.outra.com/caneca', 'label' => null]);

    $assignment = Assignment::factory()->for($group)->create([
        'giver_participant_id' => $bia->id,
        'receiver_participant_id' => (string) $caio->id,
    ]);

    $mail = new SecretFriendDrawnMail($assignment);

    $mail->assertHasSubject('🎁 Seu amigo secreto de "Natal da Família" foi sorteado!');
    $mail->assertSeeInHtml('Olá, Bia!');
    $mail->assertSeeInHtml('Caio Prado');
    $mail->assertSeeInHtml('caio@email.com');
    $mail->assertSeeInHtml('https://loja.com/livro', false);
    $mail->assertSeeInHtml('outra.com');
    $mail->assertSeeInHtml('24/12/2026');
    $mail->assertSeeInHtml('R$ 50,00 a R$ 100,00');
    $mail->assertSeeInHtml('Ver no app');
    $mail->assertDontSeeInHtml('<b>raro</b>', false);
    $mail->assertDontSeeInHtml('Dani Rocha');
    $mail->assertDontSeeInHtml('dani@email.com');
});
