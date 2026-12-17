<?php

namespace App\Services;

use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CampagneService
{
    public function create(User $user, array $data)
    {
        $basin = Bassin::whereKey($data['bassin_id'])
            ->where('exploitation_id', $user->exploitation_id)->firstOrFail();

        return DB::transaction(function () use ($user, $data, $basin) {
            $lockedBasin = Bassin::whereKey($basin->id)->lockForUpdate()->firstOrFail();
            $this->ensureNoOtherActiveCampaign($lockedBasin->id, null, $data['statut']);

            $campaign = Campagne::create($data);
            Cache::forget('aquapi:dashboard:'.$user->exploitation_id);

            return $campaign;
        });
    }

    public function update(User $user, Campagne $campaign, array $data)
    {
        if ($campaign->lotPoisson()->exists()
            && ((int) $campaign->bassin_id !== (int) $data['bassin_id'] || (int) $campaign->espece_id !== (int) $data['espece_id'])) {
            throw ValidationException::withMessages([
                'bassin_id' => 'Le bassin et l’espèce ne peuvent plus être changés après la création du lot.',
            ]);
        }

        $currentBasin = $campaign->bassin_id;
        $newBasin = Bassin::whereKey($data['bassin_id'])
            ->where('exploitation_id', $user->exploitation_id)->firstOrFail();
        $basinIds = array_values(array_unique([$currentBasin, $newBasin->id]));
        sort($basinIds);

        return DB::transaction(function () use ($user, $campaign, $data, $basinIds, $newBasin) {
            foreach ($basinIds as $basinId) {
                Bassin::whereKey($basinId)->lockForUpdate()->firstOrFail();
            }

            $this->ensureNoOtherActiveCampaign($newBasin->id, $campaign->id, $data['statut']);
            $campaign->fill($data);
            $campaign->save();
            Cache::forget('aquapi:dashboard:'.$user->exploitation_id);

            return $campaign;
        });
    }

    private function ensureNoOtherActiveCampaign($basinId, $exceptCampaignId, $newStatus)
    {
        if ($newStatus !== 'en_cours') {
            return;
        }

        $query = Campagne::where('bassin_id', $basinId)->where('statut', 'en_cours');
        if ($exceptCampaignId) {
            $query->where('id', '<>', $exceptCampaignId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'bassin_id' => 'Ce bassin possède déjà une campagne en cours. Terminez-la avant d’en démarrer une autre.',
            ]);
        }
    }
}
