<?php

namespace App\Services;

use App\Events\HarvestRecorded;
use App\Models\LotPoisson;
use App\Models\Recolte;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HarvestService
{
    /** Enregistre une récolte partielle ou totale sans dépasser l'effectif restant. */
    public function record(LotPoisson $lot, User $actor, $fishCount, $totalWeightKg, $totalPrice = null, $observations = null)
    {
        if (! is_numeric($fishCount) || (int) $fishCount <= 0 || (string) (int) $fishCount !== (string) $fishCount) {
            throw ValidationException::withMessages(['nombre_poissons' => 'Le nombre récolté doit être un entier positif.']);
        }
        if (! is_numeric($totalWeightKg) || (float) $totalWeightKg <= 0) {
            throw ValidationException::withMessages(['poids_total_kg' => 'Le poids total doit être strictement positif.']);
        }
        if ($totalPrice !== null && (! is_numeric($totalPrice) || (float) $totalPrice < 0)) {
            throw ValidationException::withMessages(['prix_total' => 'Le prix total doit être nul ou positif.']);
        }

        $campaign = $lot->campagne()->with('bassin')->firstOrFail();
        if ((int) $actor->exploitation_id !== (int) $campaign->bassin->exploitation_id) {
            abort(403, 'Le lot ne relève pas de votre exploitation.');
        }
        if ($campaign->statut !== 'en_cours') {
            throw ValidationException::withMessages(['campagne' => 'Une récolte ne peut être enregistrée que sur une campagne en cours.']);
        }

        $harvest = DB::transaction(function () use ($lot, $actor, $fishCount, $totalWeightKg, $totalPrice, $observations) {
            $lockedLot = LotPoisson::whereKey($lot->id)->lockForUpdate()->firstOrFail();
            $fishCount = (int) $fishCount;

            if ($fishCount > $lockedLot->quantite_actuelle) {
                throw ValidationException::withMessages(['nombre_poissons' => 'La récolte dépasse le nombre de poissons disponibles dans le lot.']);
            }

            $averageWeightGrams = ((float) $totalWeightKg * 1000) / $fishCount;
            $harvest = Recolte::create([
                'lot_poisson_id' => $lockedLot->id,
                'utilisateur_id' => $actor->id,
                'date_recolte' => now(),
                'nombre_poissons' => $fishCount,
                'poids_total_kg' => number_format((float) $totalWeightKg, 3, '.', ''),
                'poids_moyen_g' => number_format($averageWeightGrams, 2, '.', ''),
                'prix_total' => $totalPrice,
                'observations' => $observations,
            ]);

            $lockedLot->quantite_actuelle -= $fishCount;
            if ($lockedLot->quantite_actuelle === 0) {
                $lockedLot->statut = 'recolte';
            }
            $lockedLot->save();

            return $harvest;
        });

        Cache::forget('aquapi:dashboard:'.$campaign->bassin->exploitation_id);
        event(new HarvestRecorded($harvest));

        return $harvest;
    }
}
