<?php

use App\Http\Controllers\System\BackupController;
use App\Http\Controllers\System\EventsController;
use App\Http\Controllers\System\LogFilesController;
use App\Http\Controllers\System\StatusController;
use App\Http\Controllers\System\TasksController;
use App\Http\Controllers\System\UpdatesController;
use App\Http\Middleware\RequireAuthentication;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireAuthentication::class)->group(function () {
    Route::redirect('system', '/system/status')->name('system');
    Route::get('system/status', StatusController::class)->name('system.status');

    Route::get('system/tasks', [TasksController::class, 'index'])->name('system.tasks');
    Route::post('system/tasks/{task}/run', [TasksController::class, 'run'])->name('system.tasks.run');

    Route::get('system/backup', [BackupController::class, 'index'])->name('system.backup');
    Route::post('system/backup', [BackupController::class, 'store'])->name('system.backup.store');
    Route::post('system/backup/restore', [BackupController::class, 'restoreUpload'])->name('system.backup.restore-upload');
    Route::get('system/backup/{type}/{filename}', [BackupController::class, 'download'])->name('system.backup.download');
    Route::delete('system/backup/{type}/{filename}', [BackupController::class, 'destroy'])->name('system.backup.destroy');
    Route::post('system/backup/{type}/{filename}/restore', [BackupController::class, 'restore'])->name('system.backup.restore');

    Route::get('system/updates', [UpdatesController::class, 'index'])->name('system.updates');
    Route::post('system/updates/check', [UpdatesController::class, 'check'])->name('system.updates.check');

    Route::get('system/events', [EventsController::class, 'index'])->name('system.events');
    Route::delete('system/events', [EventsController::class, 'destroy'])->name('system.events.clear');

    Route::get('system/logs/files', [LogFilesController::class, 'index'])->name('system.logs.files');
    Route::get('system/logs/files/{filename}', [LogFilesController::class, 'show'])->name('system.logs.files.show');
    Route::get('system/logs/files/{filename}/download', [LogFilesController::class, 'download'])->name('system.logs.files.download');
    Route::delete('system/logs/files', [LogFilesController::class, 'destroy'])->name('system.logs.files.clear');
});
