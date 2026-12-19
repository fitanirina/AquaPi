<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Capteur;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class IoTSensorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeSensor($status = 'active')
    {
        $farm = Exploitation::factory()->create(['statut' => $status]);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin HMAC', 'type' => 'etang', 'statut' => 'occupe']);
        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $sensor = Capteur::create([
            'bassin_id' => $basin->id, 'identifiant' => 'HMAC-'.uniqid(), 'type_capteur' => 'multi_parametres',
            'mode' => 'connecte', 'statut' => 'actif', 'api_secret_encrypted' => Crypt::encryptString($secret),
            'api_secret_created_at' => now(),
        ]);
        return [$sensor, $secret];
    }

    private function signedPost(Capteur $sensor, $secret, $body, $nonce, $timestamp = null)
    {
        $timestamp = $timestamp === null ? (string) time() : (string) $timestamp;
        $digest = hash('sha256', $body);
        $canonical = implode("\n", [$sensor->id, $timestamp, $nonce, $digest]);
        $signature = hash_hmac('sha256', $canonical, $secret);

        return $this->call('POST', '/api/v1/iot/capteurs/'.$sensor->id.'/mesures', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SENSOR_TIMESTAMP' => $timestamp,
            'HTTP_X_SENSOR_NONCE' => $nonce,
            'HTTP_X_SENSOR_SIGNATURE' => $signature,
        ], $body);
    }

    public function test_manager_can_rotate_and_revoke_a_sensor_secret()
    {
        list($sensor, $unusedSecret) = $this->makeSensor();
        $manager = User::factory()->create(['exploitation_id' => $sensor->bassin->exploitation_id, 'role' => 'responsable']);

        $this->actingAs($manager)->post(route('operations.water.sensors.secret.rotate', $sensor))
            ->assertRedirect()->assertSessionHas('sensor_api_secret');
        $sensor->refresh();
        $secret = Crypt::decryptString($sensor->api_secret_encrypted);
        $this->assertSame(43, strlen($secret));
        $this->assertNull($sensor->api_secret_revoked_at);

        $this->patch(route('operations.water.sensors.secret.revoke', $sensor))->assertRedirect();
        $this->assertNotNull($sensor->fresh()->api_secret_revoked_at);
    }

    public function test_signed_sensor_measurement_is_accepted_and_replay_is_rejected()
    {
        list($sensor, $secret) = $this->makeSensor();
        $body = json_encode(['date_mesure' => now()->toIso8601String(), 'ph' => 7.2]);
        $nonce = bin2hex(random_bytes(16));

        $this->signedPost($sensor, $secret, $body, $nonce)->assertCreated();
        $this->signedPost($sensor, $secret, $body, $nonce)->assertStatus(409);
        $this->assertDatabaseHas('mesures_eau', ['capteur_id' => $sensor->id, 'ph' => 7.2]);
        $this->assertSame(1, $sensor->mesuresEau()->count());
    }

    public function test_tampered_body_and_expired_signature_are_rejected()
    {
        list($sensor, $secret) = $this->makeSensor();
        $body = json_encode(['date_mesure' => now()->toIso8601String(), 'ph' => 7.2]);
        $baselineMeasurements = \App\Models\MesureEau::count();
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $digest = hash('sha256', $body);
        $signature = hash_hmac('sha256', implode("\n", [$sensor->id, $timestamp, $nonce, $digest]), $secret);

        $this->call('POST', '/api/v1/iot/capteurs/'.$sensor->id.'/mesures', [], [], [], [
            'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SENSOR_TIMESTAMP' => $timestamp, 'HTTP_X_SENSOR_NONCE' => $nonce,
            'HTTP_X_SENSOR_SIGNATURE' => $signature,
        ], str_replace('7.2', '7.9', $body))->assertUnauthorized();

        $this->signedPost($sensor, $secret, $body, bin2hex(random_bytes(16)), time() - 600)->assertUnauthorized();
        $this->assertSame($baselineMeasurements, \App\Models\MesureEau::count());
    }

    public function test_revoked_secret_and_inactive_farm_cannot_submit_measurements()
    {
        list($sensor, $secret) = $this->makeSensor();
        $body = json_encode(['date_mesure' => now()->toIso8601String(), 'temperature' => 27]);
        $sensor->api_secret_revoked_at = now();
        $sensor->save();
        $this->signedPost($sensor, $secret, $body, bin2hex(random_bytes(16)))->assertUnauthorized();

        list($inactiveSensor, $inactiveSecret) = $this->makeSensor('inactive');
        $this->signedPost($inactiveSensor, $inactiveSecret, $body, bin2hex(random_bytes(16)))->assertForbidden();
    }
}
