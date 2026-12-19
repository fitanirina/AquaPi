<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_only_sees_basins_from_their_own_exploitation()
    {
        $farmA = Exploitation::factory()->create(['nom' => 'Exploitation Alpha']);
        $farmB = Exploitation::factory()->create(['nom' => 'Exploitation Bravo']);
        $user = User::factory()->create(['exploitation_id' => $farmA->id]);

        Bassin::create([
            'exploitation_id' => $farmA->id,
            'nom' => 'Bassin visible Alpha',
            'type' => 'etang',
            'statut' => 'disponible',
        ]);
        Bassin::create([
            'exploitation_id' => $farmB->id,
            'nom' => 'Bassin secret Bravo',
            'type' => 'etang',
            'statut' => 'disponible',
        ]);

        $this->actingAs($user)
            ->get(route('operations.bassins'))
            ->assertOk()
            ->assertSee('Bassin visible Alpha')
            ->assertDontSee('Bassin secret Bravo');
    }
}
