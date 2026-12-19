<?php

namespace App\Events;

use App\Models\Alerte;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WaterAlertDetected
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $alerte;

    public function __construct(Alerte $alerte)
    {
        $this->alerte = $alerte;
    }
}
