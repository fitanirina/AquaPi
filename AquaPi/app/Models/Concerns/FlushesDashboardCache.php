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

        if ($exploitationId) {
            Cache::forget('aquapi:dashboard:'.$exploitationId);
        }
    }
}
