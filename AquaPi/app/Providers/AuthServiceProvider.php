<?php

namespace App\Providers;

use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\LotPoisson;
use App\Policies\BassinPolicy;
use App\Policies\CampagnePolicy;
use App\Policies\LotPoissonPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Bassin::class => BassinPolicy::class,
        Campagne::class => CampagnePolicy::class,
        LotPoisson::class => LotPoissonPolicy::class,
    ];
    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        //
    }
}
