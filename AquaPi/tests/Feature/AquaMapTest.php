<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AquaMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_assigns_positions_and_marks_missing_water_data_as_unavailable()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create([
            'exploitation_id' => $farm->id, 'nom' => 'Bassin carte 1', 'type' => 'etang',
            'volume_m3' => 20, 'capacite_max' => 500, 'statut' => 'disponible',
        ]);

        $this->actingAs($manager)->get(route('operations.aquamap'))->assertOk()
            ->assertSee('AquaMap')->assertSee('Bassin carte 1')->assertSee('Données indisponibles');
        $basin->refresh();
        $this->assertSame(55, $basin->map_x);
        $this->assertSame(55, $basin->map_y);
        $this->assertSame('rectangle', $basin->map_shape);

        $this->post(route('operations.bassins.store'), [
            'nom' => 'Bassin automatiquement placé', 'type' => 'etang', 'volume_m3' => 18,
            'capacite_max' => 350, 'statut' => 'disponible',
        ])->assertRedirect(route('operations.bassins'));
        $created = Bassin::where('exploitation_id', $farm->id)->where('nom', 'Bassin automatiquement placé')->firstOrFail();
        $this->assertSame(335, $created->map_x);
        $this->assertSame(55, $created->map_y);
    }

    public function test_manager_can_persist_visual_map_edits_but_cannot_edit_another_tenant()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $pond = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin modifiable', 'type' => 'etang', 'statut' => 'disponible']);
        $privatePond = Bassin::create(['exploitation_id' => $otherFarm->id, 'nom' => 'Bassin privé', 'type' => 'etang', 'statut' => 'disponible']);
        $this->actingAs($manager)->patch(route('operations.aquamap.update', $pond->id), [
            'map_x' => 340, 'map_y' => 190, 'map_width' => 180, 'map_height' => 115,
            'map_rotation' => 25, 'map_shape' => 'circle',
        ])->assertOk()->assertJson(['saved' => true]);
        $this->assertSame(340, $pond->fresh()->map_x);
        $this->assertSame(25, $pond->fresh()->map_rotation);
        $this->assertSame('circle', $pond->fresh()->map_shape);

        $this->patch(route('operations.aquamap.update', $privatePond->id), [
            'map_x' => 10, 'map_y' => 10, 'map_width' => 150, 'map_height' => 100,
            'map_rotation' => 0, 'map_shape' => 'rectangle',
        ])->assertNotFound();
        $this->assertNull($privatePond->fresh()->map_x);
    }

    public function test_map_detail_endpoint_is_tenant_scoped()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'technicien']);
        $pond = Bassin::create(['exploitation_id' => $otherFarm->id, 'nom' => 'Hors périmètre', 'type' => 'etang', 'statut' => 'disponible']);

        $this->actingAs($manager)->get(route('operations.aquamap.detail', $pond->id))->assertNotFound();
    }
}
