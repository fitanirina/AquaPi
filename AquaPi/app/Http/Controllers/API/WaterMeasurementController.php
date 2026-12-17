<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\StoreWaterMeasurementRequest;
use App\Http\Resources\API\WaterMeasurementResource;
use App\Models\Capteur;
use App\Services\WaterQualityService;
use Illuminate\Http\Request;

class WaterMeasurementController extends Controller
{
    private $waterQualityService;

    public function __construct(WaterQualityService $waterQualityService)
    {
        $this->waterQualityService = $waterQualityService;
    }

    public function index(Request $request, Capteur $capteur)
    {
        $this->authorizeSensor($request, $capteur);

        $measurements = $capteur->mesuresEau()
            ->with('alertes')
            ->orderByDesc('date_mesure')
            ->paginate(25);

        return WaterMeasurementResource::collection($measurements);
    }

    public function store(StoreWaterMeasurementRequest $request, Capteur $capteur)
    {
        $measurement = $this->waterQualityService->record(
            $capteur,
            $request->user(),
            $request->validated()
        );

        return (new WaterMeasurementResource($measurement))
            ->response()
            ->setStatusCode(201);
    }

    public function storeFromSensor(StoreWaterMeasurementRequest $request, Capteur $capteur)
    {
        $authenticatedSensor = $request->attributes->get('authenticated_sensor');
        abort_unless($authenticatedSensor && (int) $authenticatedSensor->id === (int) $capteur->id, 401);

        $measurement = $this->waterQualityService->record($capteur, null, $request->validated());
        return (new WaterMeasurementResource($measurement))->response()->setStatusCode(201);
    }

    private function authorizeSensor(Request $request, Capteur $capteur)
    {
        if ((int) $request->user()->exploitation_id !== (int) $capteur->bassin->exploitation_id) {
            abort(403, 'Ce capteur ne relève pas de votre exploitation.');
        }
    }
}
