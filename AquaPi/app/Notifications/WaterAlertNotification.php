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
        return [
            'type' => $this->alerte->type_alerte,
            'alerte_id' => $this->alerte->id,
            'bassin_id' => $this->alerte->bassin_id,
            'gravite' => $this->alerte->gravite,
            'parametre' => $this->alerte->parametre,
            'message' => $this->alerte->message,
        ];
    }
}
