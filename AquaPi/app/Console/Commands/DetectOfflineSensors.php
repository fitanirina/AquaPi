<?php

namespace App\Console\Commands;

use App\Events\WaterAlertDetected;
use App\Models\Alerte;
use App\Models\Capteur;
use App\Models\PlatformSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DetectOfflineSensors extends Command
{
    protected $signature = 'aquapi:sensors-offline {--minutes= : Override the configured minutes without communication}';
    protected $description = 'Detect silent sensors and create deduplicated operational alerts';

    public function handle()
    {
        $configuredMinutes = PlatformSetting::valueFor('offline_sensor_minutes', 15);
        $minutes = max(1, (int) ($this->option('minutes') ?: $configuredMinutes));
        $cutoff = now()->subMinutes($minutes);
        $created = 0;

        Capteur::with('bassin')->where(function ($query) use ($cutoff) {
            $query->whereNull('date_derniere_communication')->orWhere('date_derniere_communication', '<', $cutoff);
        })->where('statut', '!=', 'maintenance')->chunkById(100, function ($sensors) use (&$created) {
            foreach ($sensors as $sensor) {
                $basin = $sensor->bassin;
                if (! $basin) {
                    continue;
                }
                DB::transaction(function () use ($sensor, $basin, &$created) {
                    $active = Alerte::where('bassin_id', $basin->id)->where('type_alerte', 'capteur_hors_ligne')
                        ->where('parametre', (string) $sensor->id)->whereIn('statut', ['active', 'en_cours'])->first();
                    if ($active) {
                        return;
                    }
                    $sensor->statut = 'inactif';
                    $sensor->save();
                    $alert = Alerte::create([
                        'exploitation_id' => $basin->exploitation_id,
                        'bassin_id' => $basin->id,
                        'type_alerte' => 'capteur_hors_ligne',
                        'parametre' => (string) $sensor->id,
                        'gravite' => 'avertissement',
                        'message' => 'Le capteur '.$sensor->identifiant.' ne communique plus.',
                        'statut' => 'active',
                        'date_detection' => now(),
                    ]);
                    event(new WaterAlertDetected($alert));
                    $created++;
                });
            }
        });

        $this->info($created.' alerte(s) capteur hors ligne créée(s).');
        return 0;
    }
}
