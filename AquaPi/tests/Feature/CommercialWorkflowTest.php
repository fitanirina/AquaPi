<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Exploitation;
use App\Models\Facture;
use App\Models\Espece;
use App\Models\LotPoisson;
use App\Models\Recolte;
use App\Models\OperationFinanciere;
use App\Models\User;
use App\Services\CampaignPerformanceService;
use App\Services\DashboardService;
use App\Services\HarvestService;
use Illuminate\Support\Str;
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
        $orderData = [
            'client_id' => $client->id, 'idempotency_key' => (string) Str::uuid(), 'date_commande' => '2026-12-17',
            'lignes' => [
                ['description' => 'Tilapia', 'quantite_kg' => '10.5', 'prix_unitaire_mga' => '12000'],
                ['description' => 'Carpe', 'quantite_kg' => '2', 'prix_unitaire_mga' => '15000'],
            ],
        ];
        $this->actingAs($manager)->post(route('operations.commercial.orders.store'), $orderData)
            ->assertRedirect(route('operations.commercial'));
        $this->post(route('operations.commercial.orders.store'), $orderData)
            ->assertRedirect(route('operations.commercial'));
        $this->assertSame(1, Commande::count());
        $this->assertSame(1, Facture::count());

        $order = Commande::with('facture', 'livraison', 'lignes')->firstOrFail();
        $this->assertEquals(156000, $order->facture->total_mga);
        $this->assertSame('MGA', $farm->devise);
        $this->assertSame('preparation', $order->livraison->statut);
        $invoice = $order->facture;

        $paymentData = [
            'idempotency_key' => (string) Str::uuid(), 'montant_mga' => '50000',
            'mode' => 'mobile_money', 'date_paiement' => '2026-12-17',
        ];
        $this->post(route('operations.commercial.payments.store', $invoice), $paymentData)->assertRedirect();
        $this->post(route('operations.commercial.payments.store', $invoice), $paymentData)->assertRedirect();
        $this->assertSame(1, $invoice->fresh()->paiements()->count());
        $this->assertSame(1, OperationFinanciere::where('facture_id', $invoice->id)->count());
        $this->assertEquals(50000, OperationFinanciere::where('facture_id', $invoice->id)->sum('montant'));
        $this->assertSame('partiellement_payee', $invoice->fresh()->statut);
        $this->assertEquals(106000, $invoice->fresh()->soldeDu());

        $this->post(route('operations.commercial.payments.store', $invoice), [
            'montant_mga' => '200000', 'mode' => 'especes', 'date_paiement' => '2026-12-17',
        ])->assertSessionHasErrors();
        $this->assertEquals(50000, $invoice->fresh()->paiements()->sum('montant_mga'));
    }

    public function test_sale_can_reserve_a_real_harvest_and_only_paid_amounts_enter_finances()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $client = Client::create(['exploitation_id' => $farm->id, 'nom' => 'Acheteur récolte']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin vente récolte', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Tilapia vendu', 'actif' => true]);
        $campaign = Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Cycle récolté', 'date_debut' => now()->subDays(20)->toDateString(), 'statut' => 'en_cours']);
        $lot = LotPoisson::create(['campagne_id' => $campaign->id, 'date_empoissonnement' => now()->subDays(20)->toDateString(), 'quantite_initiale' => 100, 'quantite_actuelle' => 80, 'poids_moyen_initial_g' => 100, 'poids_moyen_actuel_g' => 250, 'statut' => 'en_elevage']);
        $harvest = app(HarvestService::class)->record($lot, $manager, 20, 5, 50000);

        $this->actingAs($manager)->post(route('operations.commercial.orders.store'), [
            'client_id' => $client->id, 'idempotency_key' => (string) Str::uuid(), 'date_commande' => now()->toDateString(),
            'lignes' => [['recolte_id' => $harvest->id, 'quantite_kg' => 3, 'prix_unitaire_mga' => 20000]],
        ])->assertRedirect(route('operations.commercial'));

        $invoice = Facture::with('commande.lignes')->firstOrFail();
        $this->assertEquals($harvest->id, $invoice->commande->lignes->first()->recolte_id);
        $this->assertEquals(60000, $invoice->total_mga);
        $this->assertDatabaseHas('operations_financieres', ['reference' => 'RECOLTE-'.$harvest->id, 'type_operation' => 'valorisation_facturee', 'facture_id' => $invoice->id]);
        $this->assertEquals(0, OperationFinanciere::where('type_operation', 'recette')->sum('montant'));

        $this->post(route('operations.commercial.payments.store', $invoice), [
            'idempotency_key' => (string) Str::uuid(), 'montant_mga' => 25000, 'mode' => 'mobile_money', 'date_paiement' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertEquals(25000, OperationFinanciere::where('facture_id', $invoice->id)->where('type_operation', 'recette')->sum('montant'));
        $dashboard = app(DashboardService::class)->forExploitation($farm);
        $this->assertEquals(25000, $dashboard['income']);
        // Dashboard billed value keeps the original harvest valuation (50,000 MGA),
        // while the invoice total (60,000 MGA) and cash received (25,000 MGA) remain separate.
        $this->assertEquals(50000, $dashboard['billed_value']);
        $this->assertEquals(60000, $invoice->total_mga);
        $metrics = app(CampaignPerformanceService::class)->forCampaign($campaign);
        $this->assertEquals(25000, $metrics['income']);
        $this->assertEquals(50000, $metrics['billed_value']);

        $this->post(route('operations.commercial.orders.update', $invoice->commande), [
            '_method' => 'PATCH', 'statut' => 'annulee',
        ])->assertSessionHasErrors('statut');
    }

    public function test_order_lines_can_be_edited_before_payment_and_invoice_total_stays_in_sync()
    {
        [$owner, $client, $harvest] = $this->commercialContext();
        $this->actingAs($owner)->post(route('operations.commercial.orders.store'), [
            'client_id' => $client->id, 'date_commande' => now()->toDateString(), 'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'lignes' => [['recolte_id' => $harvest->id, 'quantite_kg' => 4, 'prix_unitaire_mga' => 3200]],
        ])->assertRedirect();
        $order = Commande::where('exploitation_id', $owner->exploitation_id)->latest('id')->firstOrFail();
        $line = $order->lignes()->firstOrFail();
        $this->actingAs($owner)->patch(route('operations.commercial.orders.update', $order), [
            'statut' => 'en_preparation',
            'lignes' => [['id' => $line->id, 'description' => 'Tilapia premium', 'quantite_kg' => 5.5, 'prix_unitaire_mga' => 4000]],
        ])->assertRedirect();
        $line->refresh();
        $this->assertEquals(22000, $line->total_mga);
        $this->assertEquals(22000, $order->facture()->firstOrFail()->fresh()->total_mga);
        $this->assertDatabaseHas('operations_financieres', ['reference' => 'RECOLTE-'.$harvest->id, 'facture_id' => $order->facture()->firstOrFail()->id, 'type_operation' => 'valorisation_facturee', 'montant' => 22000]);
    }

    public function test_order_line_update_cannot_over_reserve_a_harvest()
    {
        [$owner, $client, $harvest] = $this->commercialContext();
        $this->actingAs($owner)->post(route('operations.commercial.orders.store'), [
            'client_id' => $client->id, 'date_commande' => now()->toDateString(), 'idempotency_key' => (string) Str::uuid(),
            'lignes' => [['recolte_id' => $harvest->id, 'quantite_kg' => 5, 'prix_unitaire_mga' => 4000]],
        ])->assertRedirect();
        $order = Commande::where('exploitation_id', $owner->exploitation_id)->latest('id')->firstOrFail();
        $line = $order->lignes()->firstOrFail();

        $this->actingAs($owner)->patch(route('operations.commercial.orders.update', $order), [
            'statut' => 'en_preparation',
            'lignes' => [['id' => $line->id, 'description' => 'Tilapia', 'quantite_kg' => 10.1, 'prix_unitaire_mga' => 4000]],
        ])->assertSessionHasErrors('lignes');

        $this->assertEquals(5, $line->fresh()->quantite_kg);
        $this->assertEquals(20000, $order->facture()->firstOrFail()->fresh()->total_mga);
    }

    public function test_commercial_page_renders_order_and_invoice_tables()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);

        $this->actingAs($manager)->get(route('operations.commercial'))
            ->assertOk()
            ->assertSee('Commandes')
            ->assertSee('Factures récentes')
            ->assertSee('Aucune commande pour cette exploitation.')
            ->assertSee('Aucune facture enregistrée.');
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

    private function commercialContext()
    {
        $farm = Exploitation::factory()->create();
        $owner = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $client = Client::create(['exploitation_id' => $farm->id, 'nom' => 'Client de test']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin commercial test', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Tilapia commercial test', 'actif' => true]);
        $campaign = Campagne::create([
            'bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Campagne commerciale test',
            'date_debut' => now()->subDays(20)->toDateString(), 'statut' => 'en_cours',
        ]);
        $lot = LotPoisson::create([
            'campagne_id' => $campaign->id, 'date_empoissonnement' => now()->subDays(20)->toDateString(),
            'quantite_initiale' => 100, 'quantite_actuelle' => 100,
            'poids_moyen_initial_g' => 100, 'poids_moyen_actuel_g' => 250, 'statut' => 'en_elevage',
        ]);
        $harvest = app(HarvestService::class)->record($lot, $owner, 10, 10, 100000);

        return [$owner, $client, $harvest];
    }
}
