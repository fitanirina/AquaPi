<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\User;
use App\Notifications\StockCriticalNotification;
use App\Services\DashboardService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_consumption_is_atomic_and_cannot_make_stock_negative()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id]);
        $intrant = Intrant::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Aliment test',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_stock' => 2.000,
            'stock_minimum' => 0.500,
            'prix_unitaire' => 3000,
            'actif' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(StockService::class)->consume($intrant, $user, 2.500);
    }

    public function test_dashboard_and_stock_model_use_the_same_minimum_threshold_rule()
    {
        $farm = Exploitation::factory()->create();
        $atThreshold = Intrant::create(['exploitation_id' => $farm->id, 'nom' => 'Au seuil', 'categorie' => 'aliment', 'unite' => 'kg', 'quantite_stock' => 5, 'stock_minimum' => 5, 'actif' => true]);
        $empty = Intrant::create(['exploitation_id' => $farm->id, 'nom' => 'Épuisé', 'categorie' => 'aliment', 'unite' => 'kg', 'quantite_stock' => 0, 'stock_minimum' => 2, 'actif' => true]);
        Intrant::create(['exploitation_id' => $farm->id, 'nom' => 'Suffisant', 'categorie' => 'aliment', 'unite' => 'kg', 'quantite_stock' => 8, 'stock_minimum' => 2, 'actif' => true]);

        $stats = app(DashboardService::class)->forExploitation($farm);
        $this->assertSame(2, $stats['critical_stocks']);
        $this->assertSame([$empty->id, $atThreshold->id], $stats['critical_stock_items']->pluck('id')->sort()->values()->all());
        $this->assertSame('au_seuil', $atThreshold->stockState());
        $this->assertSame('epuise', $empty->stockState());
        $this->assertTrue($atThreshold->isAtOrBelowMinimum());
        $this->assertTrue($empty->isExhausted());
    }

    public function test_critical_stock_alerts_are_deduplicated_and_resolved_notifications_remain_in_history()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $intrant = Intrant::create(['exploitation_id' => $farm->id, 'nom' => 'Granulés seuil', 'categorie' => 'aliment', 'unite' => 'kg', 'quantite_stock' => 4, 'stock_minimum' => 2, 'actif' => true]);
        $service = app(StockService::class);

        $service->consume($intrant, $user, 2);
        $this->assertSame(1, $user->notifications()->where('type', StockCriticalNotification::class)->count());
        $service->consume($intrant->fresh(), $user, 0.5);
        $this->assertSame(1, $user->notifications()->where('type', StockCriticalNotification::class)->count());

        $service->receive($intrant->fresh(), $user, 3, 'Réapprovisionnement');
        $notification = $user->notifications()->firstOrFail();
        $this->assertNotNull($notification->read_at);
        $this->assertNotEmpty($notification->data['resolved_at']);
        $service->consume($intrant->fresh(), $user, 3);
        $this->assertSame(2, $user->notifications()->where('type', StockCriticalNotification::class)->count());
    }

    public function test_consumption_creates_a_movement_and_updates_the_balance()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id]);
        $intrant = Intrant::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Granulés test',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_stock' => 10.000,
            'stock_minimum' => 1.000,
            'prix_unitaire' => 2500,
            'actif' => true,
        ]);

        app(StockService::class)->consume($intrant, $user, 3.250, null, 'Test de consommation');

        $this->assertDatabaseHas('intrants', [
            'id' => $intrant->id,
            'quantite_stock' => 6.750,
        ]);
        $this->assertDatabaseHas('mouvements_stock', [
            'intrant_id' => $intrant->id,
            'type_mouvement' => 'sortie',
            'quantite' => 3.250,
        ]);
    }
}
