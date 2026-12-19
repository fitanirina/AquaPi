<?php

namespace App\Services;

use App\Events\StockCritical;
use App\Models\Campagne;
use App\Models\Fournisseur;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Notifications\StockCriticalNotification;
use Illuminate\Notifications\DatabaseNotification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /** Enregistre une entrée de stock et actualise le solde dans une transaction. */
    public function receive(Intrant $intrant, User $actor, $quantity, $reason = null, $reference = null, Fournisseur $supplier = null)
    {
        if ($supplier && (int) $supplier->exploitation_id !== (int) $intrant->exploitation_id) {
            abort(403, 'Le fournisseur et l’intrant doivent appartenir à la même exploitation.');
        }
        return $this->move($intrant, $actor, null, 'entree', $quantity, $reason, $reference, $supplier ? $supplier->id : null);
    }

    /** Enregistre une consommation; un stock insuffisant est toujours refusé. */
    public function consume(Intrant $intrant, User $actor, $quantity, Campagne $campaign = null, $reason = null, $reference = null)
    {
        return $this->move($intrant, $actor, $campaign, 'sortie', $quantity, $reason, $reference);
    }

    /** Définit le stock compté; le mouvement garde le delta positif et son sens dans le motif. */
    public function adjust(Intrant $intrant, User $actor, $targetQuantity, $reason = null, $reference = null)
    {
        if (! is_numeric($targetQuantity) || (float) $targetQuantity < 0) {
            throw ValidationException::withMessages(['quantite' => 'Le stock réel doit être égal ou supérieur à zéro.']);
        }
        $this->assertTenant($intrant, $actor);

        $critical = false;
        $movement = DB::transaction(function () use ($intrant, $actor, $targetQuantity, $reason, $reference, &$critical) {
            $locked = Intrant::whereKey($intrant->id)->lockForUpdate()->firstOrFail();
            $targetMilli = (int) round(((float) $targetQuantity) * 1000);
            $stockMilli = (int) round(((float) $locked->quantite_stock) * 1000);
            $difference = abs($targetMilli - $stockMilli);

            if ($difference === 0) {
                throw ValidationException::withMessages(['quantite' => 'Le stock saisi est identique au stock actuel; aucun ajustement n’est nécessaire.']);
            }

            $locked->quantite_stock = number_format($targetMilli / 1000, 3, '.', '');
            $locked->save();

            $direction = $targetMilli > $stockMilli ? 'augmentation' : 'diminution';
            $motif = 'Ajustement par inventaire ('.$direction.')';
            if ($reason) {
                $motif .= ' — '.$reason;
            }

            $movement = MouvementStock::create([
                'intrant_id' => $locked->id,
                'utilisateur_id' => $actor->id,
                'type_mouvement' => 'ajustement',
                'quantite' => number_format($difference / 1000, 3, '.', ''),
                'date_mouvement' => now(),
                'motif' => $motif,
                'reference' => $reference,
            ]);

            $minimumMilli = (int) round(((float) $locked->stock_minimum) * 1000);
            $critical = $stockMilli > $minimumMilli && $targetMilli <= $minimumMilli;

            return $movement;
        });

        $this->refreshDashboardAndNotify($intrant, $critical);

        return $movement;
    }

    private function move(Intrant $intrant, User $actor, $campaign, $type, $quantity, $reason, $reference, $supplierId = null)
    {
        if (! is_numeric($quantity) || (float) $quantity <= 0) {
            throw ValidationException::withMessages(['quantite' => 'La quantité doit être strictement positive.']);
        }
        $this->assertTenant($intrant, $actor);

        if ($campaign && (int) $campaign->bassin->exploitation_id !== (int) $intrant->exploitation_id) {
            abort(403, 'La campagne et l’intrant doivent appartenir à la même exploitation.');
        }

        $critical = false;
        $movement = DB::transaction(function () use ($intrant, $actor, $campaign, $type, $quantity, $reason, $reference, $supplierId, &$critical) {
            $locked = Intrant::whereKey($intrant->id)->lockForUpdate()->firstOrFail();
            $quantityMilli = (int) round(((float) $quantity) * 1000);
            $stockMilli = (int) round(((float) $locked->quantite_stock) * 1000);

            if ($quantityMilli <= 0) {
                throw ValidationException::withMessages(['quantite' => 'La quantité doit être au moins égale à 0,001.']);
            }
            if ($type === 'sortie' && $quantityMilli > $stockMilli) {
                throw ValidationException::withMessages(['quantite' => 'Le stock disponible est insuffisant.']);
            }

            $newStockMilli = $type === 'entree' ? $stockMilli + $quantityMilli : $stockMilli - $quantityMilli;
            $locked->quantite_stock = number_format($newStockMilli / 1000, 3, '.', '');
            $locked->save();

            $movement = MouvementStock::create([
                'intrant_id' => $locked->id,
                'utilisateur_id' => $actor->id,
                'campagne_id' => $campaign ? $campaign->id : null,
                'fournisseur_id' => $supplierId,
                'type_mouvement' => $type,
                'quantite' => number_format($quantityMilli / 1000, 3, '.', ''),
                'date_mouvement' => now(),
                'motif' => $reason,
                'reference' => $reference,
            ]);

            if ($type === 'sortie' && $campaign && $locked->categorie === 'aliment' && strtolower($locked->unite) === 'kg') {
                \App\Models\Activite::create([
                    'exploitation_id' => $locked->exploitation_id,
                    'bassin_id' => $campaign->bassin_id,
                    'campagne_id' => $campaign->id,
                    'utilisateur_id' => $actor->id,
                    'type_activite' => 'alimentation',
                    'date_activite' => now(),
                    'quantite_aliment_kg' => number_format($quantityMilli / 1000, 3, '.', ''),
                    'description' => $reason,
                ]);
            }

            $minimumMilli = (int) round(((float) $locked->stock_minimum) * 1000);
            $critical = $stockMilli > $minimumMilli && $newStockMilli <= $minimumMilli;

            return $movement;
        });

        $this->refreshDashboardAndNotify($intrant, $critical);

        return $movement;
    }

    private function assertTenant(Intrant $intrant, User $actor)
    {
        if ((int) $actor->exploitation_id !== (int) $intrant->exploitation_id) {
            abort(403, 'Cet intrant ne relève pas de votre exploitation.');
        }
    }

    private function refreshDashboardAndNotify(Intrant $intrant, $critical)
    {
        Cache::forget('aquapi:dashboard:'.$intrant->exploitation_id);
        $fresh = $intrant->fresh();
        $recipientIds = User::where('exploitation_id', $fresh->exploitation_id)->pluck('id');
        $query = DatabaseNotification::query()->where('type', StockCriticalNotification::class)
            ->where('notifiable_type', User::class)->whereIn('notifiable_id', $recipientIds);
        if (! $fresh->isAtOrBelowMinimum()) {
            $query->get()->filter(function (DatabaseNotification $notification) use ($fresh) {
                return (int) data_get($notification->data, 'intrant_id') === (int) $fresh->id
                    && empty(data_get($notification->data, 'resolved_at'));
            })->each(function (DatabaseNotification $notification) {
                $data = $notification->data;
                $data['resolved_at'] = now()->toIso8601String();
                $notification->data = $data;
                $notification->read_at = $notification->read_at ?: now();
                $notification->save();
            });
            return;
        }

        $existing = $query->get()->first(function (DatabaseNotification $notification) use ($fresh) {
            return (int) data_get($notification->data, 'intrant_id') === (int) $fresh->id
                && empty(data_get($notification->data, 'resolved_at'));
        });
        if (! $existing) {
            event(new StockCritical($fresh));
        }
    }
}
