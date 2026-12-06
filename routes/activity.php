<?php

use App\Http\Controllers\Activity\QueueController;
use App\Http\Middleware\RequireAuthentication;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireAuthentication::class)->group(function () {
    Route::redirect('activity', '/activity/queue')->name('activity');
    Route::get('activity/queue', [QueueController::class, 'index'])->name('activity.queue');
    Route::post('activity/queue/{conversion}/cancel', [QueueController::class, 'cancel'])->name('activity.queue.cancel');
});
