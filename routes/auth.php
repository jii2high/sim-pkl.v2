<?php

use App\Http\Controllers\Auth\ActivationPasswordController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;

/*
|--------------------------------------------------------------------------
| Authentication (BR-52)
|--------------------------------------------------------------------------
|
| Fortify's route file is disabled in FortifyServiceProvider. These routes
| keep every URL Indonesian while still using Fortify's controllers for login
| and reset, plus the project's enumeration-safe link request and the second
| `activation` password broker.
|
*/

Route::middleware('guest:web')->group(function (): void {
    Route::get('masuk', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('masuk', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('lupa-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('lupa-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-link')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-link')
        ->name('password.update');

    Route::get('atur-password/{token}', [ActivationPasswordController::class, 'edit'])->name('activation.edit');
    Route::post('atur-password', [ActivationPasswordController::class, 'update'])
        ->middleware('throttle:password-link')
        ->name('activation.update');
    Route::post('atur-password/kirim-ulang', [ActivationPasswordController::class, 'resend'])
        ->middleware('throttle:password-link')
        ->name('activation.resend');
});

Route::post('keluar', LogoutController::class)
    ->middleware('auth:web')
    ->name('logout');

Route::middleware('auth:web')->group(function (): void {
    Route::post('sesi/perpanjang', [SessionController::class, 'extend'])
        ->name('session.extend');
    Route::delete('sesi/semua', [SessionController::class, 'destroyAll'])
        ->name('session.destroy-all');
});
