<?php

namespace Modules\FRONTEND\Providers;

use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Modules\FRONTEND\Interfaces\ArticleRepositoryInterface;
use Modules\FRONTEND\Interfaces\CareTeamMemberRepositoryInterface;
use Modules\FRONTEND\Interfaces\CareTeamRepositoryInterface;
use Modules\FRONTEND\Interfaces\CentreRepositoryInterface;
use Modules\FRONTEND\Interfaces\HealthPackageRepositoryInterface;
use Modules\FRONTEND\Interfaces\NavItemRepositoryInterface;
use Modules\FRONTEND\Interfaces\PartnerRepositoryInterface;
use Modules\FRONTEND\Interfaces\EmergencyServiceRepositoryInterface;
use Modules\FRONTEND\Interfaces\SiteStatRepositoryInterface;
use Modules\FRONTEND\Interfaces\TestimonialRepositoryInterface;
use Modules\FRONTEND\Repositories\ArticleRepository;
use Modules\FRONTEND\Repositories\CareTeamMemberRepository;
use Modules\FRONTEND\Repositories\CareTeamRepository;
use Modules\FRONTEND\Repositories\CentreRepository;
use Modules\FRONTEND\Repositories\HealthPackageRepository;
use Modules\FRONTEND\Repositories\NavItemRepository;
use Modules\FRONTEND\Repositories\PartnerRepository;
use Modules\FRONTEND\Repositories\EmergencyServiceRepository;
use Modules\FRONTEND\Repositories\SiteStatRepository;
use Modules\FRONTEND\Repositories\TestimonialRepository;
use Modules\FRONTEND\Services\NavMenuService;

class FRONTENDServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CentreRepositoryInterface::class, CentreRepository::class);
        $this->app->bind(CareTeamRepositoryInterface::class, CareTeamRepository::class);
        $this->app->bind(CareTeamMemberRepositoryInterface::class, CareTeamMemberRepository::class);
        $this->app->bind(ArticleRepositoryInterface::class, ArticleRepository::class);
        $this->app->bind(HealthPackageRepositoryInterface::class, HealthPackageRepository::class);
        $this->app->bind(PartnerRepositoryInterface::class, PartnerRepository::class);
        $this->app->bind(SiteStatRepositoryInterface::class, SiteStatRepository::class);
        $this->app->bind(EmergencyServiceRepositoryInterface::class, EmergencyServiceRepository::class);
        $this->app->bind(TestimonialRepositoryInterface::class, TestimonialRepository::class);
        $this->app->bind(NavItemRepositoryInterface::class, NavItemRepository::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'frontend');
        $this->loadTranslationsFrom(base_path('lang'), 'site');
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        if (file_exists(__DIR__.'/../Routes/api.php')) {
            $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        }

        // Home sample collection has its own route file: a public form plus
        // the hospital-side review screen.
        $this->loadRoutesFrom(__DIR__.'/../Routes/home-collection.php');

        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Inertia::share('locale', fn (): string => app()->getLocale());
        Inertia::share('i18n', function (): array {
            $bag = trans('site');

            return is_array($bag) ? $bag : [];
        });
        Inertia::share('nav', fn (): array => $this->app->make(NavMenuService::class)->payload());
    }
}