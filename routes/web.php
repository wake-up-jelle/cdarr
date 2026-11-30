<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['status' => 'OK']))->name('ping');

Route::middleware(['auth'])->group(function () {
    Route::inertia('/', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
