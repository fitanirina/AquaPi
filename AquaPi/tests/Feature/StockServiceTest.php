<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\User;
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
