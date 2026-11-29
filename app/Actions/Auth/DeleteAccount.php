<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\GroupStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class DeleteAccount
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, string $password): void
    {
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => __('A senha está incorreta.'),
            ]);
        }

        $inActiveDraw = $user->participations()
            ->whereHas('group', fn (Builder $query) => $query
                ->where('status', GroupStatus::Drawn->value)
                ->whereDate('event_date', '>=', CarbonImmutable::today()))
            ->exists();

        if ($inActiveDraw) {
            throw ValidationException::withMessages([
                'password' => __('Você participa de um amigo secreto já sorteado. Exclua a conta depois da data do evento.'),
            ]);
        }

        $user->delete();
    }
}
