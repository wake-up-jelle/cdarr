<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', fn() => response()->json(['status' => 'OK']))->name('ping');

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__ . '/settings.php';
