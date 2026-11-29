<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Exceptions\Domain\GroupException;
use App\Models\Group;

final readonly class ToggleShareLink
{
    public function handle(Group $group, bool $enabled): void
    {
        if (! $group->isOpen()) {
            throw GroupException::notOpen();
        }

        $group->update(['share_link_enabled' => $enabled]);
    }
}
