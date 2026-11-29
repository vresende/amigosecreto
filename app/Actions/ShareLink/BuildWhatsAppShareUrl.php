<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Exceptions\Domain\GroupException;
use App\Models\Group;

final readonly class BuildWhatsAppShareUrl
{
    public function handle(Group $group): string
    {
        $url = $group->shareUrl();

        if ($url === null) {
            throw GroupException::shareLinkInvalid();
        }

        $message = __('🎁 Você foi convidado(a) para o amigo secreto *:title* (:date, presentes de :range). Entre pelo link: :url', [
            'title' => $group->title,
            'date' => $group->event_date->format('d/m/Y'),
            'range' => $group->valueRange(),
            'url' => $url,
        ]);

        return 'https://wa.me/?text='.rawurlencode($message);
    }
}
