<?php

namespace App\Services;

use App\Events\WaterAlertDetected;
use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Capteur;
use App\Models\MesureEau;
use App\Models\SeuilQualite;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaterQualityService
{
    /** Sauvegarde une mesure puis applique les seuils de l'espèce élevée. */
    public function record(Capteur $sensor, ?User $actor, array $values)
    {
        if (! $sensor->bassin) {
            abort(404, 'Bassin du capteur introuvable.');
        }
        if ($actor && (int) $actor->exploitation_id !== (int) $sensor->bassin->exploitation_id) {
            abort(403, 'Ce capteur ne relève pas de votre exploitation.');
        }

        $parameters = ['temperature', 'ph', 'oxygene_dissous', 'transparence_cm'];
        $hasValue = false;
        foreach ($parameters as $parameter) {
            if (isset($values[$parameter])) {
                $hasValue = true;
                break;
            }
        }
        if (! $hasValue) {
            throw ValidationException::withMessages(['mesure' => 'Au moins un paramètre de qualité de l’eau est requis.']);
        }

        $measurement = DB::transaction(function () use ($sensor, $values) {
            $lockedSensor = Capteur::whereKey($sensor->id)->lockForUpdate()->firstOrFail();
            $lockedBasin = Bassin::whereKey($lockedSensor->bassin_id)->lockForUpdate()->firstOrFail();
            $measurement = MesureEau::create([
                'capteur_id' => $lockedSensor->id,
                'date_mesure' => $values['date_mesure'],
                'temperature' => $values['temperature'] ?? null,
                'ph' => $values['ph'] ?? null,
                'oxygene_dissous' => $values['oxygene_dissous'] ?? null,
                'transparence_cm' => $values['transparence_cm'] ?? null,
                'donnees_brutes' => $values['donnees_brutes'] ?? null,
            ]);

            $lockedSensor->date_derniere_communication = now();
            $lockedSensor->statut = 'actif';
            $lockedSensor->save();

            // Le retour du capteur résout automatiquement son alerte de silence.
            Alerte::where('bassin_id', $lockedBasin->id)
                ->where('type_alerte', 'capteur_hors_ligne')
                ->where('parametre', (string) $lockedSensor->id)
                ->whereIn('statut', ['active', 'en_cours'])
                ->update(['statut' => 'resolue', 'date_resolution' => now(), 'updated_at' => now()]);

            $campaign = Campagne::where('bassin_id', $lockedSensor->bassin_id)
                ->where('statut', 'en_cours')
                ->with('espece')
                ->first();

            if ($campaign) {
                $customThresholds = SeuilQualite::where('exploitation_id', $lockedBasin->exploitation_id)
                    ->where('espece_id', $campaign->espece_id)
                    ->first();
                $this->evaluate($measurement, $lockedSensor, $lockedBasin, $campaign, $customThresholds);
            }

            return $measurement->load('alertes');
        });

        Cache::forget('aquapi:dashboard:'.$sensor->bassin->exploitation_id);

        return $measurement;
    }

    private function thresholdValue($customThresholds, $field, $referenceValue)
    {
        if ($customThresholds && $customThresholds->{$field} !== null) {
            return $customThresholds->{$field};
        }

        return $referenceValue;
    }

    private function evaluate(MesureEau $measurement, Capteur $sensor, Bassin $basin, Campagne $campaign, $customThresholds)
    {
        $species = $campaign->espece;
        $rules = [
            'temperature' => [
                'min' => $this->thresholdValue($customThresholds, 'temperature_min', $species->temperature_min),
                'max' => $this->thresholdValue($customThresholds, 'temperature_max', $species->temperature_max),
                'label' => 'température', 'unit' => '°C',
            ],
            'ph' => [
                'min' => $this->thresholdValue($customThresholds, 'ph_min', $species->ph_min),
                'max' => $this->thresholdValue($customThresholds, 'ph_max', $species->ph_max),
                'label' => 'pH', 'unit' => '',
            ],
            'oxygene_dissous' => [
                'min' => $this->thresholdValue($customThresholds, 'oxygene_min', $species->oxygene_min),
                'max' => null, 'label' => 'oxygène dissous', 'unit' => 'mg/L',
            ],
            'transparence_cm' => [
                'min' => $this->thresholdValue($customThresholds, 'transparence_min_cm', null),
                'max' => $this->thresholdValue($customThresholds, 'transparence_max_cm', null),
                'label' => 'transparence', 'unit' => 'cm',
            ],
        ];

        foreach ($rules as $parameter => $rule) {
            $value = $measurement->{$parameter};
            if ($value === null || ($rule['min'] === null && $rule['max'] === null)) {
                continue;
            }

            $expected = null;
            if ($rule['min'] !== null && (float) $value < (float) $rule['min']) {
                $expected = 'minimum '.$rule['min'].$rule['unit'];
            } elseif ($rule['max'] !== null && (float) $value > (float) $rule['max']) {
                $expected = 'maximum '.$rule['max'].$rule['unit'];
            }

            $activeAlert = Alerte::where('bassin_id', $sensor->bassin_id)
                ->where('type_alerte', 'eau')
                ->where('parametre', $parameter)
                ->whereIn('statut', ['active', 'en_cours'])
                ->first();

            if ($expected !== null && ! $activeAlert) {
                $severity = $parameter === 'oxygene_dissous' && (float) $value < 3.00 ? 'critique' : 'avertissement';
                $alert = Alerte::create([
                    'exploitation_id' => $basin->exploitation_id,
                    'mesure_eau_id' => $measurement->id,
                    'bassin_id' => $sensor->bassin_id,
                    'type_alerte' => 'eau',
                    'parametre' => $parameter,
                    'valeur_detectee' => $value,
                    'seuil_reference' => $rule['min'] !== null && (float) $value < (float) $rule['min'] ? $rule['min'] : $rule['max'],
                    'gravite' => $severity,
                    'message' => 'Valeur de '.$rule['label'].' hors seuil : '.$value.$rule['unit'].' ('.$expected.').',
                    'statut' => 'active',
                    'date_detection' => $measurement->date_mesure,
                ]);
                event(new WaterAlertDetected($alert));
            } elseif ($expected === null && $activeAlert) {
                $activeAlert->statut = 'resolue';
                $activeAlert->date_resolution = now();
                $activeAlert->save();
            }
        }
    }
}
