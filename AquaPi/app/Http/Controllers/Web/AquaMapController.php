<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\MesureEau;
use App\Models\Recolte;
use App\Models\SeuilQualite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AquaMapController extends Controller
{
    public function index(Request $request)
    {
        $farmId = $request->user()->exploitation_id;
        $this->assignMissingPositions($farmId);

        $ponds = Bassin::where('exploitation_id', $farmId)
            ->with([
                'campagnes' => function ($query) { $query->where('statut', 'en_cours'); },
                'campagnes.espece', 'campagnes.lotPoisson', 'capteurs',
                'alertes' => function ($query) { $query->active()->orderByDesc('date_detection'); },
            ])->orderBy('nom')->get();

        $sensorIds = $ponds->flatMap(function ($pond) { return $pond->capteurs->pluck('id'); })->unique()->values();
        $latestBySensor = collect();
        if ($sensorIds->isNotEmpty()) {
            $latestDates = DB::table('mesures_eau')->select('capteur_id')
                ->selectRaw('MAX(date_mesure) AS latest_at')->whereIn('capteur_id', $sensorIds)->groupBy('capteur_id');
            $latestBySensor = MesureEau::joinSub($latestDates, 'latest_sensor_measurements', function ($join) {
                $join->on('mesures_eau.capteur_id', '=', 'latest_sensor_measurements.capteur_id')
                    ->on('mesures_eau.date_mesure', '=', 'latest_sensor_measurements.latest_at');
            })->select('mesures_eau.*')->get()->keyBy('capteur_id');
        }

        $speciesIds = $ponds->flatMap(function ($pond) { return $pond->campagnes->pluck('espece_id'); })->unique()->values();
        $thresholds = $speciesIds->isEmpty() ? collect() : SeuilQualite::where('exploitation_id', $farmId)
            ->whereIn('espece_id', $speciesIds)->get()->keyBy('espece_id');
        $feedByBasin = Activite::where('exploitation_id', $farmId)->where('type_activite', 'alimentation')
            ->where('date_activite', '>=', now()->subDays(7))->select('bassin_id')
            ->selectRaw('SUM(COALESCE(quantite_aliment_kg, 0)) AS kg_7_days')->groupBy('bassin_id')->get()->keyBy('bassin_id');

        $items = $ponds->map(function ($pond) use ($latestBySensor, $thresholds, $feedByBasin) {
            $measurement = $pond->capteurs->map(function ($candidate) use ($latestBySensor) {
                return $latestBySensor->get($candidate->id);
            })->filter()->sortBy('date_mesure')->last();
            $sensor = $measurement
                ? $pond->capteurs->firstWhere('id', $measurement->capteur_id)
                : $pond->capteurs->sortByDesc('date_derniere_communication')->first();
            $campaign = $pond->campagnes->first();
            $lot = $campaign ? $campaign->lotPoisson : null;
            $threshold = $campaign ? $thresholds->get($campaign->espece_id) : null;
            $species = $campaign ? $campaign->espece : null;
            $temperatureMin = $threshold && $threshold->temperature_min !== null ? $threshold->temperature_min : optional($species)->temperature_min;
            $temperatureMax = $threshold && $threshold->temperature_max !== null ? $threshold->temperature_max : optional($species)->temperature_max;
            $phMin = $threshold && $threshold->ph_min !== null ? $threshold->ph_min : optional($species)->ph_min;
            $phMax = $threshold && $threshold->ph_max !== null ? $threshold->ph_max : optional($species)->ph_max;
            $oxygenMin = $threshold && $threshold->oxygene_min !== null ? $threshold->oxygene_min : optional($species)->oxygene_min;
            $activeAlerts = $pond->alertes;
            $now = now();
            $measurementRecent = $measurement && $measurement->date_mesure
                && $measurement->date_mesure->gte($now->copy()->subHours(24))
                && $measurement->date_mesure->lte($now);
            $fishCount = $lot ? (int) $lot->quantite_actuelle : null;
            $biomass = $lot ? ((int) $lot->quantite_actuelle * (float) $lot->poids_moyen_actuel_g / 1000) : null;
            $waterComplete = $measurementRecent && $temperatureMin !== null && $temperatureMax !== null
                && $phMin !== null && $phMax !== null && $oxygenMin !== null
                && $measurement->temperature !== null && $measurement->ph !== null && $measurement->oxygene_dissous !== null;
            $outOfRange = $waterComplete && (
                $measurement->temperature < $temperatureMin || $measurement->temperature > $temperatureMax
                || $measurement->ph < $phMin || $measurement->ph > $phMax
                || $measurement->oxygene_dissous < $oxygenMin
            );

            if ($pond->statut === 'maintenance') $state = 'inactive';
            elseif ($activeAlerts->contains(function ($alert) { return $alert->gravite === 'critique'; })) $state = 'critical';
            elseif ($outOfRange || $activeAlerts->isNotEmpty()) $state = 'watch';
            elseif (! $waterComplete) $state = 'unknown';
            else $state = 'normal';

            return [
                'id' => $pond->id, 'name' => $pond->nom, 'type' => $pond->type, 'status' => $pond->statut,
                'state' => $state, 'x' => (int) $pond->map_x, 'y' => (int) $pond->map_y,
                'width' => (int) $pond->map_width, 'height' => (int) $pond->map_height,
                'rotation' => (int) $pond->map_rotation, 'shape' => $pond->map_shape,
                'volume' => $pond->volume_m3, 'capacity' => $pond->capacite_max,
                'campaign' => $campaign ? $campaign->nom : null,
                'campaign_id' => $campaign ? $campaign->id : null,
                'species' => $campaign && $campaign->espece ? $campaign->espece->nom : null,
                'fish_count' => $fishCount, 'biomass_kg' => $biomass,
                'occupancy' => $pond->capacite_max && $fishCount !== null ? min(100, round($fishCount / $pond->capacite_max * 100)) : null,
                'temperature' => $measurement ? $measurement->temperature : null,
                'ph' => $measurement ? $measurement->ph : null,
                'oxygen' => $measurement ? $measurement->oxygene_dissous : null,
                'measured_at' => $measurement ? optional($measurement->date_mesure)->format('d/m/Y H:i') : null,
                'sensor' => $sensor ? $sensor->identifiant : null,
                'sensor_status' => $sensor ? $sensor->statut : null,
                'alert_count' => $activeAlerts->count(),
                'alert' => $activeAlerts->first() ? $activeAlerts->first()->message : null,
                'feed_7d_kg' => (float) optional($feedByBasin->get($pond->id))->kg_7_days,
                'data_complete' => (bool) $waterComplete, 'measurement_recent' => (bool) $measurementRecent,
            ];
        });

        $canvasHeight = max(700, (int) (ceil(max(1, $items->count()) / 4) * 250 + 100));
        return view('operations.aqua-map', [
            'ponds' => $items->values(), 'canvasHeight' => $canvasHeight,
            'canManage' => in_array($request->user()->role, ['admin', 'responsable'], true),
            'updateUrlTemplate' => route('operations.aquamap.update', ['bassin' => '__BASSIN__']),
            'detailUrlTemplate' => route('operations.aquamap.detail', ['bassin' => '__BASSIN__']),
            'summary' => [
                'total' => $items->count(),
                'alerts' => $items->sum('alert_count'),
                'unavailable' => $items->where('state', 'unknown')->count(),
                'normal' => $items->where('state', 'normal')->count(),
            ],
        ]);
    }

    public function detail(Request $request, $bassin)
    {
        $pond = Bassin::where('exploitation_id', $request->user()->exploitation_id)->whereKey($bassin)
            ->with([
                'campagnes' => function ($query) { $query->where('statut', 'en_cours'); },
                'campagnes.espece', 'campagnes.lotPoisson', 'capteurs',
                'alertes' => function ($query) { $query->orderByDesc('date_detection')->limit(8); },
                'activites' => function ($query) { $query->orderByDesc('date_activite')->limit(8); },
            ])->firstOrFail();

        $sensorIds = $pond->capteurs->pluck('id');
        $measurements = $sensorIds->isEmpty() ? collect() : MesureEau::whereIn('capteur_id', $sensorIds)
            ->with('capteur')->orderByDesc('date_mesure')->limit(12)->get();
        $harvests = Recolte::whereHas('lotPoisson.campagne', function ($query) use ($pond) {
            $query->where('bassin_id', $pond->id);
        })->orderByDesc('date_recolte')->limit(5)->get();

        return response()->json([
            'pond' => [
                'id' => $pond->id, 'name' => $pond->nom, 'type' => $pond->type, 'status' => $pond->statut,
                'volume' => $pond->volume_m3, 'capacity' => $pond->capacite_max, 'description' => $pond->description,
                'campaigns' => $pond->campagnes->map(function ($campaign) {
                    return ['id' => $campaign->id, 'name' => $campaign->nom, 'species' => optional($campaign->espece)->nom,
                        'url' => route('operations.campagnes.show', $campaign)];
                })->values(),
                'sensors' => $pond->capteurs->map(function ($sensor) {
                    return ['id' => $sensor->id, 'identifier' => $sensor->identifiant, 'status' => $sensor->statut];
                })->values(),
                'measurements' => $measurements->map(function ($measurement) {
                    return ['sensor' => optional($measurement->capteur)->identifiant,
                        'date' => optional($measurement->date_mesure)->format('d/m/Y H:i'),
                        'temperature' => $measurement->temperature, 'ph' => $measurement->ph,
                        'oxygen' => $measurement->oxygene_dissous];
                })->values(),
                'activities' => $pond->activites->map(function ($activity) {
                    return ['type' => ucfirst(str_replace('_', ' ', $activity->type_activite)),
                        'date' => optional($activity->date_activite)->format('d/m/Y H:i'),
                        'description' => $activity->description ?: 'Activité enregistrée'];
                })->values(),
                'harvests' => $harvests->map(function ($harvest) {
                    return ['date' => optional($harvest->date_recolte)->format('d/m/Y'), 'weight' => $harvest->poids_total_kg];
                })->values(),
                'alerts' => $pond->alertes->map(function ($alert) {
                    return ['severity' => $alert->gravite, 'message' => $alert->message,
                        'date' => optional($alert->date_detection)->format('d/m/Y H:i')];
                })->values(),
            ],
        ]);
    }

    public function update(Request $request, $bassin)
    {
        $data = $request->validate([
            'map_x' => ['required', 'integer', 'between:0,10000'],
            'map_y' => ['required', 'integer', 'between:0,10000'],
            'map_width' => ['required', 'integer', 'between:90,260'],
            'map_height' => ['required', 'integer', 'between:70,220'],
            'map_rotation' => ['required', 'integer', 'between:-180,180'],
            'map_shape' => ['required', Rule::in(['rectangle', 'circle'])],
        ]);
        $pond = Bassin::where('exploitation_id', $request->user()->exploitation_id)->whereKey($bassin)->firstOrFail();
        $pond->update($data);

        return response()->json(['saved' => true, 'message' => 'Plan du bassin enregistré.']);
    }

    private function assignMissingPositions($farmId)
    {
        $ponds = Bassin::where('exploitation_id', $farmId)->where(function ($query) {
            $query->whereNull('map_x')->orWhereNull('map_y');
        })->orderBy('id')->get();
        if ($ponds->isEmpty()) return;
        $occupied = Bassin::where('exploitation_id', $farmId)->whereNotNull('map_x')->whereNotNull('map_y')
            ->get(['map_x', 'map_y', 'map_width', 'map_height']);
        $slot = 0;
        foreach ($ponds as $pond) {
            do {
                $x = 55 + ($slot % 4) * 280;
                $y = 55 + (int) floor($slot / 4) * 250;
                $slot++;
                $overlap = $occupied->contains(function ($existing) use ($x, $y) {
                    return $x < $existing->map_x + $existing->map_width + 16
                        && $x + 150 + 16 > $existing->map_x
                        && $y < $existing->map_y + $existing->map_height + 16
                        && $y + 100 + 16 > $existing->map_y;
                });
            } while ($overlap && $slot < 10000);
            $pond->map_x = $x;
            $pond->map_y = $y;
            $pond->map_width = 150;
            $pond->map_height = 100;
            $pond->map_rotation = 0;
            $pond->map_shape = 'rectangle';
            $pond->save();
            $occupied->push($pond);
        }
    }
}
