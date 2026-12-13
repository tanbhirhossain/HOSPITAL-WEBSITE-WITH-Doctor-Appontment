<?php

namespace Modules\FRONTEND\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\FRONTEND\Contracts\HomeCollectionTransition;
use Modules\FRONTEND\Contracts\SmsGateway;
use Modules\FRONTEND\Events\HomeCollectionConfirmed;
use Modules\FRONTEND\Events\HomeCollectionRequested;
use Modules\FRONTEND\Interfaces\HomeCollectionRepositoryInterface;
use Modules\FRONTEND\Listeners\SendNewRequestAlert;
use Modules\FRONTEND\Listeners\SendPatientConfirmation;
use Modules\FRONTEND\Repositories\HomeCollectionRepository;
use Modules\FRONTEND\Services\HttpSmsGateway;
use Modules\FRONTEND\Services\LogSmsGateway;
use Modules\FRONTEND\Support\Clock;
use Modules\FRONTEND\Support\TransitionRegistry;
use Modules\FRONTEND\Support\Transitions\CancelTransition;
use Modules\FRONTEND\Support\Transitions\CompleteTransition;
use Modules\FRONTEND\Support\Transitions\ConfirmTransition;
use Modules\FRONTEND\Support\Transitions\RejectTransition;

/**
 * Wiring for the home sample collection feature.
 *
 * Kept in its own provider rather than added to FRONTENDServiceProvider, so
 * the feature's bindings, its two open extension points and its event map
 * are readable in one place.
 */
class HomeCollectionServiceProvider extends ServiceProvider
{
    /**
     * The legal state changes. A fifth state is a new class plus an entry
     * here - HomeCollectionService does not change.
     *
     * @var array<int, class-string<HomeCollectionTransition>>
     */
    public const TRANSITIONS = [
        ConfirmTransition::class,
        CompleteTransition::class,
        RejectTransition::class,
        CancelTransition::class,
    ];

    public function register(): void
    {
        $this->app->bind(HomeCollectionRepositoryInterface::class, HomeCollectionRepository::class);

        $this->app->singleton(Clock::class, fn (): Clock => new Clock());

        $this->app->singleton(TransitionRegistry::class, function ($app): TransitionRegistry {
            $registry = new TransitionRegistry();

            foreach (self::TRANSITIONS as $transition) {
                $registry->register($app->make($transition));
            }

            return $registry;
        });

        // Which SMS transport is used is a configuration decision, not a
        // code change. `log` is the honest default: it sends nothing and
        // reports that nothing was sent.
        $this->app->singleton(SmsGateway::class, function (): SmsGateway {
            $gateway = (string) config('home_collection.sms.gateway', 'log');

            if ($gateway === 'http') {
                return new HttpSmsGateway(
                    (string) config('home_collection.sms.endpoints.http', ''),
                    config('home_collection.sms.api_key'),
                    config('home_collection.sms.sender_id'),
                );
            }

            return new LogSmsGateway();
        });
    }

    public function boot(): void
    {
        Event::listen(HomeCollectionRequested::class, SendNewRequestAlert::class);
        Event::listen(HomeCollectionConfirmed::class, SendPatientConfirmation::class);
    }
}
