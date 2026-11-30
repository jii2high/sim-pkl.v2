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
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');
Route::get('faq', [FaqController::class, 'index'])->name('faq.index');
