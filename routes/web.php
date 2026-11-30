<?php

use App\Http\Controllers\Auth\SwitchActiveRoleController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

require __DIR__.'/auth.php';

Route::middleware(['auth'])->post('peran-aktif', SwitchActiveRoleController::class)->name('active-role.update');

Route::middleware(['auth', 'active_role'])->get('beranda', DashboardController::class)->name('beranda');

require __DIR__.'/profile.php';
