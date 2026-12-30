<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Services\AlertaOperativaService;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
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
        \App\Models\MovimientoMateriales::observe(\App\Observers\MovimientoMaterialesObserver::class);

        Event::listen(Logout::class, function ($event) {
            if ($event->user) {
                $pendientes = AlertaOperativaService::verificarOrdenesTecnicoPendientes($event->user->id);
                if ($pendientes) {
                    AlertaOperativaService::notificarTecnicoPorTelefono($pendientes, 'Sesión finalizada');
                }
            }
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
