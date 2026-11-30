<?php

use App\Http\Controllers\Settings\GeneralController;
use App\Http\Middleware\RequireAuthentication;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireAuthentication::class)->group(function () {
    Route::redirect('settings', '/settings/general')->name('settings');

    Route::get('settings/general', [GeneralController::class, 'edit'])->name('settings.general.edit');
    Route::put('settings/general', [GeneralController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('settings.general.update');
});
