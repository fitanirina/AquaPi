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
            if ($data['statut'] === 'en_cours' && $lockedBasin->statut === 'maintenance') {
                throw ValidationException::withMessages(['bassin_id' => 'Un bassin en maintenance ne peut pas démarrer une campagne.']);
            }

            $campaign = Campagne::create($data);
            if ($data['statut'] === 'en_cours' && $lockedBasin->statut !== 'occupe') {
                $lockedBasin->statut = 'occupe';
                $lockedBasin->save();
            }
            Cache::forget('aquapi:dashboard:'.$user->exploitation_id);

            return $campaign;
        });
    }

    public function update(User $user, Campagne $campaign, array $data)
    {
        if ((int) $campaign->bassin->exploitation_id !== (int) $user->exploitation_id) {
            abort(404);
        }
        if ($campaign->lotPoisson()->exists()
            && ((int) $campaign->bassin_id !== (int) $data['bassin_id'] || (int) $campaign->espece_id !== (int) $data['espece_id'])) {
            throw ValidationException::withMessages([
                'bassin_id' => 'Le bassin et l’espèce ne peuvent plus être changés après la création du lot.',
            ]);
        }

        $currentBasin = $campaign->bassin_id;
        $previousStatus = $campaign->statut;
        $newBasin = Bassin::whereKey($data['bassin_id'])
            ->where('exploitation_id', $user->exploitation_id)->firstOrFail();
        $basinIds = array_values(array_unique([$currentBasin, $newBasin->id]));
        sort($basinIds);

        return DB::transaction(function () use ($user, $campaign, $data, $basinIds, $newBasin, $currentBasin, $previousStatus) {
            $lockedBasins = [];
            foreach ($basinIds as $basinId) {
                $lockedBasins[$basinId] = Bassin::whereKey($basinId)->lockForUpdate()->firstOrFail();
            }

            $this->ensureNoOtherActiveCampaign($newBasin->id, $campaign->id, $data['statut']);
            $targetBasin = $lockedBasins[$newBasin->id];
            if ($data['statut'] === 'en_cours' && $targetBasin->statut === 'maintenance') {
                throw ValidationException::withMessages(['bassin_id' => 'Un bassin en maintenance ne peut pas démarrer une campagne.']);
            }
            $campaign->fill($data);
            $campaign->save();
            if ($data['statut'] === 'en_cours' && $targetBasin->statut !== 'occupe') {
                $targetBasin->statut = 'occupe';
                $targetBasin->save();
            }
            if ($currentBasin !== $newBasin->id || ($previousStatus === 'en_cours' && $data['statut'] !== 'en_cours')) {
                $previousBasinModel = $lockedBasins[$currentBasin];
                $anotherActive = Campagne::where('bassin_id', $currentBasin)->where('statut', 'en_cours')->exists();
                if (! $anotherActive && $previousBasinModel->statut === 'occupe') {
                    $previousBasinModel->statut = 'disponible';
                    $previousBasinModel->save();
                }
            }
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
