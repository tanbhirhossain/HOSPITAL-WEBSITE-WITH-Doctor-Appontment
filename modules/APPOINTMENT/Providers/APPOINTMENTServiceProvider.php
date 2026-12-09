<?php

namespace Modules\APPOINTMENT\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Contracts\SlotStatusRule;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\BookingLookupInterface;
use Modules\APPOINTMENT\Interfaces\FeeCollectionRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\DoctorRestRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\DoctorScheduleRepositoryInterface;
use Modules\APPOINTMENT\Repositories\AppointmentRepository;
use Modules\APPOINTMENT\Repositories\BookingLookupRepository;
use Modules\APPOINTMENT\Repositories\FeeCollectionRepository;
use Modules\APPOINTMENT\Repositories\DoctorRestRepository;
use Modules\APPOINTMENT\Repositories\DoctorScheduleRepository;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\DoctorRestCalendar;
use Modules\APPOINTMENT\Support\IntervalPolicy;
use Modules\APPOINTMENT\Support\SlotDurationPolicy;
use Modules\APPOINTMENT\Support\SlotStatusResolver;
use Modules\APPOINTMENT\Support\SlotStatus\ExpiredRule;
use Modules\APPOINTMENT\Support\SlotStatus\FreeRule;
use Modules\APPOINTMENT\Support\SlotStatus\FullRule;
use Modules\APPOINTMENT\Support\TransitionRegistry;
use Modules\APPOINTMENT\Support\Transitions\CancelTransition;
use Modules\APPOINTMENT\Support\Transitions\CompleteTransition;
use Modules\APPOINTMENT\Support\Transitions\ConfirmTransition;
use Modules\APPOINTMENT\Support\Transitions\RejectTransition;
use Modules\APPOINTMENT\Support\Transitions\ReopenTransition;

class APPOINTMENTServiceProvider extends ServiceProvider
{
    /**
     * Slot statuses an appointment may carry, in the order they are
     * considered. Add a status by writing a rule and listing it here -
     * nothing else changes.
     *
     * @var array<int, class-string<SlotStatusRule>>
     */
    public const SLOT_STATUS_RULES = [
        ExpiredRule::class,
        FullRule::class,
        FreeRule::class,
    ];

    /**
     * The legal appointment state changes.
     *
     * @var array<int, class-string<AppointmentTransition>>
     */
    public const TRANSITIONS = [
        ConfirmTransition::class,
        RejectTransition::class,
        CancelTransition::class,
        CompleteTransition::class,
        ReopenTransition::class,
    ];

    public function register(): void
    {
        $this->app->bind(DoctorScheduleRepositoryInterface::class, DoctorScheduleRepository::class);

        // APPOINTMENT declares its own narrow interface for another
        // module's absences, so DOCTOR can reshape its repository freely.
        $this->app->bind(DoctorRestRepositoryInterface::class, DoctorRestRepository::class);
        $this->app->bind(AppointmentRepositoryInterface::class, AppointmentRepository::class);
        $this->app->bind(BookingLookupInterface::class, BookingLookupRepository::class);
        $this->app->bind(FeeCollectionRepositoryInterface::class, FeeCollectionRepository::class);

        // One clock per request, so every rule and transition agrees on
        // what "now" is while a set of slots is being generated.
        $this->app->singleton(Clock::class, fn (): Clock => new Clock());

        $this->app->singleton(IntervalPolicy::class, fn (): IntervalPolicy => new IntervalPolicy());

        // Expands absence ranges into dates. Stateless, so one instance
        // serves the whole request.
        $this->app->singleton(DoctorRestCalendar::class, fn ($app): DoctorRestCalendar => new DoctorRestCalendar(
            $app->make(DoctorRestRepositoryInterface::class),
        ));

        $this->app->singleton(SlotDurationPolicy::class, fn ($app): SlotDurationPolicy => new SlotDurationPolicy(
            $app->make(IntervalPolicy::class),
        ));

        $this->app->singleton(SlotStatusResolver::class, function ($app): SlotStatusResolver {
            $resolver = new SlotStatusResolver();

            foreach (self::SLOT_STATUS_RULES as $rule) {
                $resolver->add($app->make($rule));
            }

            return $resolver;
        });

        $this->app->singleton(TransitionRegistry::class, function ($app): TransitionRegistry {
            $registry = new TransitionRegistry();

            foreach (self::TRANSITIONS as $transition) {
                $registry->register($app->make($transition));
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
