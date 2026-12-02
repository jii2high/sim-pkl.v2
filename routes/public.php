<?php

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
|
| Landing and FAQ need no authentication (task 2.4). Document verification
| joins them later.
|
*/

use App\Http\Controllers\Public\FaqController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\LetterVerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');
Route::get('faq', [FaqController::class, 'index'])->name('faq.index');

// BR-19: the QR on every letter points here. Rate limited per IP (TRD §11.4).
Route::get('verifikasi/{token}', LetterVerificationController::class)
    ->middleware('throttle:60,1')
    ->name('verification.show');
