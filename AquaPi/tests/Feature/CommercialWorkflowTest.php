<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Exploitation;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creates_mga_invoice_and_delivery_and_records_partial_payments()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $client = Client::create(['exploitation_id' => $farm->id, 'nom' => 'Client local']);
        $this->actingAs($manager)->post(route('operations.commercial.orders.store'), [
            'client_id' => $client->id, 'date_commande' => '2026-12-17',
            'lignes' => [
                ['description' => 'Tilapia', 'quantite_kg' => '10.5', 'prix_unitaire_mga' => '12000'],
                ['description' => 'Carpe', 'quantite_kg' => '2', 'prix_unitaire_mga' => '15000'],
            ],
        ])->assertRedirect(route('operations.commercial'));

        $order = Commande::with('facture', 'livraison', 'lignes')->firstOrFail();
        $this->assertEquals(156000, $order->facture->total_mga);
        $this->assertSame('MGA', $farm->devise);
        $this->assertSame('preparation', $order->livraison->statut);
        $invoice = $order->facture;

        $this->post(route('operations.commercial.payments.store', $invoice), [
            'montant_mga' => '50000', 'mode' => 'mobile_money', 'date_paiement' => '2026-12-17',
        ])->assertRedirect();
        $this->assertSame('partiellement_payee', $invoice->fresh()->statut);
        $this->assertEquals(106000, $invoice->fresh()->soldeDu());

        $this->post(route('operations.commercial.payments.store', $invoice), [
            'montant_mga' => '200000', 'mode' => 'especes', 'date_paiement' => '2026-12-17',
        ])->assertSessionHasErrors();
        $this->assertEquals(50000, $invoice->fresh()->paiements()->sum('montant_mga'));
    }

    public function test_order_and_invoice_routes_enforce_tenant_boundaries()
    {
        $farm = Exploitation::factory()->create();
        $other = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $client = Client::create(['exploitation_id' => $other->id, 'nom' => 'Privé']);
        $this->actingAs($manager)->post(route('operations.commercial.orders.store'), [
            'client_id' => $client->id, 'date_commande' => '2026-12-17',
            'lignes' => [['description' => 'Tilapia', 'quantite_kg' => 1, 'prix_unitaire_mga' => 1000]],
        ])->assertSessionHasErrors('client_id');

        $foreignInvoice = Facture::create([
            'exploitation_id' => $other->id, 'commande_id' => Commande::create([
                'exploitation_id' => $other->id, 'client_id' => $client->id, 'reference' => 'CMD-FOREIGN',
                'date_commande' => '2026-12-17', 'statut' => 'confirmee',
            ])->id,
            'numero' => 'FAC-FOREIGN', 'date_emission' => '2026-12-17', 'date_echeance' => '2027-01-16', 'total_mga' => 1000,
        ]);
        $this->post(route('operations.commercial.payments.store', $foreignInvoice), [
            'montant_mga' => 100, 'mode' => 'especes', 'date_paiement' => '2026-12-17',
        ])->assertNotFound();
    }
}
