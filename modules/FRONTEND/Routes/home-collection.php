<?php

use Illuminate\Support\Facades\Route;
use Modules\FRONTEND\Http\Controllers\HomeCollectionController;

/*
|--------------------------------------------------------------------------
| Home sample collection
|--------------------------------------------------------------------------
|
| Public:  /blood/home-collections          the request form
| Admin:   /admin/home-collections          review, confirm, complete
|
| The public page was previously served by PageController::homeCollection
| inside the FRONTEND module's own web.php. That line is removed in the same
| change set, otherwise two GET routes would match the same path and the
| later registration would silently win.
|
*/

Route::middleware(['web'])->group(function (): void {
    Route::get('/blood/home-collections', [HomeCollectionController::class, 'index'])
        ->name('home-collection.index');

    Route::post('/blood/home-collections', [HomeCollectionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('home-collection.store');
});

Route::prefix('admin/home-collections')
    ->name('home-collection.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [HomeCollectionController::class, 'adminIndex'])
            ->middleware('permission:home-collection.view')
            ->name('admin');

        Route::patch('{homeCollection}/confirm', [HomeCollectionController::class, 'confirm'])
            ->middleware('permission:home-collection.confirm')
            ->name('confirm');

        Route::patch('{homeCollection}/complete', [HomeCollectionController::class, 'complete'])
            ->middleware('permission:home-collection.complete')
            ->name('complete');

        Route::patch('{homeCollection}/reject', [HomeCollectionController::class, 'reject'])
            ->middleware('permission:home-collection.reject')
            ->name('reject');

        Route::patch('{homeCollection}/cancel', [HomeCollectionController::class, 'cancel'])
            ->middleware('permission:home-collection.update')
            ->name('cancel');

        Route::post('{homeCollection}/renotify', [HomeCollectionController::class, 'renotify'])
            ->middleware('permission:home-collection.update')
            ->name('renotify');
    });
