<?php

use App\Http\Controllers\External\DefenseReportFileController;
use App\Http\Controllers\External\EntryController;
use App\Http\Controllers\External\ExaminerController;
use App\Http\Controllers\External\FinishedController;
use App\Http\Controllers\External\HomeController;
use App\Http\Controllers\External\IndustryAssessmentController;
use App\Http\Controllers\External\InvalidController;
use App\Http\Controllers\External\OtpController;
use App\Http\Controllers\External\ReportFileController;
use App\Http\Controllers\External\SignerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| External portal routes (link + OTP)
|--------------------------------------------------------------------------
|
| Reached without a school account (TRD §8). The `external` middleware
| re-checks the link on every guarded request; the entry and OTP routes
| validate the token themselves. The token segment is always ≥ 40 characters,
| so the short static paths above it never bind as a token.
|
*/

Route::prefix('e')->name('external.')->group(function (): void {
    Route::get('tidak-valid', InvalidController::class)->name('invalid');
    Route::get('selesai', FinishedController::class)->name('finished');
    Route::get('beranda', HomeController::class)->middleware('external')->name('home');

    Route::middleware('external')->group(function (): void {
        Route::get('penilaian-industri', [IndustryAssessmentController::class, 'index'])->name('industry-assessment');
        Route::post('penilaian-industri/{application}', [IndustryAssessmentController::class, 'submit'])->name('industry-assessment.submit');

        Route::get('penguji', [ExaminerController::class, 'index'])->name('examiner');
        Route::get('penguji/{schedule}', [ExaminerController::class, 'show'])->name('examiner.show');
        Route::post('penguji/{schedule}', [ExaminerController::class, 'submit'])->name('examiner.submit');
        Route::get('berkas-penguji/{uuid}', DefenseReportFileController::class)->name('defense-report-file');

        Route::get('penanda-tangan', [SignerController::class, 'index'])->name('signer');
        Route::patch('penanda-tangan/{report}/setujui', [SignerController::class, 'approve'])->name('signer.approve');
        Route::patch('penanda-tangan/{report}/tolak', [SignerController::class, 'reject'])->name('signer.reject');
        Route::post('penanda-tangan/massal', [SignerController::class, 'bulk'])->name('signer.bulk');
        Route::get('berkas/{uuid}', ReportFileController::class)->name('file');
    });

    Route::get('{token}', EntryController::class)
        ->where('token', '[A-Za-z0-9]{40,}')
        ->name('entry');

    Route::post('{token}/otp', [OtpController::class, 'request'])
        ->middleware('throttle:10,1')
        ->where('token', '[A-Za-z0-9]{40,}')
        ->name('otp.request');

    Route::post('{token}/verifikasi', [OtpController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->where('token', '[A-Za-z0-9]{40,}')
        ->name('otp.verify');
});
