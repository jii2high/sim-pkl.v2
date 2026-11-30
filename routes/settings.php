<?php

use App\Http\Controllers\Settings\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pengaturan Hubin (BR-80, DESIGN -> Hubin, Pengaturan)
|--------------------------------------------------------------------------
|
| The `settings.manage` permission is granted only to Hubin; the active role
| must also be re-validated by `active_role` on every request.
|
*/

Route::middleware(['auth', 'active_role', 'can:settings.manage'])->group(function (): void {
    Route::get('pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('pengaturan', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('pengaturan/ttd-kepsek', [SettingsController::class, 'uploadSignature'])
        ->name('settings.principal-signature');
    Route::put('pengaturan/nomor-surat', [SettingsController::class, 'setCounter'])
        ->name('settings.letter-counter');
});
