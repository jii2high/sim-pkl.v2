<?php

use App\Http\Controllers\Auth\SwitchActiveRoleController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->post('peran-aktif', SwitchActiveRoleController::class)->name('active-role.update');

Route::middleware(['auth', 'active_role'])->get('beranda', DashboardController::class)->name('beranda');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
