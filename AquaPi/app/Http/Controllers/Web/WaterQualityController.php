<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Alerte;
use App\Models\MesureEau;
use App\Services\WaterQualityService;
use App\Models\Bassin;
use App\Models\Capteur;
use App\Models\Espece;
use App\Models\SeuilQualite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class WaterQualityController extends Controller
{
    public function thresholds(Request $request)
    {
        return $this->thresholdFormData($request);
    }

    public function storeThreshold(Request $request)
    {
        $this->authorize('create', SeuilQualite::class);
        $data = $this->validateThreshold($request);
        $data['exploitation_id'] = $request->user()->exploitation_id;
        SeuilQualite::updateOrCreate(['exploitation_id' => $data['exploitation_id'], 'espece_id' => $data['espece_id']], $data);
        return redirect()->route('operations.water.thresholds')->with('status', 'Seuils personnalisés enregistrés.');
    }

    private function validateThreshold(Request $request)
    {
        $data = $request->validate([
            'espece_id' => ['required', 'integer', 'exists:especes,id'],
            'temperature_min' => ['nullable', 'numeric', 'between:-5,60'], 'temperature_max' => ['nullable', 'numeric', 'between:-5,60'],
            'ph_min' => ['nullable', 'numeric', 'between:0,14'], 'ph_max' => ['nullable', 'numeric', 'between:0,14'],
            'oxygene_min' => ['nullable', 'numeric', 'between:0,40'],
            'transparence_min_cm' => ['nullable', 'numeric', 'between:0,1000'], 'transparence_max_cm' => ['nullable', 'numeric', 'between:0,1000'],
        ]);
        foreach ([['temperature_min', 'temperature_max'], ['ph_min', 'ph_max'], ['transparence_min_cm', 'transparence_max_cm']] as $pair) {
            if (isset($data[$pair[0]], $data[$pair[1]]) && (float) $data[$pair[0]] > (float) $data[$pair[1]]) {
                abort(422, 'Le seuil minimum ne peut dépasser le seuil maximum.');
            }
        }
        return $data;
    }

    public function resolveAlert(Request $request, Alerte $alerte)
    {
        $this->authorize('update', $alerte);
        $data = $request->validate(['commentaire_resolution' => ['nullable', 'string', 'max:1000']]);
        if (! in_array($alerte->statut, ['active', 'en_cours'], true)) {
            return back()->withErrors(['alerte' => 'Cette alerte est déjà traitée.']);
        }
        $alerte->statut = 'resolue';
        $alerte->date_resolution = now();
        $alerte->traitee_par_id = $request->user()->id;
        $alerte->commentaire_resolution = $data['commentaire_resolution'] ?? null;
        $alerte->save();
        return back()->with('status', 'Alerte marquée comme résolue.');
    }

    public function measurements(Request $request)
    {
        $farmId = $request->user()->exploitation_id;
        $sensors = Capteur::with('bassin')->whereHas('bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->orderBy('identifiant')->get();
        $items = MesureEau::with(['capteur.bassin', 'alertes'])
            ->whereHas('capteur.bassin', function ($query) use ($farmId) {
                $query->where('exploitation_id', $farmId);
            })->orderByDesc('date_mesure')->paginate(15);
        $request->validate(['graph' => ['nullable', 'in:temperature,ph,oxygene_dissous,transparence_cm']]);
        $metric = $request->input('graph', 'ph');
        $chartRows = MesureEau::whereHas('capteur.bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->whereNotNull($metric)->orderByDesc('date_mesure')->limit(30)->get(['id', 'date_mesure', $metric])->reverse()->values();
        $values = $chartRows->pluck($metric)->map(function ($value) { return (float) $value; });
        $minimum = $values->isEmpty() ? 0 : $values->min();
        $maximum = $values->isEmpty() ? 1 : $values->max();
        $range = max(0.0001, $maximum - $minimum);
        $chartPoints = $values->values()->map(function ($value, $index) use ($values, $minimum, $range) {
            return ['x' => count($values) < 2 ? 350 : round(35 + ($index * 630 / (count($values) - 1)), 1),
                'y' => round(145 - (($value - $minimum) / $range * 115), 1), 'value' => $value];
        });
        $metricLabels = ['temperature' => 'Température (°C)', 'ph' => 'pH', 'oxygene_dissous' => 'Oxygène dissous (mg/L)', 'transparence_cm' => 'Transparence (cm)'];
        return view('operations.water-measurements', compact('items', 'sensors', 'metric', 'chartPoints', 'metricLabels'));
    }

    public function exportMeasurementsCsv(Request $request)
    {
        $farmId = $request->user()->exploitation_id;
        $measurements = MesureEau::with(['capteur.bassin'])->whereHas('capteur.bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->orderByDesc('date_mesure')->limit(10000)->get();

        return response()->streamDownload(function () use ($measurements) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Date', 'Bassin', 'Capteur', 'Température °C', 'pH', 'Oxygène mg/L', 'Transparence cm'], ';');
            foreach ($measurements as $measurement) {
                $cells = [optional($measurement->date_mesure)->format('Y-m-d H:i:s'), optional(optional($measurement->capteur)->bassin)->nom,
                    optional($measurement->capteur)->identifiant, $measurement->temperature, $measurement->ph, $measurement->oxygene_dissous, $measurement->transparence_cm];
                fputcsv($output, array_map(function ($value) {
                    $value = (string) ($value === null ? '' : $value);
                    return preg_match('/^[=+@-]/', $value) ? "'".$value : $value;
                }, $cells), ';');
            }
            fclose($output);
        }, 'aquapi-mesures-eau.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeMeasurement(Request $request, WaterQualityService $service)
    {
        $farmId = $request->user()->exploitation_id;
        $data = $request->validate([
            'capteur_id' => ['required', 'integer', 'exists:capteurs,id'],
            'date_mesure' => ['required', 'date'],
            'temperature' => ['nullable', 'numeric', 'between:-5,60'],
            'ph' => ['nullable', 'numeric', 'between:0,14'],
            'oxygene_dissous' => ['nullable', 'numeric', 'between:0,40'],
            'transparence_cm' => ['nullable', 'numeric', 'between:0,1000'],
        ]);
        $sensor = Capteur::with('bassin')->whereKey($data['capteur_id'])->firstOrFail();
        if ((int) $sensor->bassin->exploitation_id !== (int) $farmId) {
            abort(403, 'Ce capteur ne relève pas de votre exploitation.');
        }
        $service->record($sensor, $request->user(), $data);
        return redirect()->route('operations.water.measurements')->with('status', 'Mesure enregistrée et seuils vérifiés.');
    }

    public function sensors(Request $request)
    {
        $farmId = $request->user()->exploitation_id;
        $basins = Bassin::where('exploitation_id', $farmId)->orderBy('nom')->get();
        $items = Capteur::with('bassin')->whereHas('bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->orderBy('identifiant')->paginate(12);
        return view('operations.sensors', compact('items', 'basins'));
    }

    public function storeSensor(Request $request)
    {
        $this->authorize('create', Bassin::class);
        $data = $request->validate([
            'bassin_id' => ['required', 'integer', 'exists:bassins,id'],
            'identifiant' => ['required', 'string', 'max:120', 'unique:capteurs,identifiant'],
            'type_capteur' => ['required', 'in:multi_parametres,temperature,ph,oxygene,transparence'],
            'mode' => ['required', 'in:manuel,simulation,connecte'],
        ]);
        $basin = Bassin::findOrFail($data['bassin_id']);
        $this->authorize('view', $basin);
        Capteur::create(array_merge($data, ['statut' => 'actif']));
        return redirect()->route('operations.water.sensors')->with('status', 'Capteur ajouté à votre exploitation.');
    }

    public function updateSensor(Request $request, Capteur $capteur)
    {
        $this->authorize('update', $capteur->bassin);
        $data = $request->validate(['statut' => ['required', 'in:actif,inactif,maintenance']]);
        $capteur->statut = $data['statut'];
        $capteur->save();
        return back()->with('status', 'État du capteur mis à jour.');
    }

    public function rotateSensorSecret(Capteur $capteur)
    {
        $this->authorize('update', $capteur->bassin);
        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $capteur->api_secret_encrypted = Crypt::encryptString($secret);
        $capteur->api_secret_created_at = now();
        $capteur->api_secret_revoked_at = null;
        $capteur->save();

        return back()->with('sensor_api_secret', $secret)
            ->with('status', 'Secret IoT renouvelé. Copiez-le maintenant; il ne sera plus affiché.');
    }

    public function revokeSensorSecret(Capteur $capteur)
    {
        $this->authorize('update', $capteur->bassin);
        $capteur->api_secret_revoked_at = now();
        $capteur->save();
        return back()->with('status', 'Secret IoT révoqué; les mesures signées avec cet identifiant sont désormais refusées.');
    }

    public function thresholdFormData(Request $request)
    {
        $especes = Espece::orderBy('nom')->get();
        $thresholds = SeuilQualite::with('espece')->where('exploitation_id', $request->user()->exploitation_id)->get()->keyBy('espece_id');
        $thresholdValues = $thresholds->map(function ($row) {
            return $row->only(['temperature_min', 'temperature_max', 'ph_min', 'ph_max', 'oxygene_min', 'transparence_min_cm', 'transparence_max_cm']);
        });
        return view('operations.water-thresholds', compact('especes', 'thresholds', 'thresholdValues'));
    }
}
