<?php

declare(strict_types=1);

use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Enums\NotificationStatus;

it('labels and colors every group status', function (GroupStatus $status, string $label, string $color): void {
    expect($status->label())->toBe($label)
        ->and($status->color())->toBe($color);
})->with([
    [GroupStatus::Open, 'Aberto', 'primary'],
    [GroupStatus::Drawn, 'Sorteado', 'success'],
    [GroupStatus::Cancelled, 'Cancelado', 'secondary'],
]);

it('RN08: only allows open → drawn and open → cancelled', function (GroupStatus $from, GroupStatus $to, bool $allowed): void {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    [GroupStatus::Open, GroupStatus::Open, false],
    [GroupStatus::Open, GroupStatus::Drawn, true],
    [GroupStatus::Open, GroupStatus::Cancelled, true],
    [GroupStatus::Drawn, GroupStatus::Open, false],
    [GroupStatus::Drawn, GroupStatus::Drawn, false],
    [GroupStatus::Drawn, GroupStatus::Cancelled, false],
    [GroupStatus::Cancelled, GroupStatus::Open, false],
    [GroupStatus::Cancelled, GroupStatus::Drawn, false],
    [GroupStatus::Cancelled, GroupStatus::Cancelled, false],
]);

it('labels and colors every invitation status', function (InvitationStatus $status, string $label, string $color): void {
    expect($status->label())->toBe($label)
        ->and($status->color())->toBe($color);
})->with([
    [InvitationStatus::Pending, 'Pendente', 'warning'],
    [InvitationStatus::Accepted, 'Aceito', 'success'],
    [InvitationStatus::Revoked, 'Revogado', 'secondary'],
]);

it('labels and colors every notification status', function (NotificationStatus $status, string $label, string $color): void {
    expect($status->label())->toBe($label)
        ->and($status->color())->toBe($color);
})->with([
    [NotificationStatus::Pending, 'Pendente', 'warning'],
    [NotificationStatus::Sent, 'Enviado', 'success'],
    [NotificationStatus::Failed, 'Falhou', 'danger'],
]);
