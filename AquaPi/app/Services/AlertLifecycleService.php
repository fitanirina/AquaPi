<?php

namespace App\Services;

use App\Models\Alerte;
use App\Models\User;
use App\Notifications\WaterAlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Notifications\DatabaseNotification;

class AlertLifecycleService
{
    public function resolve(Alerte $alert, User $actor = null, $comment = null)
    {
        return DB::transaction(function () use ($alert, $actor, $comment) {
            $locked = Alerte::whereKey($alert->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->statut, ['active', 'en_cours'], true)) {
                return $locked;
            }

            $locked->statut = 'resolue';
            $locked->date_resolution = now();
            if ($actor) {
                $locked->traitee_par_id = $actor->id;
            }
            if ($comment !== null) {
                $locked->commentaire_resolution = $comment;
            }
            $locked->save();
            Cache::forget('aquapi:dashboard:'.$locked->exploitation_id);

            $recipientIds = User::where('exploitation_id', $locked->exploitation_id)->pluck('id');
            DatabaseNotification::query()
                ->where('type', WaterAlertNotification::class)
                ->where('notifiable_type', User::class)
                ->whereIn('notifiable_id', $recipientIds)
                ->where('data->alerte_id', (string) $locked->id)
                ->get()
                ->filter(function (DatabaseNotification $notification) use ($locked) {
                    return (int) data_get($notification->data, 'alerte_id') === (int) $locked->id;
                })
                ->each(function (DatabaseNotification $notification) use ($locked) {
                    $data = $notification->data;
                    $data['resolved_at'] = $locked->date_resolution->toIso8601String();
                    $data['url'] = route('operations.alertes', ['statut' => 'resolue', 'alerte_id' => $locked->id]).'#alert-'.$locked->id;
                    $notification->data = $data;
                    $notification->read_at = $notification->read_at ?: now();
                    $notification->save();
                });

            return $locked;
        });
    }
}
