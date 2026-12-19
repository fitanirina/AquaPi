<?php

namespace App\Providers;

use App\Events\HarvestRecorded;
use App\Events\StockCritical;
use App\Events\WaterAlertDetected;
use App\Listeners\LogHarvestRecorded;
use App\Listeners\NotifyStockCritical;
use App\Listeners\NotifyWaterAlert;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        HarvestRecorded::class => [
            LogHarvestRecorded::class,
        ],
        StockCritical::class => [
            NotifyStockCritical::class,
        ],
        WaterAlertDetected::class => [
            NotifyWaterAlert::class,
        ],
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
