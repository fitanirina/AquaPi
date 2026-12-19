<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Capteur;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\SeuilQualite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WaterMeasurementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensor_measurement_is_saved_and_an_out_of_range_value_creates_an_alert()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id]);
        Sanctum::actingAs($user);

        $basin = Bassin::create([
            'exploitation_id' => $farm->id,
            'nom' => 'API-01',
            'type' => 'etang',
            'statut' => 'occupe',
        ]);
        $species = Espece::create([
            'nom' => 'Tilapia API',
            'temperature_min' => 25,
            'temperature_max' => 32,
            'ph_min' => 6.5,
            'ph_max' => 8.5,
            'oxygene_min' => 5,
            'actif' => true,
        ]);
        Campagne::create([
            'bassin_id' => $basin->id,
            'espece_id' => $species->id,
            'nom' => 'Cycle API actif',
            'date_debut' => now()->toDateString(),
            'statut' => 'en_cours',
        ]);
        SeuilQualite::create([
            'exploitation_id' => $farm->id,
            'espece_id' => $species->id,
            'oxygene_min' => 5,
        ]);
        $sensor = Capteur::create([
            'bassin_id' => $basin->id,
            'identifiant' => 'TEST-API-01',
            'type_capteur' => 'oxygene',
            'mode' => 'simulation',
            'statut' => 'actif',
        ]);

        $this->postJson('/api/v1/capteurs/'.$sensor->id.'/mesures', [
            'date_mesure' => now()->toIso8601String(),
            'oxygene_dissous' => 2.5,
        ])->assertCreated()->assertJsonPath('data.alertes.0.gravite', 'critique');

        $this->assertDatabaseHas('mesures_eau', [
            'capteur_id' => $sensor->id,
            'oxygene_dissous' => 2.5,
        ]);
        $this->assertDatabaseHas('alertes', [
            'exploitation_id' => $farm->id,
            'parametre' => 'oxygene_dissous',
            'gravite' => 'critique',
            'statut' => 'active',
        ]);
    }

    public function test_user_cannot_send_measurement_for_another_tenant_sensor()
    {
        $farmA = Exploitation::factory()->create();
        $farmB = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farmA->id]);
        Sanctum::actingAs($user);

        $basin = Bassin::create([
            'exploitation_id' => $farmB->id,
            'nom' => 'Bassin autre exploitation',
            'type' => 'etang',
            'statut' => 'disponible',
        ]);
        $sensor = Capteur::create([
            'bassin_id' => $basin->id,
            'identifiant' => 'TEST-API-02',
            'type_capteur' => 'temperature',
            'mode' => 'simulation',
            'statut' => 'actif',
        ]);

        $this->postJson('/api/v1/capteurs/'.$sensor->id.'/mesures', [
            'date_mesure' => now()->toIso8601String(),
            'temperature' => 27,
        ])->assertForbidden();
    }
}
