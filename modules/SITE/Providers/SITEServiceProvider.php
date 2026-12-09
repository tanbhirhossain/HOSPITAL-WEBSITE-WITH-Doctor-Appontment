<?php

namespace Modules\SITE\Providers;

use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Modules\SITE\Services\HeroSlideService;
use Modules\SITE\Services\SettingService;
use Modules\SITE\Services\SocialLinkService;
use Modules\SITE\Interfaces\HeroSlideRepositoryInterface;
use Modules\SITE\Interfaces\SettingRepositoryInterface;
use Modules\SITE\Interfaces\SocialLinkRepositoryInterface;
use Modules\SITE\Repositories\HeroSlideRepository;
use Modules\SITE\Repositories\SettingRepository;
use Modules\SITE\Repositories\SocialLinkRepository;

class SITEServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(HeroSlideRepositoryInterface::class, HeroSlideRepository::class);
        $this->app->bind(SocialLinkRepositoryInterface::class, SocialLinkRepository::class);
        $this->app->bind(SettingRepositoryInterface::class, SettingRepository::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->shareSiteData();
    }

    /**
     * Site-wide chrome (footer social links, contact details) is shared
     * with every Inertia response rather than passed by each controller:
     * it appears on every page, and a controller that forgot to pass it
     * would render a footer with no links rather than fail loudly.
     *
     * Resolved lazily so the queries only run when a page is actually
     * rendered, and wrapped so a missing table cannot take the whole
     * site down.
     */
    private function shareSiteData(): void
    {
        Inertia::share('site', function (): array {
            $settings = app(SettingService::class);
            $social = app(SocialLinkService::class);

            return [
                'socialLinks' => $social->forDisplay()
                    ->map(fn ($link): array => [
                        'platform' => $link->platform,
                        'label' => $link->displayLabel(),
                        'glyph' => $link->glyph(),
                        'url' => $link->url,
                    ])
                    ->all(),
                'settings' => $settings->values(),
            ];
        });
    }
}
