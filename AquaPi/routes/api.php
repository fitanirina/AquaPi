<?php

use Illuminate\Http\Request;
use App\Http\Controllers\API\WaterMeasurementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['sensor.hmac', 'throttle:sensor-api'])->post('/v1/iot/capteurs/{capteur}/mesures', [WaterMeasurementController::class, 'storeFromSensor']);

Route::middleware(['auth:sanctum', 'active.exploitation'])->prefix('v1')->group(function () {
    Route::get('/capteurs/{capteur}/mesures', [WaterMeasurementController::class, 'index']);
    Route::post('/capteurs/{capteur}/mesures', [WaterMeasurementController::class, 'store']);
});
