<?php

use App\Http\Controllers\System\StatusController;
use App\Http\Middleware\RequireAuthentication;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireAuthentication::class)->group(function () {
    Route::redirect('system', '/system/status')->name('system');
    Route::get('system/status', StatusController::class)->name('system.status');
});
