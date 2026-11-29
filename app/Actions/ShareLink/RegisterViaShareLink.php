<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Actions\Auth\RegisterUser;
use App\Data\RegisterUserData;
use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class RegisterViaShareLink
{
    public function __construct(
        private RegisterUser $registerUser,
        private JoinGroupViaLink $joinGroupViaLink,
    ) {}

    /**
     * The share link does not prove e-mail ownership, so the account starts unverified (RN38).
     */
    public function handle(Group $group, RegisterUserData $data): User
    {
        if (! $group->isOpen() || ! $group->share_link_enabled) {
            throw GroupException::shareLinkInvalid();
        }

        return DB::transaction(function () use ($group, $data): User {
            $user = $this->registerUser->handle($data);

            $this->joinGroupViaLink->handle($group, $user);

            return $user;
        });
    }
}
