<?php

namespace Tests\Feature;

use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Capteur;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use App\Notifications\WaterAlertNotification;
use App\Services\AlertLifecycleService;
use App\Services\DashboardService;
use App\Services\WaterQualityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaterQualityAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsable_can_resolve_alert_and_resolution_is_audited()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'B-01', 'type' => 'etang', 'statut' => 'occupe']);
        $alert = Alerte::create([
            'exploitation_id' => $farm->id, 'bassin_id' => $basin->id, 'type_alerte' => 'eau',
            'parametre' => 'ph', 'gravite' => 'avertissement', 'message' => 'pH bas', 'statut' => 'active',
            'date_detection' => now(),
        ]);

        $user->notify(new WaterAlertNotification($alert));
        $this->actingAs($user)->patch(route('operations.alertes.resolve', $alert), ['commentaire_resolution' => 'Correction effectuée'])
            ->assertRedirect();
        $this->assertDatabaseHas('alertes', [
            'id' => $alert->id, 'statut' => 'resolue', 'traitee_par_id' => $user->id,
            'commentaire_resolution' => 'Correction effectuée',
        ]);
        $notification = $user->notifications()->firstOrFail();
        $this->assertNotNull($notification->read_at);
        $this->assertNotNull($notification->data['resolved_at']);
        $this->assertStringContainsString('statut=resolue', $notification->data['url']);
        $this->actingAs($user)->get(route('operations.alertes'))->assertOk()->assertDontSee('pH bas');
        $this->get(route('operations.alertes', ['statut' => 'resolue']))->assertOk()->assertSee('pH bas');
        $stats = app(DashboardService::class)->forExploitation($farm);
        $this->assertSame(0, $stats['active_alerts']);
        $this->assertDatabaseHas('audit_logs', ['route_name' => 'operations.alertes.resolve', 'subject_id' => (string) $alert->id]);
    }

    public function test_active_anomaly_notifies_once_and_can_create_a_new_alert_after_resolution()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'B-NEW-ALERT', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Tilapia alertes', 'temperature_min' => 25, 'temperature_max' => 32, 'ph_min' => 6, 'ph_max' => 9, 'oxygene_min' => 5, 'actif' => true]);
        Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Cycle alertes', 'date_debut' => now()->toDateString(), 'statut' => 'en_cours']);
        $sensor = Capteur::create(['bassin_id' => $basin->id, 'identifiant' => 'ALERT-REPEAT-01', 'type_capteur' => 'oxygene', 'mode' => 'manuel', 'statut' => 'actif']);
        $service = app(WaterQualityService::class);

        $first = $service->record($sensor->load('bassin'), $manager, ['date_mesure' => now(), 'oxygene_dissous' => 2.5])->alertes->first();
        $service->record($sensor->fresh()->load('bassin'), $manager, ['date_mesure' => now()->addSecond(), 'oxygene_dissous' => 2.4]);
        $this->assertSame(1, Alerte::where('bassin_id', $basin->id)->count());
        $this->assertSame(1, $manager->notifications()->count());

        app(AlertLifecycleService::class)->resolve($first, $manager, 'Action terrain');
        $service->record($sensor->fresh()->load('bassin'), $manager, ['date_mesure' => now()->addSeconds(2), 'oxygene_dissous' => 2.3]);
        $this->assertSame(2, Alerte::where('bassin_id', $basin->id)->count());
        $this->assertSame(1, Alerte::where('bassin_id', $basin->id)->active()->count());
        $this->assertSame(2, $manager->notifications()->count());
    }

    public function test_other_tenant_cannot_resolve_alert()
    {
        $farmA = Exploitation::factory()->create();
        $farmB = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farmA->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farmB->id, 'nom' => 'B-02', 'type' => 'etang', 'statut' => 'occupe']);
        $alert = Alerte::create([
            'exploitation_id' => $farmB->id, 'bassin_id' => $basin->id, 'type_alerte' => 'eau',
            'parametre' => 'ph', 'gravite' => 'avertissement', 'message' => 'pH bas', 'statut' => 'active',
            'date_detection' => now(),
        ]);

        $this->actingAs($user)->patch(route('operations.alertes.resolve', $alert))->assertForbidden();
        $this->assertDatabaseHas('alertes', ['id' => $alert->id, 'statut' => 'active']);
    }

    public function test_responsable_can_register_a_sensor_for_a_basin_in_their_farm()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'B-04', 'type' => 'etang', 'statut' => 'disponible']);

        $this->actingAs($user)->post(route('operations.water.sensors.store'), [
            'bassin_id' => $basin->id, 'identifiant' => 'CAP-WEB-01',
            'type_capteur' => 'multi_parametres', 'mode' => 'manuel',
        ])->assertRedirect(route('operations.water.sensors'));
        $this->assertDatabaseHas('capteurs', ['bassin_id' => $basin->id, 'identifiant' => 'CAP-WEB-01', 'statut' => 'actif']);
    }

    public function test_technician_sees_sensor_state_read_only_and_cannot_submit_management_action()
    {
        $farm = Exploitation::factory()->create();
        $technician = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'technicien']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'B-TECH', 'type' => 'etang', 'statut' => 'occupe']);
        $sensor = Capteur::create([
            'bassin_id' => $basin->id, 'identifiant' => 'TECH-READ-01',
            'type_capteur' => 'temperature', 'mode' => 'manuel', 'statut' => 'actif',
        ]);

        $this->actingAs($technician)->get(route('operations.water.sensors'))
            ->assertOk()
            ->assertSee('Actif')
            ->assertSee('Modification réservée au responsable.')
            ->assertDontSee(route('operations.water.sensors.update', $sensor));

        $this->actingAs($technician)->patch(route('operations.water.sensors.update', $sensor), ['statut' => 'maintenance'])
            ->assertForbidden();
        $this->assertDatabaseHas('capteurs', ['id' => $sensor->id, 'statut' => 'actif']);
    }

    public function test_responsable_can_record_a_measurement_and_trigger_a_water_alert()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'B-03', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Mesure web test', 'temperature_min' => 25, 'temperature_max' => 32, 'ph_min' => 6, 'ph_max' => 9, 'oxygene_min' => 5, 'actif' => true]);
        Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Cycle actif', 'date_debut' => now()->toDateString(), 'statut' => 'en_cours']);
        $sensor = Capteur::create(['bassin_id' => $basin->id, 'identifiant' => 'WEB-01', 'type_capteur' => 'oxygene', 'mode' => 'manuel', 'statut' => 'actif']);

        $this->actingAs($user)->post(route('operations.water.measurements.store'), [
            'capteur_id' => $sensor->id, 'date_mesure' => now()->format('Y-m-d H:i:s'), 'oxygene_dissous' => 2.5,
        ])->assertRedirect(route('operations.water.measurements'));
        $this->assertDatabaseHas('mesures_eau', ['capteur_id' => $sensor->id, 'oxygene_dissous' => 2.5]);
        $this->assertDatabaseHas('alertes', ['bassin_id' => $basin->id, 'parametre' => 'oxygene_dissous', 'statut' => 'active']);
        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('alerte_qualite_eau', $user->notifications()->first()->data['type']);
        $this->get(route('operations.water.measurements', ['graph' => 'oxygene_dissous']))
            ->assertOk()->assertSee('TENDANCE RÉCENTE')->assertSee('2.5');
        $this->get(route('operations.water.measurements.export'))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_offline_sensor_command_creates_only_one_active_alert_per_sensor()
    {
        $farm = Exploitation::factory()->create();
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'B-05', 'type' => 'etang', 'statut' => 'occupe']);
        Capteur::create([
            'bassin_id' => $basin->id, 'identifiant' => 'OFFLINE-01', 'type_capteur' => 'multi_parametres',
            'mode' => 'simulation', 'statut' => 'actif', 'date_derniere_communication' => now()->subHour(),
        ]);

        $this->artisan('aquapi:sensors-offline', ['--minutes' => 15])->assertExitCode(0);
        $this->artisan('aquapi:sensors-offline', ['--minutes' => 15])->assertExitCode(0);
        $this->assertDatabaseHas('alertes', [
            'exploitation_id' => $farm->id, 'bassin_id' => $basin->id,
            'type_alerte' => 'capteur_hors_ligne', 'statut' => 'active',
        ]);
        $this->assertSame(1, Alerte::where('bassin_id', $basin->id)->where('type_alerte', 'capteur_hors_ligne')->count());
    }

    public function test_thresholds_are_saved_only_for_the_authenticated_farm()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $species = Espece::create(['nom' => 'Seuils test', 'actif' => true]);

        $this->actingAs($user)->post(route('operations.water.thresholds.store'), [
            'espece_id' => $species->id, 'temperature_min' => 24, 'temperature_max' => 30,
        ])->assertRedirect();
        $this->assertDatabaseHas('seuils_qualite', [
            'exploitation_id' => $farm->id, 'espece_id' => $species->id,
            'temperature_min' => 24, 'temperature_max' => 30,
        ]);
    }
}
