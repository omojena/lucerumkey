<?php

namespace App\Providers;

use App\Events\CreateAnalysisEvent;
use App\Events\CreateApplicationDoseConfigEvent;
use App\Events\CreateResultFilesEvent;
use App\Events\CreateStudyConfigEvent;
use App\Events\SpecieDelete;
use App\Events\UserAuthenticated;
use App\Events\UserLoggedInEvent;
use App\Listeners\AuditUserLogin;
use App\Listeners\CreateAnalysisListener;
use App\Listeners\CreateApplicationDoseConfigListener;
use App\Listeners\CreateResultFilesListener;
use App\Listeners\CreateStudyConfigListener;
use App\Listeners\DeleteCascadeRelatedSpecies;
use App\Listeners\LogUserAuthentication;
use BeyondCode\LaravelWebSockets\Facades\WebSocketsRouter;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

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
        SpecieDelete::class => [
            DeleteCascadeRelatedSpecies::class,
        ],
        CreateStudyConfigEvent::class => [
            CreateStudyConfigListener::class,
        ],
        CreateApplicationDoseConfigEvent::class => [
            CreateApplicationDoseConfigListener::class,
        ],
        CreateAnalysisEvent::class =>[
            CreateAnalysisListener::class,
        ],
        CreateResultFilesEvent::class =>[
            CreateResultFilesListener::class,
        ],
        UserLoggedInEvent::class => [
            AuditUserLogin::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
