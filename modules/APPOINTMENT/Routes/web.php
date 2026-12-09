<?php

use Illuminate\Support\Facades\Route;
use Modules\APPOINTMENT\Http\Controllers\AppointmentController;
use Modules\APPOINTMENT\Http\Controllers\AppointmentSettingController;
use Modules\APPOINTMENT\Http\Controllers\CollectionReportController;
use Modules\APPOINTMENT\Http\Controllers\DoctorLedgerController;
use Modules\APPOINTMENT\Http\Controllers\DoctorReportController;
use Modules\APPOINTMENT\Http\Controllers\FeeCollectionController;
use Modules\APPOINTMENT\Http\Controllers\SlotController;

/*
|--------------------------------------------------------------------------
| APPOINTMENT module
|--------------------------------------------------------------------------
|
| Prefix: /admin/appointments   Name: appointment.*
| The public booking form reads slots through /appointments/slots; the
| rest is hospital-side management of the bookings that arrive.
|
*/

Route::get('/appointments/slots', [SlotController::class, 'index'])
    ->middleware(['web'])
    ->name('appointments.virtual-slots');

// Which dates in a month are bookable, so the calendar can disable the
// rest instead of letting every day be picked and then reporting "no slots".
Route::get('/appointments/availability', [SlotController::class, 'availability'])
    ->middleware(['web'])
    ->name('appointments.availability');

Route::get('/appointments/upcoming', [SlotController::class, 'upcoming'])
    ->middleware(['web'])
    ->name('appointments.upcoming');

Route::prefix('admin/appointments')
    ->name('appointment.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AppointmentController::class, 'index'])
            ->middleware('permission:appointment.view')
            ->name('index');

        // 'create', 'reports' and 'settings' are declared before the
        // {appointment} routes below so they are not matched as ids.
        Route::get('create', [AppointmentController::class, 'create'])
            ->middleware('permission:appointment.create')
            ->name('create');
        Route::post('/', [AppointmentController::class, 'store'])
            ->middleware('permission:appointment.create')
            ->name('store');

        Route::get('reports', [DoctorReportController::class, 'index'])
            ->middleware('permission:appointment.report')
            ->name('reports');

        Route::get('collections/users', [CollectionReportController::class, 'userWise'])
            ->middleware('permission:fee.view')
            ->name('collections.users');
        Route::get('collections/daily', [CollectionReportController::class, 'daily'])
            ->middleware('permission:fee.view')
            ->name('collections.daily');

        Route::get('collections', [FeeCollectionController::class, 'index'])
            ->middleware('permission:fee.view')
            ->name('collections');
        Route::post('collections', [FeeCollectionController::class, 'store'])
            ->middleware('permission:fee.collect')
            ->name('collections.store');
        Route::get('collections/{feeCollection}/receipt', [FeeCollectionController::class, 'receipt'])
            ->middleware('permission:fee.view')
            ->name('receipt');
        Route::patch('collections/{feeCollection}/void', [FeeCollectionController::class, 'void'])
            ->middleware('permission:fee.void')
            ->name('collections.void');

        Route::get('ledger', [DoctorLedgerController::class, 'index'])
            ->middleware('permission:fee.view')
            ->name('ledger');

        Route::get('settings', [AppointmentSettingController::class, 'edit'])
            ->middleware('permission:appointment.update')
            ->name('settings.edit');
        Route::put('settings', [AppointmentSettingController::class, 'update'])
            ->middleware('permission:appointment.update')
            ->name('settings.update');

        // Each transition is gated on its own permission: confirming a
        // booking and rejecting one are different authorities, and an
        // account allowed to cancel should not automatically be able to
        // mark a consultation as complete.
        Route::patch('{appointment}/confirm', [AppointmentController::class, 'confirm'])
            ->middleware('permission:appointment.confirm')
            ->name('confirm');
        Route::patch('{appointment}/reject', [AppointmentController::class, 'reject'])
            ->middleware('permission:appointment.reject')
            ->name('reject');
        Route::patch('{appointment}/cancel', [AppointmentController::class, 'cancel'])
            ->middleware('permission:appointment.cancel')
            ->name('cancel');
        Route::patch('{appointment}/complete', [AppointmentController::class, 'complete'])
            ->middleware('permission:appointment.complete')
            ->name('complete');
        Route::patch('{appointment}/reopen', [AppointmentController::class, 'reopen'])
            ->middleware('permission:appointment.update')
            ->name('reopen');
        Route::get('{appointment}/token', [AppointmentController::class, 'token'])
            ->middleware('permission:appointment.view')
            ->name('token');
        Route::post('{appointment}/collect', [FeeCollectionController::class, 'collect'])
            ->middleware('permission:fee.collect')
            ->name('collect');
    });
