<?php

use App\Http\Controllers\Api\V1\ArrWebhookController;
use App\Http\Middleware\RequireApiKey;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(RequireApiKey::class)->group(function () {
    Route::post('webhook/{arrConnection}', ArrWebhookController::class)->name('api.v1.webhook');
});
