<?php

namespace App\Services;

use App\Models\Campagne;
use App\Models\LotPoisson;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LotPoissonService
{
    public function create(User $user, array $data)
    {
        return DB::transaction(function () use ($user, $data) {
            $campaign = Campagne::with('bassin')
                ->whereKey($data['campagne_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $campaign->bassin->exploitation_id !== (int) $user->exploitation_id) {
                abort(403, 'Cette campagne ne relève pas de votre exploitation.');
            }
            if ($campaign->statut !== 'en_cours') {
                throw ValidationException::withMessages(['campagne_id' => 'Le lot ne peut être créé que pour une campagne en cours.']);
            }
            if ($data['date_empoissonnement'] < $campaign->date_debut->toDateString()) {
                throw ValidationException::withMessages(['date_empoissonnement' => 'La date d’empoissonnement doit être égale ou postérieure au début de la campagne.']);
            }
            if ($campaign->bassin->capacite_max && (int) $data['quantite_initiale'] > (int) $campaign->bassin->capacite_max) {
                throw ValidationException::withMessages(['quantite_initiale' => 'L’effectif initial dépasse la capacité maximale renseignée pour le bassin.']);
            }
            if ($campaign->lotPoisson()->exists()) {
                throw ValidationException::withMessages(['campagne_id' => 'Cette campagne possède déjà son lot de poissons.']);
            }

            $lot = LotPoisson::create([
                'campagne_id' => $campaign->id,
                'date_empoissonnement' => $data['date_empoissonnement'],
                'quantite_initiale' => $data['quantite_initiale'],
                'quantite_actuelle' => $data['quantite_initiale'],
                'poids_moyen_initial_g' => $data['poids_moyen_initial_g'] ?? null,
                'poids_moyen_actuel_g' => $data['poids_moyen_initial_g'] ?? null,
                'statut' => 'en_elevage',
                'observations' => $data['observations'] ?? null,
            ]);

            Cache::forget('aquapi:dashboard:'.$campaign->bassin->exploitation_id);

            return $lot;
        });
    }
}
