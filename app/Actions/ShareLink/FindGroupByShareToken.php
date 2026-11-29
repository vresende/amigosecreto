<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Enums\GroupStatus;
use App\Models\Group;

final readonly class FindGroupByShareToken
{
    public function handle(string $token): ?Group
    {
        return Group::query()
            ->with('owner')
            ->where('share_token_hash', hash('sha256', $token))
            ->where('status', GroupStatus::Open->value)
            ->where('share_link_enabled', true)
            ->first();
    }
}
