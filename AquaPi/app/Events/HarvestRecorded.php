<?php

namespace App\Events;

use App\Models\Recolte;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HarvestRecorded
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $recolte;

    public function __construct(Recolte $recolte)
    {
        $this->recolte = $recolte;
    }
}
