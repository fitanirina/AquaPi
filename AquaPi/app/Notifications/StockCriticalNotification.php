<?php

namespace App\Notifications;

use App\Models\Intrant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StockCriticalNotification extends Notification
{
    use Queueable;

    private $intrant;

    public function __construct(Intrant $intrant)
    {
        $this->intrant = $intrant;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'type' => 'stock_critique',
            'intrant_id' => $this->intrant->id,
            'nom_intrant' => $this->intrant->nom,
            'quantite_stock' => (string) $this->intrant->quantite_stock,
            'stock_minimum' => (string) $this->intrant->stock_minimum,
            'unite' => $this->intrant->unite,
            'message' => 'Le stock de '.$this->intrant->nom.' a atteint ou dépassé à la baisse son seuil minimum.',
        ];
    }
}
