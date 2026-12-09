<?php

use Illuminate\Support\Facades\Route;
use Modules\SITE\Http\Controllers\HeroSlideController;
use Modules\SITE\Http\Controllers\SettingController;
use Modules\SITE\Http\Controllers\SocialLinkController;

/*
|--------------------------------------------------------------------------
| SITE module - site-wide content
|--------------------------------------------------------------------------
| Prefix: /admin/site   Name: site.*
| Everything here is admin-facing; the public site reads these models
| through the SITE services rather than through these routes.
|
*/

Route::prefix('admin/site')
    ->name('site.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::prefix('hero-slides')
            ->name('hero-slides.')
            ->group(function (): void {
                Route::get('/', [HeroSlideController::class, 'index'])
                    ->middleware('permission:setting.view')
                    ->name('index');
                Route::post('/', [HeroSlideController::class, 'store'])
                    ->middleware('permission:setting.update')
                    ->name('store');
                Route::put('{slide}', [HeroSlideController::class, 'update'])
                    ->middleware('permission:setting.update')
                    ->name('update');
                Route::patch('{slide}/toggle', [HeroSlideController::class, 'toggle'])
                    ->middleware('permission:setting.update')
                    ->name('toggle');
                Route::delete('{slide}', [HeroSlideController::class, 'destroy'])
                    ->middleware('permission:setting.delete')
                    ->name('destroy');
            });

        Route::prefix('social-links')
            ->name('social-links.')
            ->group(function (): void {
                Route::get('/', [SocialLinkController::class, 'index'])
                    ->middleware('permission:setting.view')
                    ->name('index');
                Route::post('/', [SocialLinkController::class, 'store'])
                    ->middleware('permission:setting.update')
                    ->name('store');
                Route::put('{social_link}', [SocialLinkController::class, 'update'])
                    ->middleware('permission:setting.update')
                    ->name('update');
                Route::patch('{social_link}/toggle', [SocialLinkController::class, 'toggle'])
                    ->middleware('permission:setting.update')
                    ->name('toggle');
                Route::delete('{social_link}', [SocialLinkController::class, 'destroy'])
                    ->middleware('permission:setting.delete')
                    ->name('destroy');
            });

        Route::prefix('settings')
            ->name('settings.')
            ->group(function (): void {
                Route::get('/', [SettingController::class, 'index'])
                    ->middleware('permission:setting.view')
                    ->name('index');
                Route::put('/', [SettingController::class, 'update'])
                    ->middleware('permission:setting.update')
                    ->name('update');
            });
    });
