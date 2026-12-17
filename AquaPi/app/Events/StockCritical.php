<?php

namespace App\Events;

use App\Models\Intrant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockCritical
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $intrant;

    public function __construct(Intrant $intrant)
    {
        $this->intrant = $intrant;
    }
}
