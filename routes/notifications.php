<?php

use App\Http\Controllers\Notifications\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Notifications (PRD 8, TRD 12.3)
|--------------------------------------------------------------------------
|
| The panel is part of the internal shell; the page is the full list with
| pagination and "mark all read". Delivery itself happens through NotifyEvent.
|
*/

Route::middleware('auth')->group(function (): void {
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');

    Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');

    Route::post('notifikasi/{notification}/baca', [NotificationController::class, 'read'])
        ->name('notifications.read');
});
