<?php

declare(strict_types=1);

namespace App\Actions\Draw;

use App\Exceptions\Domain\DrawException;
use App\Models\Group;
use InvalidArgumentException;
use Random\Randomizer;

final readonly class GenerateAssignments
{
    public function __construct(private Randomizer $randomizer) {}

    /**
     * Shuffles the participants with a CSPRNG and builds a single cycle:
     * list[i] gives a present to list[(i + 1) % n]. Nobody draws themselves (RN29).
     *
     * @param  list<int>  $participantIds
     * @return array<int, int> giver id => receiver id
     */
    public function handle(array $participantIds): array
    {
        if (count($participantIds) < Group::MIN_PARTICIPANTS) {
            throw DrawException::notEnoughParticipants(Group::MIN_PARTICIPANTS);
        }

        if (count(array_unique($participantIds)) !== count($participantIds)) {
            throw new InvalidArgumentException('Participant ids must be unique.');
        }

        /** @var list<int> $shuffled */
        $shuffled = $this->randomizer->shuffleArray($participantIds);
        $total = count($shuffled);
        $pairs = [];

        foreach ($shuffled as $index => $giver) {
            $pairs[$giver] = $shuffled[($index + 1) % $total];
        }

        return $pairs;
    }
}
