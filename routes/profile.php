<?php

use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Profil (DESIGN -> Publik dan akun)
|--------------------------------------------------------------------------
|
| Opened from the avatar menu on every internal page. Indonesian URLs keep the
| public surface consistent (TRD §19); the names stay `profile.*` so Wayfinder
| and the components do not change.
|
*/

Route::middleware(['auth'])->group(function (): void {
    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
});
