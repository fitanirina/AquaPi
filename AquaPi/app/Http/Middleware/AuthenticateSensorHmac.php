<?php

namespace App\Http\Middleware;

use App\Models\Capteur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class AuthenticateSensorHmac
{
    const MAX_CLOCK_SKEW_SECONDS = 300;
    const NONCE_TTL_SECONDS = 600;

    public function handle(Request $request, Closure $next)
    {
        if (app()->environment('production') && ! $request->isSecure()) {
            abort(400, 'Les mesures IoT doivent être transmises via HTTPS.');
        }

        $routeSensor = $request->route('capteur');
        $sensorId = $routeSensor instanceof Capteur ? $routeSensor->id : $routeSensor;
        if (! is_numeric($sensorId)) {
            abort(404, 'Capteur inconnu.');
        }

        $sensor = Capteur::with('bassin.exploitation')->findOrFail($sensorId);
        if (! $sensor->api_secret_encrypted || $sensor->api_secret_revoked_at) {
            abort(401, 'Identifiants du capteur absents ou révoqués.');
        }
        if (optional(optional($sensor->bassin)->exploitation)->statut !== 'active') {
            abort(403, 'L’exploitation du capteur est désactivée.');
        }

        $timestamp = (string) $request->header('X-Sensor-Timestamp', '');
        $nonce = (string) $request->header('X-Sensor-Nonce', '');
        $signature = strtolower((string) $request->header('X-Sensor-Signature', ''));
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::MAX_CLOCK_SKEW_SECONDS) {
            abort(401, 'Horodatage du capteur invalide ou expiré.');
        }
        if (! preg_match('/^[A-Za-z0-9._~-]{16,128}$/D', $nonce)) {
            abort(401, 'Identifiant unique de message invalide.');
        }
        if (! preg_match('/^[a-f0-9]{64}$/D', $signature)) {
            abort(401, 'Signature du capteur invalide.');
        }

        try {
            $secret = Crypt::decryptString($sensor->api_secret_encrypted);
        } catch (\Throwable $exception) {
            Log::error('Impossible de déchiffrer le secret IoT du capteur.', ['capteur_id' => $sensor->id]);
            abort(500, 'Configuration de sécurité du capteur invalide.');
        }

        $bodyDigest = hash('sha256', $request->getContent());
        $canonicalMessage = implode("\n", [$sensor->id, $timestamp, $nonce, $bodyDigest]);
        $expectedSignature = hash_hmac('sha256', $canonicalMessage, $secret);
        if (! hash_equals($expectedSignature, $signature)) {
            Log::warning('Signature HMAC de capteur refusée.', ['capteur_id' => $sensor->id]);
            abort(401, 'Authentification du capteur refusée.');
        }

        $nonceKey = 'aquapi:iot:nonce:'.$sensor->id.':'.hash('sha256', $nonce);
        if (! Cache::add($nonceKey, true, self::NONCE_TTL_SECONDS)) {
            abort(409, 'Message déjà reçu (rejeu détecté).');
        }

        $request->attributes->set('authenticated_sensor', $sensor);
        return $next($request);
    }
}
