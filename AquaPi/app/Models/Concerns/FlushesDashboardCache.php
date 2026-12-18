<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;

trait FlushesDashboardCache
{
    protected static function bootFlushesDashboardCache()
    {
        static::saved(function ($model) { $model->flushDashboardCache(); });
        static::deleted(function ($model) { $model->flushDashboardCache(); });
    }

    protected function flushDashboardCache()
    {
        $exploitationId = $this->getAttribute('exploitation_id');
        if (! $exploitationId && method_exists($this, 'bassin')) {
            $exploitationId = optional($this->bassin)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'campagne')) {
            $exploitationId = optional(optional($this->campagne)->bassin)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'lotPoisson')) {
            $exploitationId = optional(optional(optional($this->lotPoisson)->campagne)->bassin)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'capteur')) {
            $exploitationId = optional(optional($this->capteur)->bassin)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'intrant')) {
            $exploitationId = optional($this->intrant)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'commande')) {
            $exploitationId = optional($this->commande)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'facture')) {
            $exploitationId = optional($this->facture)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'lignes')) {
            $line = $this->lignes()->with('recolte.lotPoisson.campagne.bassin')->first();
            $harvest = optional($line)->recolte;
            $lot = optional($harvest)->lotPoisson;
            $campaign = optional($lot)->campagne;
            $basin = optional($campaign)->bassin;
            $exploitationId = optional($basin)->exploitation_id;
        }
        if (! $exploitationId && method_exists($this, 'recolte')) {
            $campaign = optional(optional($this->recolte)->lotPoisson)->campagne;
            $exploitationId = optional(optional($campaign)->bassin)->exploitation_id;
        }

        if ($exploitationId) {
            Cache::forget('aquapi:dashboard:'.$exploitationId);
        }
    }
}
