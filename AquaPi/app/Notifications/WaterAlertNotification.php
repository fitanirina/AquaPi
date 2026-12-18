<?php

namespace App\Notifications;

use App\Models\Alerte;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WaterAlertNotification extends Notification
{
    use Queueable;

    private $alerte;

    public function __construct(Alerte $alerte)
    {
        $this->alerte = $alerte;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $alert = $this->alerte->loadMissing('bassin');
        $id = $alert->getKey();
        $resolved = ! $alert->isActive();

        return [
            'type' => 'alerte_qualite_eau',
            'title' => ($alert->type_alerte === 'capteur_hors_ligne' ? 'Capteur hors ligne' : 'Alerte qualité de l’eau').' — '.ucfirst((string) $alert->gravite),
            'alerte_id' => (int) $id,
            'bassin_id' => $alert->bassin_id,
            'bassin' => optional($alert->bassin)->nom,
            'gravite' => $alert->gravite,
            'parametre' => $alert->parametre,
            'message' => $alert->message,
            'date_detection' => optional($alert->date_detection)->toIso8601String(),
            'recommendation' => $alert->type_alerte === 'capteur_hors_ligne'
                ? 'Vérifiez l’alimentation et la connectivité du capteur; contrôlez manuellement l’eau si nécessaire.'
                : ($alert->gravite === 'critique'
                    ? 'Vérifiez immédiatement la mesure et contrôlez le bassin sur le terrain.'
                    : 'Vérifiez la mesure et suivez son évolution.'),
            'resolved_at' => $resolved ? optional($alert->date_resolution)->toIso8601String() : null,
            'url' => route('operations.alertes', ['statut' => $resolved ? 'resolue' : 'actives', 'alerte_id' => $id]).'#alert-'.$id,
        ];
    }
}
