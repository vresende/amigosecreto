<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use Illuminate\Support\Str;

final readonly class GenerateShareLink
{
    /**
     * Creates (or rotates) the group's share link and returns its URL (RN35, RN36).
     */
    public function handle(Group $group): string
    {
        if (! $group->isOpen()) {
            throw GroupException::notOpen();
        }

        $token = Str::random(48);

        $group->forceFill([
            'share_token' => $token,
            'share_token_hash' => hash('sha256', $token),
            'share_link_enabled' => true,
        ])->save();

        return route('groups.join', $token);
    }
}
