<?php

namespace App\Listeners;

use App\Events\WaterAlertDetected;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\WaterAlertNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotifyWaterAlert
{
    public function handle(WaterAlertDetected $event)
    {
        $alert = $event->alerte;
        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::firstOrCreate([
                    'event' => 'Alerte détectée', 'subject_type' => 'Alerte', 'subject_id' => (string) $alert->id,
                ], [
                    'user_id' => null, 'exploitation_id' => $alert->exploitation_id,
                    'route_name' => null, 'method' => 'SYSTEM', 'ip_address' => null,
                    'created_at' => $alert->date_detection ?: now(),
                ]);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
        $users = User::where('exploitation_id', $alert->exploitation_id)
            ->where('status', 'active')
            ->get();

        foreach ($users as $user) {
            $duplicate = DatabaseNotification::query()->where('type', WaterAlertNotification::class)
                ->where('notifiable_type', User::class)->where('notifiable_id', $user->id)
                ->where('data->alerte_id', (string) $alert->id)->exists();
            if (! $duplicate) {
                $user->notify(new WaterAlertNotification($alert));
            }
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
