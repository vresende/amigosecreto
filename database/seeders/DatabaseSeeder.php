<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Ana Organizadora',
            'email' => 'ana@example.com',
        ]);

        Group::factory()
            ->for($owner, 'owner')
            ->ownerParticipates(3)
            ->withParticipants(3)
            ->create(['title' => 'Natal da Família']);
    }
}
