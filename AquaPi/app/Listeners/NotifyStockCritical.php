<?php

namespace App\Listeners;

use App\Events\StockCritical;
use App\Models\User;
use App\Notifications\StockCriticalNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class NotifyStockCritical implements ShouldQueue
{
    public function handle(StockCritical $event)
    {
        $intrant = $event->intrant;
        $users = User::where('exploitation_id', $intrant->exploitation_id)
            ->where('status', 'active')
            ->whereIn('role', ['admin', 'responsable'])
            ->get();

        foreach ($users as $user) {
            $user->notify(new StockCriticalNotification($intrant));
        }

        Log::warning('Seuil de stock critique atteint.', [
            'intrant_id' => $intrant->id,
            'exploitation_id' => $intrant->exploitation_id,
            'quantite_stock' => $intrant->quantite_stock,
            'stock_minimum' => $intrant->stock_minimum,
        ]);
    }
}
