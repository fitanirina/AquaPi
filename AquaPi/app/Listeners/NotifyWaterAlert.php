<?php

namespace App\Listeners;

use App\Events\WaterAlertDetected;
use App\Models\User;
use App\Notifications\WaterAlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class NotifyWaterAlert implements ShouldQueue
{
    public function handle(WaterAlertDetected $event)
    {
        $alert = $event->alerte;
        $users = User::where('exploitation_id', $alert->exploitation_id)
            ->where('status', 'active')
            ->whereIn('role', ['admin', 'responsable'])
            ->get();

        foreach ($users as $user) {
            $user->notify(new WaterAlertNotification($alert));
        }

        Log::warning('Alerte qualité de l’eau détectée.', [
            'alerte_id' => $alert->id,
            'exploitation_id' => $alert->exploitation_id,
            'bassin_id' => $alert->bassin_id,
            'gravite' => $alert->gravite,
            'parametre' => $alert->parametre,
        ]);
    }
}
