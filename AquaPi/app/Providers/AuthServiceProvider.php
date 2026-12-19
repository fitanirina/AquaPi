<?php

namespace App\Providers;

use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\LotPoisson;
use App\Models\SeuilQualite;
use App\Policies\AlertePolicy;
use App\Policies\BassinPolicy;
use App\Policies\CampagnePolicy;
use App\Policies\LotPoissonPolicy;
use App\Policies\SeuilQualitePolicy;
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
        Alerte::class => AlertePolicy::class,
        Bassin::class => BassinPolicy::class,
        Campagne::class => CampagnePolicy::class,
        LotPoisson::class => LotPoissonPolicy::class,
        SeuilQualite::class => SeuilQualitePolicy::class,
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
