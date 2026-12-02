<?php

use App\Http\Controllers\Auth\SwitchActiveRoleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Files\FileController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::middleware(['auth'])->post('peran-aktif', SwitchActiveRoleController::class)->name('active-role.update');

Route::middleware(['auth', 'active_role'])->get('beranda', DashboardController::class)->name('beranda');

// Every file goes through the app; there is no public disk URL (TRD §11.3).
Route::middleware(['auth'])->get('berkas/{file:uuid}', FileController::class)->name('files.show');

require __DIR__.'/profile.php';
require __DIR__.'/notifications.php';
require __DIR__.'/settings.php';
require __DIR__.'/internal.php';
require __DIR__.'/public.php';
require __DIR__.'/external.php';
