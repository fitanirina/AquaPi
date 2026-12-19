<?php

namespace App\Listeners;

use App\Events\HarvestRecorded;
use Illuminate\Support\Facades\Log;

class LogHarvestRecorded
{
    public function handle(HarvestRecorded $event)
    {
        Log::info('Récolte enregistrée.', [
            'recolte_id' => $event->recolte->id,
            'lot_poisson_id' => $event->recolte->lot_poisson_id,
            'nombre_poissons' => $event->recolte->nombre_poissons,
        ]);
    }
}
