<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\LotPoisson;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    /** Enregistre une mortalité et décrémente le lot de façon atomique. */
    public function recordMortality(LotPoisson $lot, User $actor, $number, $description = null, $activityDate = null)
    {
        if (! is_numeric($number) || (int) $number <= 0 || (string) (int) $number !== (string) $number) {
            throw ValidationException::withMessages(['nombre_morts' => 'Le nombre de poissons morts doit être un entier positif.']);
        }

        $campaign = $lot->campagne()->with('bassin')->firstOrFail();
        $this->assertTenant($campaign->bassin->exploitation_id, $actor);
        if ($campaign->statut !== 'en_cours') {
            throw ValidationException::withMessages(['campagne' => 'La mortalité ne peut être enregistrée que sur une campagne en cours.']);
        }

        return DB::transaction(function () use ($lot, $actor, $number, $description, $activityDate, $campaign) {
            $lockedLot = LotPoisson::whereKey($lot->id)->lockForUpdate()->firstOrFail();
            $number = (int) $number;

            if ($number > $lockedLot->quantite_actuelle) {
                throw ValidationException::withMessages(['nombre_morts' => 'La mortalité dépasse le nombre de poissons disponibles dans le lot.']);
            }

            $lockedLot->quantite_actuelle -= $number;
            $lockedLot->save();
            Cache::forget('aquapi:dashboard:'.$campaign->bassin->exploitation_id);

            return Activite::create([
                'exploitation_id' => $campaign->bassin->exploitation_id,
                'bassin_id' => $campaign->bassin_id,
                'campagne_id' => $campaign->id,
                'lot_poisson_id' => $lockedLot->id,
                'utilisateur_id' => $actor->id,
                'type_activite' => 'mortalite',
                'date_activite' => $activityDate ?: now(),
                'nombre_morts' => $number,
                'description' => $description,
            ]);
        });
    }

    /** Enregistre une pesée d'échantillon et met à jour le poids moyen courant. */
    public function recordWeighing(LotPoisson $lot, User $actor, $sampleCount, $averageWeightGrams, $averageLengthCm = null, $description = null, $activityDate = null)
    {
        if (! is_numeric($sampleCount) || (int) $sampleCount <= 0 || (string) (int) $sampleCount !== (string) $sampleCount) {
            throw ValidationException::withMessages(['nombre_poissons_mesures' => 'Le nombre de poissons mesurés doit être un entier positif.']);
        }
        if (! is_numeric($averageWeightGrams) || (float) $averageWeightGrams <= 0) {
            throw ValidationException::withMessages(['poids_moyen_g' => 'Le poids moyen doit être strictement positif.']);
        }

        $campaign = $lot->campagne()->with('bassin')->firstOrFail();
        $this->assertTenant($campaign->bassin->exploitation_id, $actor);
        if ($campaign->statut !== 'en_cours') {
            throw ValidationException::withMessages(['campagne' => 'La pesée ne peut être enregistrée que sur une campagne en cours.']);
        }

        return DB::transaction(function () use ($lot, $actor, $sampleCount, $averageWeightGrams, $averageLengthCm, $description, $activityDate, $campaign) {
            $lockedLot = LotPoisson::whereKey($lot->id)->lockForUpdate()->firstOrFail();
            if ((int) $sampleCount > (int) $lockedLot->quantite_actuelle) {
                throw ValidationException::withMessages(['nombre_poissons_mesures' => 'L’échantillon ne peut pas dépasser l’effectif actuel du lot.']);
            }
            $lockedLot->poids_moyen_actuel_g = $averageWeightGrams;
            $lockedLot->save();
            Cache::forget('aquapi:dashboard:'.$campaign->bassin->exploitation_id);

            return Activite::create([
                'exploitation_id' => $campaign->bassin->exploitation_id,
                'bassin_id' => $campaign->bassin_id,
                'campagne_id' => $campaign->id,
                'lot_poisson_id' => $lockedLot->id,
                'utilisateur_id' => $actor->id,
                'type_activite' => 'pesee',
                'date_activite' => $activityDate ?: now(),
                'nombre_poissons_mesures' => (int) $sampleCount,
                'poids_moyen_g' => $averageWeightGrams,
                'taille_moyenne_cm' => $averageLengthCm,
                'description' => $description,
            ]);
        });
    }

    private function assertTenant($exploitationId, User $actor)
    {
        if ((int) $actor->exploitation_id !== (int) $exploitationId) {
            abort(403, 'Le lot ne relève pas de votre exploitation.');
        }
    }
}
