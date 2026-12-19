<?php

namespace App\Services;

use App\Models\Campagne;
class AquaPredictService
{
    public function forExploitation($exploitationId)
    {
        $campaigns = Campagne::with(['bassin', 'espece', 'lotPoisson', 'activites' => function ($query) {
            $query->whereIn('type_activite', ['pesee', 'alimentation', 'mortalite'])
                ->where('date_activite', '>=', now()->subDays(90))
                ->orderBy('date_activite');
        }])->where('statut', 'en_cours')->whereHas('bassin', function ($query) use ($exploitationId) {
            $query->where('exploitation_id', $exploitationId);
        })->orderBy('nom')->get();

        return $campaigns->map(function ($campaign) {
            $weighings = $campaign->activites->where('type_activite', 'pesee')
                ->filter(function ($activity) { return $activity->poids_moyen_g !== null; })
                ->sortBy('date_activite')->values();
            $first = $weighings->first();
            $last = $weighings->last();
            $elapsedDays = $first && $last ? $first->date_activite->diffInDays($last->date_activite) : 0;
            $growthPerDay = null;
            $projectedWeight = null;
            $projectedBiomass = null;
            $reliable = $weighings->count() >= 2 && $elapsedDays >= 2 && $campaign->lotPoisson;

            if ($reliable) {
                $growthPerDay = ((float) $last->poids_moyen_g - (float) $first->poids_moyen_g) / $elapsedDays;
                $projectedWeight = max(0, (float) $last->poids_moyen_g + $growthPerDay * 30);
                $projectedBiomass = $campaign->lotPoisson->quantite_actuelle * $projectedWeight / 1000;
            }

            $confidence = 'insuffisante';
            if ($reliable && $weighings->count() >= 5 && $elapsedDays >= 21) $confidence = 'forte';
            elseif ($reliable && $weighings->count() >= 3 && $elapsedDays >= 7) $confidence = 'moyenne';
            elseif ($reliable) $confidence = 'faible';

            $feeding = $campaign->activites->filter(function ($activity) {
                return $activity->type_activite === 'alimentation'
                    && $activity->date_activite->gte(now()->subDays(14))
                    && $activity->quantite_aliment_kg !== null;
            });
            $feed14Days = $feeding->sum('quantite_aliment_kg');
            $feedingDays = $feeding->map(function ($activity) { return $activity->date_activite->toDateString(); })->unique()->sort()->values();
            $feedSpanDays = $feedingDays->count() >= 2
                ? \Illuminate\Support\Carbon::parse($feedingDays->first())->diffInDays(\Illuminate\Support\Carbon::parse($feedingDays->last()))
                : 0;
            $feedForecast30Days = $feedingDays->count() >= 3 && $feedSpanDays >= 7
                ? ((float) $feed14Days / 14) * 30
                : null;

            return [
                'campaign_id' => $campaign->id,
                'campaign' => $campaign->nom,
                'basin' => optional($campaign->bassin)->nom,
                'species' => optional($campaign->espece)->nom,
                'current_fish' => $campaign->lotPoisson ? (int) $campaign->lotPoisson->quantite_actuelle : null,
                'current_weight' => $last ? (float) $last->poids_moyen_g : ($campaign->lotPoisson ? (float) $campaign->lotPoisson->poids_moyen_actuel_g : null),
                'growth_g_day' => $growthPerDay,
                'projected_weight_30d' => $projectedWeight,
                'projected_biomass_30d' => $projectedBiomass,
                'feed_14d_kg' => $feeding->isNotEmpty() ? (float) $feed14Days : null,
                'feed_days' => $feedingDays->count(),
                'feed_span_days' => $feedSpanDays,
                'feed_30d_kg' => $feedForecast30Days,
                'weighing_count' => $weighings->count(),
                'span_days' => $elapsedDays,
                'confidence' => $confidence,
                'last_sample' => $last ? optional($last->date_activite)->format('d/m/Y') : null,
            ];
        });
    }
}
