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
use App\Http\Controllers\Public\ReportVerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');
Route::get('faq', [FaqController::class, 'index'])->name('faq.index');

// BR-19: the QR on every letter points here. Rate limited per IP (TRD §11.4).
Route::get('verifikasi/{token}', LetterVerificationController::class)
    ->middleware('throttle:60,1')
    ->name('verification.show');

// BR-27: the QR on the lembar pengesahan points here (M6.2). The token is the
// report's public capability; an unknown token gets the same neutral page.
Route::get('verifikasi-laporan/{token}', ReportVerificationController::class)
    ->middleware('throttle:60,1')
    ->name('report.verification');
