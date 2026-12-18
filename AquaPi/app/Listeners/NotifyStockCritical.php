<?php

namespace App\Listeners;

use App\Events\StockCritical;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\StockCriticalNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotifyStockCritical
{
    public function handle(StockCritical $event)
    {
        $intrant = $event->intrant;
        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'user_id' => null, 'exploitation_id' => $intrant->exploitation_id,
                    'event' => 'Seuil critique de stock atteint', 'route_name' => null,
                    'method' => 'SYSTEM', 'subject_type' => 'Intrant',
                    'subject_id' => (string) $intrant->id, 'created_at' => now(),
                ]);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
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
