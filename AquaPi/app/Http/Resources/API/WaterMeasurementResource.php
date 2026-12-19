<?php

namespace App\Http\Resources\API;

use Illuminate\Http\Resources\Json\JsonResource;

class WaterMeasurementResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'capteur_id' => $this->capteur_id,
            'date_mesure' => $this->date_mesure ? $this->date_mesure->toIso8601String() : null,
            'temperature_c' => $this->temperature,
            'ph' => $this->ph,
            'oxygene_dissous_mg_l' => $this->oxygene_dissous,
            'transparence_cm' => $this->transparence_cm,
            'alertes' => $this->whenLoaded('alertes', function () {
                return $this->alertes->map(function ($alerte) {
                    return [
                        'id' => $alerte->id,
                        'parametre' => $alerte->parametre,
                        'gravite' => $alerte->gravite,
                        'statut' => $alerte->statut,
                        'message' => $alerte->message,
                    ];
                });
            }),
        ];
    }
}
