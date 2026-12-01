<?php

use App\Http\Controllers\Settings\ArrConnectionController;
use App\Http\Controllers\Settings\GeneralController;
use App\Http\Controllers\Settings\TestArrConnectionController;
use App\Http\Middleware\RequireAuthentication;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireAuthentication::class)->group(function () {
    Route::redirect('settings', '/settings/general')->name('settings');

    Route::get('settings/general', [GeneralController::class, 'edit'])->name('settings.general.edit');
    Route::put('settings/general', [GeneralController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('settings.general.update');

    Route::whereIn('type', ['sonarr', 'radarr'])->group(function () {
        Route::get('settings/{type}', [ArrConnectionController::class, 'index'])->name('settings.arr.index');
        Route::post('settings/{type}', [ArrConnectionController::class, 'store'])->middleware('throttle:30,1')->name('settings.arr.store');
        Route::put('settings/{type}/{arrConnection}', [ArrConnectionController::class, 'update'])->middleware('throttle:30,1')->name('settings.arr.update');
        Route::delete('settings/{type}/{arrConnection}', [ArrConnectionController::class, 'destroy'])->name('settings.arr.destroy');
        Route::post('settings/{type}/test', TestArrConnectionController::class)->middleware('throttle:30,1')->name('settings.arr.test');
    });
});
