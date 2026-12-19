<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Fournisseur;
use App\Models\Intrant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsable_can_register_supplier_and_link_it_to_a_stock_receipt()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $intrant = Intrant::create(['exploitation_id' => $farm->id, 'nom' => 'Aliment fournisseur', 'categorie' => 'aliment', 'unite' => 'kg', 'quantite_stock' => 4, 'stock_minimum' => 1, 'actif' => true]);

        $this->actingAs($manager)->post(route('operations.fournisseurs.store'), [
            'nom' => 'Fournisseur Analamanga', 'contact' => 'Miora', 'telephone' => '+261 34 00 000 00',
        ])->assertRedirect()->assertSessionHas('status');
        $supplier = Fournisseur::where('exploitation_id', $farm->id)->firstOrFail();

        $this->post(route('operations.stocks.mouvements.store'), [
            'intrant_id' => $intrant->id, 'type_mouvement' => 'entree', 'quantite' => 10,
            'fournisseur_id' => $supplier->id, 'motif' => 'Réapprovisionnement',
        ])->assertRedirect(route('operations.stocks'));

        $this->assertDatabaseHas('mouvements_stock', ['intrant_id' => $intrant->id, 'fournisseur_id' => $supplier->id, 'type_mouvement' => 'entree']);
        $this->assertDatabaseHas('intrants', ['id' => $intrant->id, 'quantite_stock' => 14]);
        $this->get(route('operations.fournisseurs'))->assertOk()->assertSee('Fournisseur Analamanga')->assertSee('1');
    }

    public function test_supplier_from_another_exploitation_cannot_be_linked_to_stock_receipt()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $intrant = Intrant::create(['exploitation_id' => $farm->id, 'nom' => 'Intrant privé', 'categorie' => 'consommable', 'unite' => 'kg', 'quantite_stock' => 0, 'stock_minimum' => 0, 'actif' => true]);
        $supplier = Fournisseur::create(['exploitation_id' => $otherFarm->id, 'nom' => 'Fournisseur privé']);
        $baselineMovements = \App\Models\MouvementStock::count();

        $this->actingAs($manager)->post(route('operations.stocks.mouvements.store'), [
            'intrant_id' => $intrant->id, 'type_mouvement' => 'entree', 'quantite' => 1, 'fournisseur_id' => $supplier->id,
        ])->assertNotFound();
        $this->assertSame($baselineMovements, \App\Models\MouvementStock::count());
    }
}
