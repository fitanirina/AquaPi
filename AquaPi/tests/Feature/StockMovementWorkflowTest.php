<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_can_consume_stock_and_records_traceable_movement()
    {
        $farm = Exploitation::factory()->create();
        $technician = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'technicien']);
        $intrant = Intrant::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Aliment croissance formulaire',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_stock' => 30,
            'stock_minimum' => 5,
            'actif' => true,
        ]);

        $this->actingAs($technician)->post(route('operations.stocks.mouvements.store'), [
            'intrant_id' => $intrant->id,
            'type_mouvement' => 'sortie',
            'quantite' => 4.5,
            'motif' => 'Distribution du matin',
        ])->assertRedirect(route('operations.stocks'));

        $this->assertDatabaseHas('intrants', ['id' => $intrant->id, 'quantite_stock' => 25.5]);
        $this->assertDatabaseHas('mouvements_stock', [
            'intrant_id' => $intrant->id,
            'utilisateur_id' => $technician->id,
            'type_mouvement' => 'sortie',
            'quantite' => 4.5,
        ]);
    }

    public function test_responsable_can_adjust_stock_and_receives_critical_notification()
    {
        $farm = Exploitation::factory()->create();
        $responsable = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $intrant = Intrant::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Stock ajustement',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_stock' => 20,
            'stock_minimum' => 10,
            'actif' => true,
        ]);

        $this->actingAs($responsable)->post(route('operations.stocks.mouvements.store'), [
            'intrant_id' => $intrant->id,
            'type_mouvement' => 'ajustement',
            'quantite' => 8,
            'motif' => 'Inventaire physique',
        ])->assertRedirect(route('operations.stocks'));

        $this->assertDatabaseHas('intrants', ['id' => $intrant->id, 'quantite_stock' => 8]);
        $this->assertDatabaseHas('mouvements_stock', [
            'intrant_id' => $intrant->id,
            'type_mouvement' => 'ajustement',
            'quantite' => 12,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $responsable->id,
        ]);
    }

    public function test_technician_cannot_record_stock_entry()
    {
        $farm = Exploitation::factory()->create();
        $technician = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'technicien']);
        $intrant = Intrant::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Intrant réservé',
            'categorie' => 'autre',
            'unite' => 'unite',
            'quantite_stock' => 0,
            'stock_minimum' => 0,
            'actif' => true,
        ]);

        $this->actingAs($technician)->post(route('operations.stocks.mouvements.store'), [
            'intrant_id' => $intrant->id,
            'type_mouvement' => 'entree',
            'quantite' => 10,
        ])->assertForbidden();

        $this->assertDatabaseHas('intrants', ['id' => $intrant->id, 'quantite_stock' => 0]);
    }
}
